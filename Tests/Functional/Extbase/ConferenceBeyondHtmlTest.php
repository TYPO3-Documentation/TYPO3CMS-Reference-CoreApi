<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use MyVendor\MyExtensionBeyondHtml\Domain\Model\Conference;
use MyVendor\MyExtensionBeyondHtml\Domain\Repository\ConferenceRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Cache\Backend\Typo3DatabaseBackend;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Extbase\Mvc\View\JsonView;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Requests the feed, the page types, the JSON actions, and the middleware
 * endpoint of the "Beyond HTML" pages.
 */
final class ConferenceBeyondHtmlTest extends FunctionalTestCase
{
  private const TABLE = 'tx_myextensionbeyondhtml_domain_model_conference';
  private const BASE = 'https://www.example.org';

  /**
   * Page types of the test site that render a plugin directly
   */
  private const SETUP = <<<'TYPOSCRIPT'
    page = PAGE
    page.10 < styles.content.get

    jsonUpcoming = PAGE
    jsonUpcoming {
      typeNum = 1
      config.disableAllHeaderCode = 1
      10 = EXTBASEPLUGIN
      10.extensionName = MyExtensionBeyondHtml
      10.pluginName = ConferenceJson
    }

    jsonOnHtmlPage = PAGE
    jsonOnHtmlPage {
      typeNum = 2
      10 = TEXT
      10.value = <h1>Regular page</h1>
      20 < jsonUpcoming.10
    }

    feedOnItsOwn = PAGE
    feedOnItsOwn {
      typeNum = 3
      config.disableAllHeaderCode = 1
      10 = EXTBASEPLUGIN
      10.extensionName = MyExtensionBeyondHtml
      10.pluginName = ConferenceFeed
    }

    sameNumberAgain = PAGE
    sameNumberAgain {
      typeNum = 3
      config.disableAllHeaderCode = 1
      10 = TEXT
      10.value = Second page type
    }

    plugin.tx_myextensionbeyondhtml_conferencejson {
      persistence.storagePid = 10
    }
    plugin.tx_myextensionbeyondhtml_conferencelist {
      settings.itemsPerPage = 2
    }
    TYPOSCRIPT;

  protected array $coreExtensionsToLoad = [
    'fluid_styled_content',
  ];

  protected array $testExtensionsToLoad = [
    'myvendor/my-extension-beyond-html',
  ];

