<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Http\Stream;
use TYPO3\CMS\Frontend\Page\CacheHashCalculator;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Shows conferences of a main site on a country site. Both sites offer
 * English, Polish, and Italian, but number them differently.
 */
final class ConferenceCrossSiteTest extends FunctionalTestCase
{
  private const TABLE = 'tx_myextensioncrosssite_domain_model_conference';

  protected array $coreExtensionsToLoad = [
    'fluid_styled_content',
  ];

  protected array $testExtensionsToLoad = [
    'myvendor/my-extension-cross-site',
    __DIR__ . '/Fixtures/CrossSiteVariants',
  ];

  protected function setUp(): void
  {
    parent::setUp();
    $this->importCSVDataSet(__DIR__ . '/Fixtures/ConferenceCrossSite.csv');
    $this->get(SiteWriter::class)->write('main', [
      'rootPageId' => 1,
      'base' => 'https://main.example.org/',
      'languages' => [
        $this->language(0, '/', 'en_US.UTF-8'),
        $this->language(1, '/pl/', 'pl_PL.UTF-8', 'fallback', '0'),
        $this->language(2, '/it/', 'it_IT.UTF-8'),
      ],
    ]);
    $this->get(SiteWriter::class)->write('country', [
      'rootPageId' => 10,
      'base' => 'https://country.example.org/',
      'dependencies' => [
        'typo3/fluid-styled-content',
        'myvendor/my-extension-cross-site',
      ],
      'settings' => [
        'myExtensionCrossSite' => [
          'storageSiteIdentifier' => 'main',
          'storagePageId' => 2,
          'localStoragePageId' => 12,
        ],
      ],
      'languages' => [
        $this->language(0, '/', 'pl-PL'),
        $this->language(1, '/en/', 'en-US'),
        $this->language(2, '/it/', 'it-IT', 'fallback', '0'),
        $this->language(3, '/de/', 'de-DE'),
      ],
    ]);
    file_put_contents(
      $this->instancePath . '/typo3conf/sites/country/setup.typoscript',
      <<<'TYPOSCRIPT'
        page = PAGE
        page.10 < styles.content.get
        plugin.tx_crosssitevariants.persistence.storagePid = 2, 12
        TYPOSCRIPT,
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

  /**
   * @return \Generator<string, array{string, list<string>}>
   */
  public static function languages(): \Generator
  {
    yield 'Polish, with the fallback of the main site' => [
      '/',
      ['Polski oboz: Hala', 'Not translated: Hala'],
    ];
    yield 'English' => ['/en/', ['English camp: Hall', 'Not translated: Hall']];
    yield 'Italian, strict in the main site' => [
      '/it/',
      ['Campo italiano: Sala'],
    ];
    yield 'German, not offered by the main site' => [
      '/de/',
      ['English camp: Hall', 'Not translated: Hall'],
    ];
  }

  /**
   * @param list<string> $expected
   */
  #[DataProvider('languages')]
  #[Test]
  public function listMatchesTheLanguageByItsLocale(
    string $path,
    array $expected,
  ): void {
    self::assertSame($expected, $this->items($this->request($path)));
  }

  /**
   * @return \Generator<string, array{string, string, list<string>}>
   */
  public static function variants(): \Generator
  {
    yield 'wrong language in Polish' => [
      '/',
      'configuredPages',
      ['English camp: Hall', 'Not translated: Hall', 'Lokalna:'],
    ];
    yield 'wrong language in English' => [
      '/en/',
      'configuredPages',
      ['Polski oboz: Hala'],
    ];
    yield 'fallback of the country site in Italian' => [
      '/it/',
      'configuredPages',
      ['Campo italiano: Sala', 'Not translated: Sala', 'Lokalna:'],
    ];
    yield 'fallback set in PHP' => [
      '/it/',
      'ownFallback',
      ['Campo italiano: Sala', 'Not translated: Sala'],
    ];
    yield 'no restriction to pages' => [
      '/',
      'allPages',
      ['English camp: Hall', 'Not translated: Hall', 'Lokalna:'],
    ];
  }

  /**
   * @param list<string> $expected
   */
  #[DataProvider('variants')]
  #[Test]
  public function otherQueriesUseTheLanguageOfTheRenderedSite(
    string $language,
    string $action,
    array $expected,
  ): void {
    self::assertSame(
      $expected,
      $this->items($this->request($this->variant($language, $action))),
    );
  }

  #[Test]
  public function newConferenceIsStoredInTheLocalFolder(): void
  {
    $list = $this->xpath($this->request('/en/'));
    $form = $this->xpath($this->request($list->evaluate('string(//a/@href)')));
    $pairs = [];
    foreach ($form->query('//form//input[@name]') ?: [] as $input) {
      assert($input instanceof \DOMElement);
      $value = $input->getAttribute('id') === 'title'
        ? 'New'
        : $input->getAttribute('value');
      $pairs[] = urlencode($input->getAttribute('name')) . '='
        . urlencode($value);
    }
    parse_str(implode('&', $pairs), $body);
    // The body has to be set, or the testing framework builds it from the
    // parsed body, which only works for values that are not nested
    $stream = new Stream('php://temp', 'rw');
    $stream->write(http_build_query($body));
    $response = $this->executeFrontendSubRequest(
      (new InternalRequest(
        'https://country.example.org' . $form->evaluate('string(//form/@action)'),
      ))
        ->withMethod('POST')
        ->withHeader('Content-Type', 'application/x-www-form-urlencoded')
        ->withBody($stream)
        ->withParsedBody($body),
    );

    self::assertSame(303, $response->getStatusCode());
    // English is language 1 here, but Extbase writes the default language
    self::assertSame(['pid' => 12, 'sys_language_uid' => 0], $this->newRecord());
  }

  /**
   * @return \Generator<string, array{string, int}>
   */
  public static function writeTargets(): \Generator
  {
    yield 'first entry of the storagePid' => ['createInFirstPage', 2];
    yield 'page of the object' => ['createInNamedPage', 3];
  }

  #[DataProvider('writeTargets')]
  #[Test]
  public function pageOfANewRecordWithoutNewRecordStoragePid(
    string $action,
    int $page,
  ): void {
    $this->request($this->variant('/', $action));

    self::assertSame(
      ['pid' => $page, 'sys_language_uid' => 0],
      $this->newRecord(),
    );
  }

  /**
   * @return array<string, int|string>
   */
  private function language(
    int $id,
    string $base,
    string $locale,
    string $fallbackType = 'strict',
    string $fallbacks = '',
  ): array {
    return [
      'title' => $locale,
      'navigationTitle' => $locale,
      'languageId' => $id,
      'base' => $base,
      'locale' => $locale,
      'flag' => 'global',
      // TYPO3 v14 reads the first option, TYPO3 v15 the second one
      'fallbackType' => $fallbackType,
      'languageMode' => 'overlays',
      'fallbacks' => $fallbacks,
    ];
  }

  private function variant(string $language, string $action): string
  {
    $query = http_build_query(['tx_crosssitevariants_variants' => [
      'action' => $action,
      'controller' => 'Variants',
    ]]);
    $hash = $this->get(CacheHashCalculator::class)
      ->generateForParameters($query . '&id=13');

    return $language . 'variants?' . $query . '&cHash=' . $hash;
  }

  private function request(string $path): ResponseInterface
  {
    $response = $this->executeFrontendSubRequest(
      new InternalRequest('https://country.example.org' . $path),
    );
    self::assertSame(200, $response->getStatusCode(), $path);

    return $response;
  }

  private function xpath(ResponseInterface $response): \DOMXPath
  {
    $document = new \DOMDocument();
    $document->loadHTML((string)$response->getBody(), LIBXML_NOERROR);

    return new \DOMXPath($document);
  }

  /**
   * @return list<string>
   */
  private function items(ResponseInterface $response): array
  {
    $items = [];
    foreach ($this->xpath($response)->query('//li') ?: [] as $item) {
      assert($item instanceof \DOMElement);
      $items[] = trim($item->textContent);
    }

    return $items;
  }

  /**
   * @return array<string, int>
   */
  private function newRecord(): array
  {
    $row = $this->getConnectionPool()->getConnectionForTable(self::TABLE)
      ->select(['pid', 'sys_language_uid'], self::TABLE, ['title' => 'New'])
      ->fetchAssociative();
    self::assertIsArray($row);

    return array_map(intval(...), $row);
  }
}
