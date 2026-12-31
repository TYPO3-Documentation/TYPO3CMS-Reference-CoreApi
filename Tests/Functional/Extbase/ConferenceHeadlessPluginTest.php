<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Checks the output of plugins in the JSON and the headers of the response.
 */
final class ConferenceHeadlessPluginTest extends ConferenceHeadlessTestCase
{
  private const TABLE = 'tx_myextensionheadless_domain_model_conference';

  #[Test]
  public function listPluginDeliversJson(): void
  {
    $elements = $this->openJson('/conferences/page.json')['content']['main'];

    self::assertSame([
      [
        'uid' => 12,
        'title' => 'Conference "Europe"',
        'link' => self::HOST . '/conferences/conference/12',
      ],
      [
        'uid' => 15,
        'title' => 'Developer Days',
        'link' => self::HOST . '/conferences/conference/15',
      ],
    ], $elements[3]['data']);
  }

  #[Test]
  public function pluginUsesTheStoragePageOfItsContentElement(): void
  {
    $page = $this->openJson('/conferences/europe/page.json');

    self::assertSame([], $page['content']['main'][0]['data']);
  }

  #[Test]
  public function suffixAfterTheDetailUrlDeliversTheDetailView(): void
  {
    $page = $this->openJson('/conferences/conference/12/page.json');

    self::assertSame(3, $page['id']);
    self::assertSame([
      'uid' => 12,
      'title' => 'Conference "Europe"',
      'description' => '<b>Bold</b> & more',
    ], $page['content']['main'][3]['data']);
  }

  #[Test]
  public function htmlPageStillRendersTheHtmlTemplates(): void
  {
    $response = $this->open('/conferences');

    self::assertStringStartsWith(
      'text/html',
      $response->getHeaderLine('Content-Type'),
    );
    self::assertStringContainsString(
      '<a href="/conferences/conference/12">',
      (string)$response->getBody(),
    );
  }

  #[Test]
  public function cacheableActionIsCachedWithThePage(): void
  {
    $this->openJson('/conferences/page.json');
    $this->updateConference(['title' => 'Changed']);
    $elements = $this->openJson('/conferences/page.json')['content']['main'];

    self::assertSame('Conference "Europe"', $elements[3]['data'][0]['title']);
  }

  #[Test]
  public function nonCacheableActionRunsOnEveryRequest(): void
  {
    $seats = $this->openJson('/seats/page.json')['content']['main'][0];
    self::assertSame(['uid' => 12, 'seatsLeft' => 3], $seats['data'][0]);

    $this->updateConference(['seats_left' => 2]);
    $seats = $this->openJson('/seats/page.json')['content']['main'][0];
    self::assertSame(['uid' => 12, 'seatsLeft' => 2], $seats['data'][0]);
  }

  #[Test]
  public function formatJsonBreaksThePlaceholderOfANonCacheableAction(): void
  {
    $this->addPartial('ContentElement', static fn(string $partial): string => strtr($partial, [
      '<f:cObject' => '<f:format.json><f:cObject',
      "tt_content\"\n  />" => "tt_content\"\n  /></f:format.json>",
    ]));
    $seats = $this->openJson('/seats/page.json')['content']['main'][0];

    self::assertIsString($seats['data']);
    self::assertStringContainsString('INT_SCRIPT', $seats['data']);
  }

  #[Test]
  public function firstContentAreaPartialWritesThreeFields(): void
  {
    $snippet = (string)file_get_contents(
      dirname(__DIR__, 3) . '/Documentation/ExtensionArchitecture/Extbase'
      . '/BeyondHtml/Headless/_snippets/_ContentArea.fluid.html',
    );
    $this->addPartial('ContentArea', static fn(): string => $snippet);
    $elements = $this->openJson('/conferences/page.json')['content']['main'];

    self::assertSame(
      ['uid' => 1, 'type' => 'textmedia', 'header' => 'Meet & greet'],
      $elements[0],
    );
  }

  #[Test]
  public function responseIsNotStoredByDefault(): void
  {
    self::assertSame(
      'private, no-store',
      $this->open('/conferences/page.json')->getHeaderLine('Cache-Control'),
    );
  }

  #[Test]
  public function sendCacheHeadersSkipsPagesWithNonCacheablePlugins(): void
  {
    $this->createSite(
      'myvendor/my-extension-headless',
      'pageJson.config.sendCacheHeaders = 1',
    );

    self::assertStringContainsString(
      'max-age=',
      $this->open('/conferences/page.json')->getHeaderLine('Cache-Control'),
    );
    self::assertSame(
      'private, no-store',
      $this->open('/seats/page.json')->getHeaderLine('Cache-Control'),
    );
  }

  #[Test]
  public function onlyTheCorsSetAllowsAnotherOrigin(): void
  {
    $header = 'Access-Control-Allow-Origin';
    self::assertFalse($this->open('/page.json')->hasHeader($header));

    $this->createSite('myvendor/my-extension-headless-cors');
    $this->openJson('/page.json');
    self::assertSame(
      'https://www.example.org',
      $this->open('/page.json')->getHeaderLine($header),
    );
  }

  #[Test]
  public function errorsAreHtmlPages(): void
  {
    foreach (['/unknown' => 404, '/members' => 403] as $path => $status) {
      $response = $this->open($path . '/page.json');

      self::assertSame($status, $response->getStatusCode());
      self::assertStringStartsWith(
        'text/html',
        $response->getHeaderLine('Content-Type'),
      );
    }
  }

  /**
   * @param array<string, int|string> $fields
   */
  private function updateConference(array $fields): void
  {
    $this->getConnectionPool()->getConnectionForTable(self::TABLE)
      ->update(self::TABLE, $fields, ['uid' => 12]);
  }

  /**
   * Replaces a partial with a changed copy.
   *
   * @param \Closure(string): string $change
   */
  private function addPartial(string $name, \Closure $change): void
  {
    $file = 'Partials/' . $name . '.fluid.html';
    $partial = (string)file_get_contents(ExtensionManagementUtility::extPath(
      'my_extension_headless',
      'Resources/Private/Json/' . $file,
    ));
    $folder = $this->instancePath . '/typo3temp/var/tests/' . $name . '/';
    GeneralUtility::mkdir_deep($folder . 'Partials');
    file_put_contents($folder . $file, $change($partial));
    $this->createSite(
      'myvendor/my-extension-headless',
      'pageJson.10.paths.20 = ' . $folder,
    );
  }
}