  /**
   * The testing framework switches the page cache off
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
    $this->importCSVDataSet(__DIR__ . '/Fixtures/ConferenceBeyondHtml.csv');
    $this->writeSite(conferenceStoragePid: 10);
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

  // PageType.rst: the feed

  #[Test]
  public function feedContainsTheSelectionOfTheFirstListAndNothingElse(): void
  {
    $response = $this->request('/europe/feed.xml');

    self::assertSame(200, $response->getStatusCode());
    self::assertSame(
      'application/rss+xml; charset=utf-8',
      $response->getHeaderLine('Content-Type'),
    );
    self::assertStringStartsWith(
      '<?xml version="1.0" encoding="utf-8"?>',
      (string)$response->getBody(),
    );
    self::assertStringEndsWith('</rss>', trim((string)$response->getBody()));
    $rss = $this->xml($response);
    self::assertSame(
      ['Past Days', 'Camp & <Friends>'],
      $this->values($rss, '//item/title'),
    );
    self::assertSame(
      ['In 2001', 'Tips & tricks'],
      $this->values($rss, '//item/description'),
    );
    self::assertSame(
      ['conference-1', 'conference-2'],
      $this->values($rss, '//guid'),
    );
    self::assertSame(
      ['Conferences'],
      $this->values($rss, '/rss/channel/title'),
    );
    self::assertSame(
      [self::BASE . '/europe'],
      $this->values($rss, '/rss/channel/link'),
    );
  }

  #[Test]
  public function feedFollowsTheStorageFoldersOfEachList(): void
  {
    $rss = $this->xml($this->request('/world/feed.xml'));

    self::assertSame(
      ['Past Days', 'Camp & <Friends>', 'Asia Summit', 'World Summit'],
      $this->values($rss, '//item/title'),
    );
  }

  #[Test]
  public function feedFollowsTheFilterForTheCurrentYear(): void
  {
    $this->update(1, ['conference_date' => time()]);

    self::assertSame(
      ['Past Days'],
      $this->values(
        $this->xml($this->request('/this-year/feed.xml')),
        '//item/title',
      ),
    );
  }

  #[Test]
  public function feedIsAvailableWithTheTypeParameter(): void
  {
    self::assertSame(
      (string)$this->request('/europe/feed.xml')->getBody(),
      (string)$this->request('/europe?type=1762214400')->getBody(),
    );
  }

  #[Test]
  public function feedIsEmptyOnAPageWithoutAList(): void
  {
    self::assertSame(
      '',
      trim((string)$this->request('/about/feed.xml')->getBody()),
    );
  }

  #[Test]
  public function feedIsProtectedLikeItsPage(): void
  {
    self::assertSame(
      $this->request('/members')->getStatusCode(),
      $this->request('/members/feed.xml')->getStatusCode(),
    );
    self::assertNotSame(
      200,
      $this->request('/members/feed.xml')->getStatusCode(),
    );
  }

  #[Test]
  public function feedAndPageAreCachedSeparatelyWithTheirContentType(): void
  {
    $page = $this->request('/europe');
    $feed = $this->request('/europe/feed.xml');
    $this->update(2, ['title' => 'New title']);
    $cachedPage = $this->request('/europe');
    $cachedFeed = $this->request('/europe/feed.xml');

    self::assertSame((string)$page->getBody(), (string)$cachedPage->getBody());
    self::assertSame((string)$feed->getBody(), (string)$cachedFeed->getBody());
    self::assertStringStartsWith(
      'text/html',
      $cachedPage->getHeaderLine('Content-Type'),
    );
    self::assertSame(
      'application/rss+xml; charset=utf-8',
      $cachedFeed->getHeaderLine('Content-Type'),
    );
  }

  #[Test]
  public function listLinksToItsFeedAndToTheSeats(): void
  {
    $page = $this->html($this->request('/europe'));

    self::assertSame(
      ['/europe/feed.xml'],
      array_values(array_unique($this->values(
        $page,
        '//a[.="Subscribe to this list as a feed"]/@href',
      ))),
    );
    self::assertSame(
      ['/europe?type=1762214402'],
      array_values(array_unique($this->values($page, '//ul/@data-seats-url'))),
    );
  }

  // PageType.rst: what the PAGE object renders decides the configuration

  #[Test]
  public function pluginOnItsOwnUsesPageZeroWithoutStoragePid(): void
  {
    self::assertSame(
      ['Without folder'],
      $this->values(
        $this->xml($this->request('/europe?type=3')),
        '//item/title',
      ),
    );
  }

  #[Test]
  public function firstPageTypeWithTheSameNumberIsRendered(): void
  {
    self::assertStringNotContainsString(
      'Second page type',
      (string)$this->request('/europe?type=3')->getBody(),
    );
  }

  #[Test]
  public function listOnItsOwnIgnoresTheContentElement(): void
  {
    $list = $this->html($this->request('/world?type=1762214401'));

    self::assertSame(
      ['Past Days', 'Camp & <Friends>'],
      $this->values($list, '//li/a'),
    );
    $next = $this->values(
      $list,
      '//a[normalize-space()="More conferences"]/@href',
    )[0];
    self::assertStringContainsString('type=1762214401', $next);
    self::assertStringContainsString('cHash=', $next);
    $response = $this->request($next);
    self::assertStringNotContainsString('<html', (string)$response->getBody());
    self::assertSame(
      ['Asia Summit'],
      $this->values($this->html($response), '//li/a'),
    );
  }

  /**
   * A storage folder in plugin.tx_<extension>_<plugin> would replace the ones
   * of the content elements
   */
  #[Test]
  public function listsOnTheRegularPageKeepTheirStorageFolders(): void
  {
    $page = $this->html($this->request('/europe'));

    self::assertSame(
      ['Past Days', 'Camp & <Friends>'],
      $this->values($page, '//*[@id="c2"]//li/a'),
    );
    self::assertSame(
      ['World Summit'],
      $this->values($page, '//*[@id="c3"]//li/a'),
    );
  }

