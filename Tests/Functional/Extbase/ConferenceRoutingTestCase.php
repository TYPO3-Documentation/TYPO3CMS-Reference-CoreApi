<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use Psr\Http\Message\ResponseInterface;
use Symfony\Component\Yaml\Yaml;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Opens the pages of a site that uses one of the site sets of the extension.
 */
abstract class ConferenceRoutingTestCase extends FunctionalTestCase
{
  protected const CONFERENCES = 'tx_myextensionrouting_domain_model_conference';

  protected array $coreExtensionsToLoad = [
    'fluid_styled_content',
  ];

  protected array $testExtensionsToLoad = [
    'myvendor/my-extension-routing',
  ];

  protected function setUp(): void
  {
    parent::setUp();
    $this->importCSVDataSet(__DIR__ . '/Fixtures/ConferenceRouting.csv');
    // Together with the fixtures, the list has a second page
    $connection = $this->getConnectionPool()
      ->getConnectionForTable(self::CONFERENCES);
    for ($number = 1; $number <= 8; $number++) {
      $connection->insert(self::CONFERENCES, [
        'pid' => 2,
        'title' => 'Conference ' . $number,
        'slug' => 'conference-' . $number,
        'conference_date' => 1767225600 + $number * 86400,
        'status' => 1,
      ]);
    }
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
   * @param array<string, mixed> $configuration
   */
  protected function createSite(string $set, array $configuration = []): void
  {
    $this->get(SiteWriter::class)->write('main', array_replace([
      'rootPageId' => 1,
      'base' => 'https://www.example.org/',
      'dependencies' => $set === ''
        ? ['typo3/fluid-styled-content']
        : ['typo3/fluid-styled-content', $set],
      'languages' => [
        [
          'title' => 'English',
          'enabled' => true,
          'languageId' => 0,
          'base' => '/',
          'locale' => 'en_US.UTF-8',
          'navigationTitle' => 'English',
          'flag' => 'us',
        ],
      ],
    ], $configuration));
    file_put_contents(
      $this->instancePath . '/typo3conf/sites/main/setup.typoscript',
      "page = PAGE\npage.10 < styles.content.get",
    );
  }

  /**
   * Uses the route enhancers of a site set with a few changes.
   *
   * @param array<string, mixed> $changes
   */
  protected function createSiteWithChanges(string $set, array $changes): void
  {
    $file = ExtensionManagementUtility::extPath(
      'my_extension_routing',
      'Configuration/Sets/' . $set . '/route-enhancers.yaml',
    );
    $enhancers = Yaml::parseFile($file)['routeEnhancers'];
    $name = (string)array_key_first($enhancers);
    $enhancers[$name] = array_replace($enhancers[$name], $changes);
    $this->createSite('', ['routeEnhancers' => $enhancers]);
  }

  protected function open(string $path): ResponseInterface
  {
    return $this->executeFrontendSubRequest(
      new InternalRequest('https://www.example.org' . $path),
    );
  }

  protected function heading(string $path): string
  {
    $response = $this->open($path);
    self::assertSame(200, $response->getStatusCode(), $path);
    preg_match('#<h1>(.*?)</h1>#', (string)$response->getBody(), $match);

    return $match[1] ?? '';
  }

  protected function assertStatus(int $status, string $path): void
  {
    self::assertSame($status, $this->open($path)->getStatusCode(), $path);
  }

  /**
   * @return array<int|string, string> the target of each link, by its text
   */
  protected function links(string $path): array
  {
    $response = $this->open($path);
    self::assertSame(200, $response->getStatusCode(), $path);
    $document = new \DOMDocument();
    $document->loadHTML((string)$response->getBody(), LIBXML_NOERROR);
    $links = [];
    foreach ($document->getElementsByTagName('a') as $link) {
      $links[trim($link->textContent)] = $link->getAttribute('href');
    }

    return $links;
  }
}
