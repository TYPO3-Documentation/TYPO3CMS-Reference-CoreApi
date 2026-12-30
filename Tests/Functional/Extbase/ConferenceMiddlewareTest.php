<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Cache\Backend\Typo3DatabaseBackend;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Site\Entity\NullSite;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Requests the endpoint of the example extension, and what Extbase can use at
 * several points of the frontend middleware chain.
 */
final class ConferenceMiddlewareTest extends FunctionalTestCase
{
  private const FOLDER = ['Past', 'Future', 'Members only', 'Unpublished'];
  private const WITHOUT_MEMBERS = ['Past', 'Future', 'Unpublished'];

  protected array $testExtensionsToLoad = [
    'myvendor/my-extension-no-frontend',
    __DIR__ . '/Fixtures/MiddlewareProbe',
  ];

  protected array $configurationToUseInTestInstance = [
    'SYS' => [
      'caching' => [
        'cacheConfigurations' => [
          'pages' => [
            'backend' => Typo3DatabaseBackend::class,
          ],
        ],
      ],
    ],
    'FE' => [
      'cacheHash' => [
        'excludedParameters' => ['probe'],
      ],
    ],
  ];

  /**
   * A frontend request can leave a query open on the connection that all
   * tests share in TYPO3 v14. The next test would then still see the old
   * records, so it gets a new connection and a new database file.
   */
  protected function tearDown(): void
  {
    $this->getConnectionPool()->resetConnections();
    unlink($GLOBALS['TYPO3_CONF_VARS']['DB']['Connections']['Default']['path']);
    parent::tearDown();
  }

  #[Test]
  public function endpointReturnsTheConferencesOfTheSite(): void
  {
    $this->createSite(2);

    $response = $this->request('/api/conferences.json');

    self::assertSame(200, $response->getStatusCode());
    self::assertSame(
      [
        ['title' => 'Past', 'date' => '2020-01-01'],
        // Extbase does not check the user group here
        ['title' => 'Members only', 'date' => '2021-01-01'],
        ['title' => 'Future', 'date' => '2100-01-01'],
      ],
      json_decode((string)$response->getBody(), true),
    );
  }

  #[Test]
  public function endpointUsesTheLanguageOfTheUrl(): void
  {
    $this->createSite(2);

    $response = $this->request('/de/api/conferences.json');

    $conferences = json_decode((string)$response->getBody(), true);
    self::assertSame(['Zukunft'], array_column($conferences, 'title'));
  }

  #[Test]
  public function endpointIsNotAnsweredWithoutAFolder(): void
  {
    $this->createSite(0);

    self::assertSame(
      404,
      $this->request('/api/conferences.json')->getStatusCode(),
    );
  }

  #[Test]
  public function nothingIsKnownBeforeTheSiteIsResolved(): void
  {
    $this->createSite(2);

    self::assertSame(
      [
        'site' => 'null',
        'language' => 'null',
        'typoScript' => false,
        'globalRequest' => false,
        'contextLanguage' => 0,
        'defaultStorage' => [],
        'folder' => self::FOLDER,
        'databaseApi' => self::WITHOUT_MEMBERS,
        'folderWithRequest' => \RuntimeException::class,
      ],
      $this->probe('BeforeSite', '/de/'),
    );
  }

  #[Test]
  public function queriesUseTheDefaultLanguageAfterTheSiteIsResolved(): void
  {
    $this->createSite(2);

    self::assertSame(
      [
        'site' => Site::class,
        'language' => SiteLanguage::class,
        'typoScript' => false,
        'globalRequest' => false,
        'contextLanguage' => 0,
        'defaultStorage' => [],
        'folder' => self::FOLDER,
        'databaseApi' => self::WITHOUT_MEMBERS,
        'folderWithRequest' => \RuntimeException::class,
      ],
      $this->probe('AfterSite', '/de/'),
    );
  }

  #[Test]
  public function requestOnlyHelpsExtbaseOnAnUncachedPage(): void
  {
    $this->createSite(2);
    $expected = [
      'site' => Site::class,
      'language' => SiteLanguage::class,
      'typoScript' => true,
      'globalRequest' => false,
      'contextLanguage' => 1,
      'defaultStorage' => [],
      'folder' => ['Zukunft'],
      'databaseApi' => self::WITHOUT_MEMBERS,
      'folderWithRequest' => ['Zukunft'],
    ];
    self::assertSame($expected, $this->probe('AfterPreparation', '/de/'));

    // Writes the page to the cache
    self::assertSame(200, $this->request('/de/')->getStatusCode());

    $expected['folderWithRequest'] = \RuntimeException::class;
    self::assertSame($expected, $this->probe('AfterPreparation', '/de/'));
  }

  #[Test]
  public function urlOutsideAnySiteHasNoLanguage(): void
  {
    $this->createSite(2);
    $response = $this->executeFrontendSubRequest(
      new InternalRequest('https://other.example.com/?probe=AfterSite'),
    );
    $result = json_decode((string)$response->getBody(), true);

    self::assertSame(NullSite::class, $result['site']);
    self::assertSame('null', $result['language']);
  }

  /**
   * @return array<string, mixed>
   */
  private function probe(string $position, string $path): array
  {
    $response = $this->request($path . '?probe=' . $position);

    return json_decode((string)$response->getBody(), true);
  }

  private function request(string $path): ResponseInterface
  {
    return $this->executeFrontendSubRequest(
      new InternalRequest('https://www.example.org' . $path),
    );
  }

  private function createSite(int $storagePid): void
  {
    $this->importCSVDataSet(__DIR__ . '/Fixtures/ConferenceNoFrontend.csv');
    $this->getConnectionPool()->getConnectionForTable('pages')->insert(
      'pages',
      [
        'uid' => 4,
        'pid' => 0,
        'title' => 'Konferenzen',
        'slug' => '/',
        'sys_language_uid' => 1,
        'l10n_parent' => 1,
        'is_siteroot' => 1,
      ],
    );
    $language = [
      'title' => 'English',
      'enabled' => true,
      'languageId' => 0,
      'base' => '/',
      'locale' => 'en_US.UTF-8',
      'navigationTitle' => 'English',
      'flag' => 'us',
    ];
    $german = [
      'title' => 'Deutsch',
      'languageId' => 1,
      'base' => '/de/',
      'locale' => 'de_DE.UTF-8',
      'navigationTitle' => 'Deutsch',
      'flag' => 'de',
    ];
    $this->get(SiteWriter::class)->write('main', [
      'rootPageId' => 1,
      'base' => 'https://www.example.org/',
      'dependencies' => ['myvendor/my-extension-no-frontend'],
      'settings' => [
        'myExtensionNoFrontend' => ['conferenceStoragePid' => $storagePid],
      ],
      'languages' => [$language, array_replace($language, $german)],
    ]);
    file_put_contents(
      $this->instancePath . '/typo3conf/sites/main/setup.typoscript',
      "page = PAGE\npage.10 = TEXT\npage.10.value = Hello",
    );
  }
}