  #[Test]
  public function shortListIsRenderedForItsElementOnEveryPage(): void
  {
    foreach (['/', '/europe', '/about'] as $path) {
      $response = $this->request($path . '?type=1762214403');

      self::assertStringNotContainsString(
        '<html',
        (string)$response->getBody(),
      );
      self::assertSame(
        ['World Summit'],
        $this->values($this->html($response), '//li/a'),
      );
    }
  }

  // Ajax.rst

  #[Test]
  public function seatsAreABareArrayOfUpcomingConferences(): void
  {
    $response = $this->request('/europe?type=1762214402');

    self::assertStringStartsWith(
      'application/json',
      $response->getHeaderLine('Content-Type'),
    );
    self::assertSame(
      '[{"uid":2,"seatsLeft":4},{"uid":3,"seatsLeft":0}]',
      (string)$response->getBody(),
    );
  }

  #[Test]
  public function seatsAreCurrentWhileTheListIsCached(): void
  {
    $list = (string)$this->request('/europe')->getBody();
    $this->request('/europe?type=1762214402');
    $this->update(2, ['registrations' => 7, 'title' => 'New title']);
    $seats = $this->request('/europe?type=1762214402');

    self::assertSame($list, (string)$this->request('/europe')->getBody());
    self::assertSame(
      '[{"uid":2,"seatsLeft":3},{"uid":3,"seatsLeft":0}]',
      (string)$seats->getBody(),
    );
    self::assertStringStartsWith(
      'application/json',
      $seats->getHeaderLine('Content-Type'),
    );
  }

  #[Test]
  public function twoListsOnAPageAddTheScriptOnce(): void
  {
    $page = $this->html($this->request('/europe'));

    self::assertCount(2, $this->values($page, '//ul[@data-seats-url]'));
    self::assertCount(
      1,
      $this->values($page, '//script[contains(@src, "conference-seats.js")]'),
    );
    self::assertCount(
      1,
      $this->values($page, '//li[@data-conference="2"]/span[@hidden]/span'),
    );
  }

  #[Test]
  public function translatedListLinksToTheSeatsInItsLanguage(): void
  {
    $page = $this->html($this->request('/de/europa'));

    self::assertContains(
      '/de/europa?type=1762214402',
      $this->values($page, '//ul/@data-seats-url'),
    );
  }

  #[Test]
  public function errorStatusReachesTheBrowserAndIsNotCached(): void
  {
    $uri = $this->uri('conferenceseats', 'conference', 1762214402, 99);
    $error = $this->request($uri);

    self::assertSame(404, $error->getStatusCode());
    self::assertStringStartsWith(
      'application/json',
      $error->getHeaderLine('Content-Type'),
    );
    self::assertSame(
      '{"error":"Conference not found"}',
      (string)$error->getBody(),
    );

    $this->getConnectionPool()->getConnectionForTable(self::TABLE)->insert(
      self::TABLE,
      ['uid' => 99, 'pid' => 10, 'title' => 'New', 'seats' => 8],
    );
    $response = $this->request($uri);
    self::assertSame(200, $response->getStatusCode());
    self::assertSame(
      '{"uid":99,"seatsLeft":8}',
      (string)$response->getBody(),
    );
  }

