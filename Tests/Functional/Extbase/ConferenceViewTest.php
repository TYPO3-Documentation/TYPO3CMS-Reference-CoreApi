<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Frontend\Page\CacheHashCalculator;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Checks which variables reach the templates and which template is rendered.
 */
final class ConferenceViewTest extends FunctionalTestCase
{
  protected array $coreExtensionsToLoad = [
    'fluid_styled_content',
  ];

  protected array $testExtensionsToLoad = [
    'myvendor/my-extension-view',
    __DIR__ . '/Fixtures/ViewSitePackage',
  ];

  protected function setUp(): void
  {
    parent::setUp();
    $this->importCSVDataSet(__DIR__ . '/Fixtures/ConferenceView.csv');
    $this->get(SiteWriter::class)->write('main', [
      'rootPageId' => 1,
      'base' => 'https://www.example.org/',
      'dependencies' => [
        'typo3/fluid-styled-content',
        'myvendor/my-extension-view',
      ],
      'languages' => [[
        'title' => 'English',
        'navigationTitle' => 'English',
        'languageId' => 0,
        'base' => '/',
        'locale' => 'en_US.UTF-8',
        'flag' => 'us',
      ]],
    ]);
    $this->addTypoScript('');
  }

  #[Test]
  public function listRendersAssignedVariablesAndViewHelpers(): void
  {
    $html = $this->renderPage('/');

    self::assertStringContainsString('<h1>Upcoming conferences</h1>', $html);
    self::assertStringContainsString('<h2>TYPO3 Developer Days</h2>', $html);
    self::assertStringContainsString('<p>15.05.2027</p>', $html);
    self::assertStringContainsString('<time datetime="2027-09-30">', $html);
    // Not published, so the tag style example skips it
    self::assertStringNotContainsString('<h2>TYPO3 Camp</h2>', $html);
    self::assertMatchesRegularExpression('#>\s*Details\s*</a>#', $html);
  }

  #[Test]
  public function initializeViewAssignsVariablesForEveryAction(): void
  {
    $footer = '<footer>TYPO3 Association</footer>';

    self::assertStringContainsString($footer, $this->renderPage('/'));
    self::assertStringContainsString($footer, $this->renderPage(
      $this->actionUrl(['action' => 'show', 'conference' => '1']),
    ));
  }

  #[Test]
  public function showFollowsRelationsAndReadsAnIndex(): void
  {
    $html = $this->renderPage(
      $this->actionUrl(['action' => 'show', 'conference' => '1']),
    );

    self::assertStringContainsString('<p>Main speaker: Ada</p>', $html);
    self::assertStringContainsString('<li>Grace</li>', $html);
    self::assertStringContainsString('<p>First speaker: Ada</p>', $html);
  }

  #[Test]
  public function renderWithANameUsesAnotherTemplate(): void
  {
    self::assertStringContainsString(
      '<p class="custom">First conference: TYPO3 Developer Days</p>',
      $this->renderPage($this->actionUrl(['action' => 'compact'])),
    );
  }

  #[Test]
  public function pathOfOnePluginDoesNotAffectTheOther(): void
  {
    self::assertStringContainsString(
      '<p class="teaser">TYPO3 Developer Days</p>',
      $this->renderPage('/teaser'),
    );
    self::assertStringNotContainsString('teaser', $this->renderPage('/'));
  }

  #[Test]
  public function sitePackageOverridesTheTemplateOfTheExtension(): void
  {
    $this->addTypoScript(str_replace(
      'tx_thirdpartyextension',
      'tx_myextensionview',
      (string)file_get_contents(
        dirname(__DIR__, 3) . '/Documentation/ExtensionArchitecture/Extbase'
        . '/View/_thirdPartyViewRootPaths.typoscript',
      ),
    ));

    self::assertStringContainsString('class="overridden"', $this->renderPage('/'));
    // The path of the plugin does not replace the path of the extension:
    // both lists are merged, and the higher key wins
    self::assertStringContainsString('class="overridden"', $this->renderPage('/teaser'));
    // Not part of the site package, so it still comes from the extension
    self::assertStringContainsString('Main speaker', $this->renderPage(
      $this->actionUrl(['action' => 'show', 'conference' => '1']),
    ));
  }

  #[Test]
  public function sameKeyIsReplacedByTheTypoScriptLoadedLast(): void
  {
    $path = 'EXT:my_sitepackage/Resources/Private/ThirdParty/Templates/';
    $this->addTypoScript(
      'plugin.tx_myextensionview_conferenceteaser.view'
      . '.templateRootPaths.10 = ' . $path,
    );

    self::assertStringContainsString('class="overridden"', $this->renderPage('/teaser'));
  }

  private function addTypoScript(string $typoScript): void
  {
    file_put_contents(
      $this->instancePath . '/typo3conf/sites/main/setup.typoscript',
      "page = PAGE\npage.10 < styles.content.get\n" . $typoScript,
    );
  }

  /**
   * @param array<string, string> $arguments
   */
  private function actionUrl(array $arguments): string
  {
    $query = http_build_query([
      'tx_myextensionview_conferencelist' => $arguments
        + ['controller' => 'Conference'],
    ]);
    $hash = $this->get(CacheHashCalculator::class)
      ->generateForParameters($query . '&id=1');

    return '/?' . $query . '&cHash=' . $hash;
  }

  private function renderPage(string $path): string
  {
    $response = $this->executeFrontendSubRequest(
      new InternalRequest('https://www.example.org' . $path),
    );
    self::assertSame(200, $response->getStatusCode());

    return (string)$response->getBody();
  }
}
