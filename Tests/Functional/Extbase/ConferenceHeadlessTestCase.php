<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Cache\Backend\Typo3DatabaseBackend;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Opens the pages of a headless site as JSON.
 */
abstract class ConferenceHeadlessTestCase extends FunctionalTestCase
{
  protected const HOST = 'https://www.example.org';

  protected array $coreExtensionsToLoad = [
    'fluid_styled_content',
  ];

  protected array $testExtensionsToLoad = [
    'myvendor/my-extension-headless',
  ];

  /**
   * The testing framework turns the page cache off.
   *
   * @var array<string, mixed>
   */
  protected array $configurationToUseInTestInstance = [
    'SYS' => [
      'caching' => [
        'cacheConfigurations' => [
          'pages' => ['backend' => Typo3DatabaseBackend::class],
        ],
      ],
    ],
  ];

  protected function setUp(): void
  {
    parent::setUp();
    $this->importCSVDataSet(__DIR__ . '/Fixtures/ConferenceHeadless.csv');
    $this->createSite('myvendor/my-extension-headless');
  }

  protected function createSite(string $set, string $typoScript = ''): void
  {
    $language = ['enabled' => true, 'flag' => 'global'];
    $this->get(SiteWriter::class)->write('main', [
      'rootPageId' => 1,
      'base' => self::HOST . '/',
      'dependencies' => [$set],
      'languages' => [
        [
          'title' => 'English',
          'navigationTitle' => 'English',
          'languageId' => 0,
          'base' => '/',
          'locale' => 'en_US.UTF-8',
          'hreflang' => 'en-us',
        ] + $language,
        [
          'title' => 'German',
          'navigationTitle' => 'Deutsch',
          'languageId' => 1,
          'base' => '/de/',
          'locale' => 'de_DE.UTF-8',
        ] + $language,
      ],
    ]);
    file_put_contents(
      $this->instancePath . '/typo3conf/sites/main/setup.typoscript',
      "page = PAGE\npage.10 < styles.content.get\n" . $typoScript,
    );
  }

  protected function open(string $path): ResponseInterface
  {
    return $this->executeFrontendSubRequest(
      new InternalRequest(self::HOST . $path),
    );
  }

  /**
   * @return array<string, mixed>
   */
  protected function openJson(string $path): array
  {
    $response = $this->open($path);
    self::assertSame(200, $response->getStatusCode(), $path);
    self::assertSame(
      'application/json; charset=utf-8',
      $response->getHeaderLine('Content-Type'),
    );

    return json_decode(
      (string)$response->getBody(),
      true,
      flags: JSON_THROW_ON_ERROR,
    );
  }
}