  #[Test]
  public function cacheableActionIsDeliveredFromThePageCache(): void
  {
    $uri = $this->uri('conferenceseats', 'conference', 1762214402, 2);
    $this->request($uri);
    $this->update(2, ['registrations' => 9]);
    $response = $this->request($uri);

    self::assertSame('{"uid":2,"seatsLeft":4}', (string)$response->getBody());
    self::assertStringStartsWith(
      'application/json',
      $response->getHeaderLine('Content-Type'),
    );
  }

  // JsonView.rst

  #[Test]
  public function severalVariablesBecomeAnObject(): void
  {
    $response = $this->request('/europe?type=1');

    self::assertStringStartsWith(
      'application/json',
      $response->getHeaderLine('Content-Type'),
    );
    self::assertSame(
      [
        'conferences' => [
          [
            'uid' => 2,
            'title' => 'Camp & <Friends>',
            'conferenceDate' => date(DATE_ATOM, 4102444800),
          ],
          [
            'uid' => 3,
            'title' => 'Asia Summit',
            'conferenceDate' => date(DATE_ATOM, 4102531200),
          ],
        ],
        'total' => 2,
      ],
      json_decode((string)$response->getBody(), true),
    );
  }

  #[Test]
  public function encodedJsonNeedsNoTemplate(): void
  {
    $response = $this->request($this->uri('conferencejson', 'count', 1));

    self::assertSame('{"count":3}', (string)$response->getBody());
    self::assertStringStartsWith(
      'application/json',
      $response->getHeaderLine('Content-Type'),
    );
  }

  #[Test]
  public function jsonOnARegularPageIsInsertedIntoTheHtml(): void
  {
    $response = $this->request('/europe?type=2');

    self::assertStringContainsString(
      '<h1>Regular page</h1>{"conferences":',
      (string)$response->getBody(),
    );
    self::assertStringContainsString('<html', (string)$response->getBody());
    self::assertStringStartsWith(
      'application/json',
      $response->getHeaderLine('Content-Type'),
    );
  }

  #[Test]
  public function jsonViewRendersOnlyTheVariableValueByDefault(): void
  {
    $view = new JsonView();
    $view->assign('conferences', ['Camp']);
    self::assertSame('null', $view->render());

    $view->assign('value', 'default');
    self::assertSame('"default"', $view->render());

    $view->setVariablesToRender(['conferences']);
    self::assertSame('["Camp"]', $view->render());
  }

  #[Test]
  public function jsonViewLeavesOutTheDateOfAModel(): void
  {
    $conference = $this->get(ConferenceRepository::class)->findByUid(2);
    self::assertInstanceOf(Conference::class, $conference);
    $view = new JsonView();
    $view->assign('value', $conference);

    $json = json_decode($view->render(), true);
    ksort($json);
    self::assertSame(
      ['description', 'pid', 'region', 'seatsLeft', 'title', 'uid'],
      array_keys($json),
    );
  }

  // Middleware.rst

  /**
   * @return \Generator<string, array{string}>
   */
  public static function endpoints(): \Generator
  {
    yield 'default language' => ['/api/seats.json'];
    yield 'language with trailing slash' => ['/de/api/seats.json'];
    yield 'language without trailing slash' => ['/fr/api/seats.json'];
  }

  #[DataProvider('endpoints')]
  #[Test]
  public function endpointAnswersInEveryLanguage(string $path): void
  {
    $response = $this->request($path);

    self::assertSame(200, $response->getStatusCode());
    self::assertStringStartsWith(
      'application/json',
      $response->getHeaderLine('Content-Type'),
    );
    self::assertSame('no-store', $response->getHeaderLine('Cache-Control'));
    self::assertSame(
      (string)$this->request('/europe?type=1762214402')->getBody(),
      (string)$response->getBody(),
    );
  }

  #[Test]
  public function endpointIsNotCached(): void
  {
    $this->request('/api/seats.json');
    $this->update(2, ['registrations' => 7]);

    self::assertStringContainsString(
      '{"uid":2,"seatsLeft":3}',
      (string)$this->request('/api/seats.json')->getBody(),
    );
  }

