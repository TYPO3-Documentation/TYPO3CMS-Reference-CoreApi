<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Routing;

use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Yaml\Yaml;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Checks the example for the keyword "root" in limitToPages, on the page on
 * route enhancers.
 */
final class LimitToPagesRootTest extends FunctionalTestCase
{
  private const SNIPPET = __DIR__ . '/../../../Documentation/ApiOverview'
    . '/Routing/EnhancementsAspects/_codesnippets/_limitToPagesRoot.yaml';

  protected array $coreExtensionsToLoad = [
    'seo',
  ];

  protected array $testExtensionsToLoad = [
    'myvendor/my-extension',
  ];

  protected function setUp(): void
  {
    parent::setUp();
    $this->importCSVDataSet(__DIR__ . '/../XmlSitemap/Fixtures/Events.csv');
  }

  #[Test]
  public function sitemapIsAvailableBelowEveryPageWithoutALimitation(): void
  {
    $this->createSite('unlimited', []);

    self::assertSame(200, $this->statusOf('/sitemap.xml'));
    self::assertSame(200, $this->statusOf('/event/sitemap.xml'));
  }

  #[Test]
  public function sitemapIsOnlyAvailableOnTheRootPage(): void
  {
    $this->createSite('limited', $this->snippet());

    self::assertSame(200, $this->statusOf('/sitemap.xml'));
    self::assertSame(200, $this->statusOf('/sitemap-type/pages/sitemap.xml'));
    self::assertSame(404, $this->statusOf('/event/sitemap.xml'));
  }

  #[Test]
  public function feedGetsItsSuffixOnAllPages(): void
  {
    $this->createSite('limited', $this->snippet());
    $router = $this->get(SiteFinder::class)->getSiteByPageId(1)->getRouter();

    self::assertSame(
      '/feed.xml',
      $router->generateUri(1, ['type' => 9818])->getPath(),
    );
    self::assertSame(
      '/event/feed.xml',
      $router->generateUri(43, ['type' => 9818])->getPath(),
    );
  }

  /**
   * @return array<string, mixed>
   */
  private function snippet(): array
  {
    $snippet = Yaml::parseFile(self::SNIPPET);
    self::assertIsArray($snippet);

    return $snippet;
  }

  /**
   * @param array<string, mixed> $changes
   */
  private function createSite(string $identifier, array $changes): void
  {
    $this->get(SiteWriter::class)->write($identifier, [
      'rootPageId' => 1,
      'base' => 'https://www.example.org/',
      'dependencies' => ['myvendor/my-extension'],
      'languages' => [[
        'languageId' => 0,
        'title' => 'English',
        'locale' => 'en_US.UTF-8',
        'base' => '/',
      ]],
      ...$changes,
    ]);
  }

  private function statusOf(string $path): int
  {
    return $this->executeFrontendSubRequest(
      new InternalRequest('https://www.example.org' . $path),
    )->getStatusCode();
  }
}
