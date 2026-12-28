<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Yaml\Yaml;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Imaging\IconRegistry;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Checks the plugin of the Extbase quick start: its registration, the list,
 * the detail view, and the links between them with and without the route
 * enhancer of the page.
 */
final class ConferenceListPluginTest extends FunctionalTestCase
{
  protected array $coreExtensionsToLoad = [
    'fluid_styled_content',
  ];

  protected array $testExtensionsToLoad = [
    'myvendor/my-extension-quickstart',
  ];

  protected function setUp(): void
  {
    parent::setUp();
    $this->importCSVDataSet(__DIR__ . '/Fixtures/ConferenceList.csv');
    $this->get(SiteWriter::class)->createNewBasicSite(
      'main',
      1,
      'https://www.example.org/',
    );
    $this->setUpFrontendRootPage(1, [
      'EXT:fluid_styled_content/Configuration/TypoScript/setup.typoscript',
    ]);
    $this->addTypoScriptToTemplateRecord(
      1,
      "page = PAGE\npage.10 < styles.content.get",
    );
  }

  #[Test]
  public function listShowsTheConferencesOfTheRecordStoragePage(): void
  {
    $html = $this->renderPage('https://www.example.org/');

    self::assertStringContainsString('<h2>TYPO3 Developer Days</h2>', $html);
    self::assertStringContainsString('<p>15.05.2027</p>', $html);
    self::assertStringContainsString('<h2>TYPO3 Camp</h2>', $html);
    self::assertStringNotContainsString('Conference outside the storage page', $html);
  }

  #[Test]
  public function listIsEmptyWithoutARecordStoragePage(): void
  {
    $html = $this->renderPage('https://www.example.org/without-storage-page');

    // The plugin is rendered, its list is empty
    self::assertStringContainsString('id="c2"', $html);
    self::assertStringNotContainsString('<h2>', $html);
  }

  #[Test]
  public function typoScriptSetsTheRecordStoragePage(): void
  {
    $this->addTypoScriptToTemplateRecord(
      1,
      'plugin.tx_myextensionquickstart.persistence.storagePid = 2',
    );

    $html = $this->renderPage('https://www.example.org/without-storage-page');

    self::assertStringContainsString('<h2>TYPO3 Developer Days</h2>', $html);
    self::assertStringContainsString('<h2>TYPO3 Camp</h2>', $html);
    self::assertStringNotContainsString('Conference outside the storage page', $html);
  }

  #[Test]
  public function pluginIsAContentElementTypeWithLabelAndIcon(): void
  {
    $items = array_column(
      $GLOBALS['TCA']['tt_content']['columns']['CType']['config']['items'],
      null,
      'value',
    );

    self::assertArrayHasKey('myextensionquickstart_conferencelist', $items);
    $item = $items['myextensionquickstart_conferencelist'];
    $languageService = $this->get(LanguageServiceFactory::class)->create('en');
    self::assertSame('Conference list', $languageService->sL($item['label']));
    self::assertSame('content-plugin', $item['icon']);
    self::assertTrue($this->get(IconRegistry::class)->isRegistered($item['icon']));
  }

  #[Test]
  public function linkWithoutRouteEnhancerContainsThePluginNamespace(): void
  {
    $html = $this->renderPage('https://www.example.org/');

    self::assertStringContainsString('tx_myextensionquickstart_conferencelist%5Baction%5D=show', $html);
    self::assertStringContainsString('tx_myextensionquickstart_conferencelist%5Bconference%5D=1', $html);
  }

  #[Test]
  public function routeEnhancerLinksTheDetailViewWithTheSlug(): void
  {
    $this->addRouteEnhancerOfThePage();

    $html = $this->renderPage('https://www.example.org/');

    self::assertStringContainsString('href="/conferences/typo3-developer-days"', $html);
    self::assertStringNotContainsString('tx_myextensionquickstart_conferencelist', $html);
  }

  #[Test]
  public function detailViewLoadsTheConferenceOfTheUrl(): void
  {
    $this->addRouteEnhancerOfThePage();

    $html = $this->renderPage('https://www.example.org/conferences/typo3-camp');

    self::assertStringContainsString('<h1>TYPO3 Camp</h1>', $html);
    self::assertStringContainsString('<p>30.09.2027</p>', $html);
    self::assertStringContainsString('Sessions planned by the participants.', $html);
  }

  /**
   * Adds the route enhancer exactly as the page shows it.
   */
  private function addRouteEnhancerOfThePage(): void
  {
    $snippet = Yaml::parseFile(
      dirname(__DIR__, 3)
      . '/Documentation/ExtensionArchitecture/Extbase/QuickStart/_snippets/_routing.yaml',
    );
    $configuration = $this->get(SiteFinder::class)->getSiteByIdentifier('main')->getConfiguration();
    $this->get(SiteWriter::class)->write('main', array_merge($configuration, $snippet));
  }

  private function renderPage(string $url): string
  {
    $response = $this->executeFrontendSubRequest(new InternalRequest($url));
    self::assertSame(200, $response->getStatusCode());

    return (string)$response->getBody();
  }
}
