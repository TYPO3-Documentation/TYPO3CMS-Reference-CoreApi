<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Seo;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Cache\Backend\Typo3DatabaseBackend;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Frontend\Page\CacheHashCalculator;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Checks when a plugin can change the canonical URL that EXT:seo generates.
 */
final class CanonicalUrlTest extends FunctionalTestCase
{
  private const COMPLETE_LIST = 'https://www.example.org/products';

  protected array $coreExtensionsToLoad = [
    'seo',
  ];

  protected array $testExtensionsToLoad = [
    'myvendor/my-extension',
  ];

  // The testing framework switches the page cache off by default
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
  ];

  protected function setUp(): void
  {
    parent::setUp();
    $this->importCSVDataSet(__DIR__ . '/Fixtures/CanonicalUrl.csv');
    $this->get(SiteWriter::class)->createNewBasicSite(
      'main',
      1,
      'https://www.example.org/',
    );
    $this->setUpFrontendRootPage(1);
  }

  #[Test]
  public function canonicalUrlLeavesOutTheCategoryByDefault(): void
  {
    $this->addPlugin('TEXT');

    self::assertSame(
      [self::COMPLETE_LIST],
      $this->canonicalUrls($this->urlOfCategory()),
    );
  }

  #[Test]
  public function uncachedPluginReplacesTheCanonicalUrl(): void
  {
    $this->addPlugin('USER_INT');
    $url = $this->urlOfCategory();

    // The second request gets the page from the page cache
    self::assertSame(
      [[$url], [$url]],
      [$this->canonicalUrls($url), $this->canonicalUrls($url)],
    );

    // Without a category, the plugin does not change the canonical URL
    self::assertSame(
      [self::COMPLETE_LIST],
      $this->canonicalUrls(self::COMPLETE_LIST),
    );
  }

  #[Test]
  public function cachedPluginDoesNotReplaceTheCanonicalUrl(): void
  {
    $this->addPlugin('USER');

    self::assertSame(
      [self::COMPLETE_LIST],
      $this->canonicalUrls($this->urlOfCategory()),
    );
  }

  private function addPlugin(string $contentObject): void
  {
    $this->addTypoScriptToTemplateRecord(1, <<<TYPOSCRIPT
      page = PAGE
      page.10 = $contentObject
      page.10 {
        value = <p>The list of products</p>
        userFunc = MyVendor\MyExtension\UserFunctions\ProductList->render
      }
      TYPOSCRIPT);
  }

  private function urlOfCategory(): string
  {
    $cacheHash = $this->get(CacheHashCalculator::class)
      ->generateForParameters('id=2&category=3');

    return self::COMPLETE_LIST . '?category=3&cHash=' . $cacheHash;
  }

  /**
   * @return list<string>
   */
  private function canonicalUrls(string $url): array
  {
    $response = $this->executeFrontendSubRequest(new InternalRequest($url));
    $html = (string)$response->getBody();
    self::assertSame(200, $response->getStatusCode());
    self::assertStringContainsString('<p>The list of products</p>', $html);
    preg_match_all('#<link rel="canonical" href="([^"]*)"#', $html, $matches);

    return array_map(html_entity_decode(...), $matches[1]);
  }
}