  #[Test]
  public function endpointAllowsOnlyGet(): void
  {
    $response = $this->executeFrontendSubRequest(
      (new InternalRequest(self::BASE . '/api/seats.json'))
        ->withMethod('POST'),
    );

    self::assertSame(405, $response->getStatusCode());
    self::assertSame('GET', $response->getHeaderLine('Allow'));
  }

  #[Test]
  public function endpointWithoutStorageFolderIsNotFound(): void
  {
    $this->writeSite(conferenceStoragePid: 0);

    self::assertSame(404, $this->request('/api/seats.json')->getStatusCode());
  }

  #[Test]
  public function endpointDoesNotAnswerInMaintenanceMode(): void
  {
    // A request in a test reads the configuration files of the instance again
    $file = Environment::getConfigPath() . '/system/additional.php';
    file_put_contents($file, <<<'PHP'
      <?php
      $GLOBALS['TYPO3_CONF_VARS']['FE']['pageUnavailable_force'] = true;
      $GLOBALS['TYPO3_CONF_VARS']['SYS']['devIPmask'] = '';
      PHP);
    try {
      $response = $this->request('/api/seats.json');
    } finally {
      unlink($file);
    }

    self::assertSame(503, $response->getStatusCode());
  }

  private function writeSite(int $conferenceStoragePid): void
  {
    $language = static fn(int $id, string $code, string $base): array => [
      'languageId' => $id,
      'title' => $code,
      'locale' => $code,
      'base' => $base,
    ];
    $path = Environment::getConfigPath() . '/sites/main';
    $this->get(SiteWriter::class)->write('main', [
      'rootPageId' => 1,
      'base' => self::BASE . '/',
      'dependencies' => [
        'typo3/fluid-styled-content',
        'myvendor/my-extension-beyond-html',
      ],
      'settings' => [
        'myExtensionBeyondHtml' => [
          'conferenceStoragePid' => $conferenceStoragePid,
        ],
      ],
      'languages' => [
        $language(0, 'en-US', '/'),
        $language(1, 'de-DE', '/de/'),
        $language(2, 'fr-FR', '/fr'),
      ],
    ]);
    file_put_contents($path . '/setup.typoscript', self::SETUP);
  }

  private function request(string $path): ResponseInterface
  {
    return $this->executeFrontendSubRequest(
      new InternalRequest(self::BASE . $path),
    );
  }

  /**
   * Builds the URL of an action on the page "Europe", with the cHash
   */
  private function uri(
    string $plugin,
    string $action,
    int $type,
    ?int $conference = null,
  ): string {
    $uri = $this->get(SiteFinder::class)->getSiteByIdentifier('main')
      ->getRouter()
      ->generateUri(2, [
        'type' => $type,
        'tx_myextensionbeyondhtml_' . $plugin => array_filter([
          'action' => $action,
          'conference' => $conference,
        ]),
      ]);

    return $uri->getPath() . '?' . $uri->getQuery();
  }

  /**
   * @param array<string, int|string> $values
   */
  private function update(int $uid, array $values): void
  {
    $this->getConnectionPool()->getConnectionForTable(self::TABLE)
      ->update(self::TABLE, $values, ['uid' => $uid]);
  }

  private function xml(ResponseInterface $response): \DOMXPath
  {
    $document = new \DOMDocument();
    self::assertTrue($document->loadXML((string)$response->getBody()));

    return new \DOMXPath($document);
  }

  private function html(ResponseInterface $response): \DOMXPath
  {
    self::assertSame(200, $response->getStatusCode());
    $document = new \DOMDocument();
    $document->loadHTML((string)$response->getBody(), LIBXML_NOERROR);

    return new \DOMXPath($document);
  }

  /**
   * @return list<string>
   */
  private function values(\DOMXPath $document, string $query): array
  {
    $values = [];
    foreach ($document->query($query) ?: [] as $node) {
      $values[] = trim((string)$node->nodeValue);
    }

    return $values;
  }
}
