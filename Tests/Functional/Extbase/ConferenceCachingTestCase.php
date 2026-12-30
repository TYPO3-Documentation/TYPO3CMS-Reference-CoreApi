<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use MyVendor\MyExtensionCaching\Domain\Model\Conference;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Cache\Backend\Typo3DatabaseBackend;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Http\Stream;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManagerInterface;
use TYPO3\CMS\Extbase\Persistence\Generic\PersistenceManager;
use TYPO3\CMS\Extbase\Service\CacheService;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Sets up a site with a working page cache, which the testing framework
 * switches off by default.
 */
abstract class ConferenceCachingTestCase extends FunctionalTestCase
{
  protected const CONFERENCES = 'tx_myextensioncaching_domain_model_conference';
  protected const LOCATIONS = 'tx_myextensioncaching_domain_model_location';

  protected array $coreExtensionsToLoad = [
    'fluid_styled_content',
  ];

  protected array $testExtensionsToLoad = [
    'myvendor/my-extension-caching',
    __DIR__ . '/Fixtures/CachingVariants',
  ];

  protected array $configurationToUseInTestInstance = [
    'SYS' => [
      'features' => [
        'frontend.cache.autoTagging' => true,
      ],
      'caching' => [
        'cacheConfigurations' => [
          'pages' => [
            'backend' => Typo3DatabaseBackend::class,
          ],
        ],
      ],
    ],
  ];

  protected function setUp(): void
  {
    parent::setUp();
    $this->importCSVDataSet(__DIR__ . '/Fixtures/ConferenceCaching.csv');
    $language = [
      'title' => 'English',
      'enabled' => true,
      'languageId' => 0,
      'base' => '/',
      'locale' => 'en_US.UTF-8',
      'navigationTitle' => 'English',
      'flag' => 'us',
    ];
    $this->get(SiteWriter::class)->write('main', [
      'rootPageId' => 1,
      'base' => 'https://www.example.org/',
      'dependencies' => [
        'typo3/fluid-styled-content',
        'myvendor/my-extension-caching',
      ],
      'settings' => ['myExtensionCaching' => ['storagePid' => 2]],
      'languages' => [$language],
    ]);
    file_put_contents(
      $this->instancePath . '/typo3conf/sites/main/setup.typoscript',
      "page = PAGE\npage.10 < styles.content.get",
    );
  }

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

  protected function open(string $path): string
  {
    $response = $this->request($path);
    self::assertSame(200, $response->getStatusCode(), $path);

    return (string)$response->getBody();
  }

  protected function request(string $path): ResponseInterface
  {
    return $this->executeFrontendSubRequest(
      new InternalRequest('https://www.example.org' . $path),
    );
  }

  /**
   * Submits the form of a page with its hidden fields.
   *
   * @param array<string, string> $values
   */
  protected function submit(string $path, array $values): ResponseInterface
  {
    $page = $this->xpath($this->open($path));
    $pairs = [];
    foreach ($page->query('//form//input[@name]') ?: [] as $input) {
      assert($input instanceof \DOMElement);
      $value = $values[$input->getAttribute('id')] ?? null;
      if ($input->getAttribute('type') === 'checkbox' && $value === null) {
        continue;
      }
      $pairs[] = urlencode($input->getAttribute('name')) . '='
        . urlencode($value ?? $input->getAttribute('value'));
    }
    self::assertNotSame([], $pairs, 'No form on ' . $path);
    parse_str(implode('&', $pairs), $body);
    // The body has to be set, or the testing framework builds it from the
    // parsed body, which only works for values that are not nested
    $stream = new Stream('php://temp', 'rw');
    $stream->write(http_build_query($body));
    $action = $page->evaluate('string(//form/@action)');

    return $this->executeFrontendSubRequest(
      (new InternalRequest('https://www.example.org' . $action))
        ->withMethod('POST')
        ->withHeader('Content-Type', 'application/x-www-form-urlencoded')
        ->withBody($stream)
        ->withParsedBody($body),
    );
  }

  protected function link(string $path, string $text): string
  {
    $link = $this->xpath($this->open($path))->evaluate(
      'string(//a[normalize-space(.)="' . $text . '"]/@href)',
    );
    self::assertNotSame('', $link, 'No link ' . $text . ' on ' . $path);

    return $link;
  }

  /**
   * @return list<string>
   */
  protected function texts(string $html, string $query): array
  {
    $texts = [];
    foreach ($this->xpath($html)->query($query) ?: [] as $node) {
      assert($node instanceof \DOMElement);
      $texts[] = trim((string)preg_replace('/\s+/', ' ', $node->textContent));
    }

    return $texts;
  }

  protected function xpath(string $html): \DOMXPath
  {
    $document = new \DOMDocument();
    $document->loadHTML($html, LIBXML_NOERROR);

    return new \DOMXPath($document);
  }

  /**
   * Changes a record without Extbase, so no cache is flushed.
   */
  protected function changeDirectly(
    string $table,
    int $uid,
    int|string $value,
    string $field = 'title',
  ): void {
    $this->getConnectionPool()->getConnectionForTable($table)
      ->update($table, [$field => $value], ['uid' => $uid]);
  }

  protected function renameWithExtbase(int $uid, string $title): void
  {
    $persistenceManager = GeneralUtility::makeInstance(PersistenceManager::class);
    $conference = $this->findConference($uid);
    $conference->setTitle($title);
    $persistenceManager->update($conference);
    $persistenceManager->persistAll();
    $this->flushLikeAPlugin();
  }

  protected function addWithExtbase(string $title): void
  {
    $conference = new Conference();
    $conference->setTitle($title);
    $conference->setPid(2);
    $persistenceManager = GeneralUtility::makeInstance(PersistenceManager::class);
    $persistenceManager->add($conference);
    $persistenceManager->persistAll();
    $this->flushLikeAPlugin();
  }

  /**
   * Extbase does this after it has rendered a plugin or a backend module.
   */
  protected function flushLikeAPlugin(): void
  {
    GeneralUtility::makeInstance(ConfigurationManagerInterface::class)->setRequest(
      (new ServerRequest('https://www.example.org/typo3/'))->withAttribute(
        'applicationType',
        SystemEnvironmentBuilder::REQUESTTYPE_BE,
      ),
    );
    GeneralUtility::makeInstance(CacheService::class)
      ->clearCachesOfRegisteredPageIds();
  }

  protected function findConference(int $uid): Conference
  {
    $query = GeneralUtility::makeInstance(PersistenceManager::class)
      ->createQueryForType(Conference::class);
    $query->getQuerySettings()->setRespectStoragePage(false);
    $conference = $query->matching($query->equals('uid', $uid))
      ->execute()->getFirst();
    self::assertInstanceOf(Conference::class, $conference);

    return $conference;
  }
}
