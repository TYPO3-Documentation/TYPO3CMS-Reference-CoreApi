<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Http\Stream;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Opens the paginated list and stores conferences through the two forms.
 */
final class ConferenceQueriesPluginTest extends FunctionalTestCase
{
  private const TABLE = 'tx_myextensionqueries_domain_model_conference';

  protected array $coreExtensionsToLoad = [
    'fluid_styled_content',
  ];

  protected array $testExtensionsToLoad = [
    'myvendor/my-extension-queries',
  ];

  protected function setUp(): void
  {
    parent::setUp();
    $this->importCSVDataSet(__DIR__ . '/Fixtures/ConferenceQueries.csv');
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

  #[Test]
  public function listShowsTenConferencesPerPage(): void
  {
    $connection = $this->getConnectionPool()->getConnectionForTable(self::TABLE);
    for ($number = 4; $number <= 12; $number++) {
      $connection->insert(self::TABLE, [
        'pid' => 2,
        'title' => 'Conference ' . $number,
        'conference_date' => 4102531200 + $number * 86400,
      ]);
    }

    $first = $this->request('https://www.example.org/');
    self::assertCount(10, $this->texts($first, '//li'));
    self::assertSame(['1', '2'], $this->texts($first, '//nav/a'));

    $second = $this->follow($first, '2');
    self::assertSame(
      ['Conference 11', 'Conference 12'],
      $this->texts($second, '//li'),
    );
  }

  /**
   * The redirect to the show action needs the uid of the new conference.
   */
  #[Test]
  public function createActionRedirectsToTheNewConference(): void
  {
    $list = $this->request('https://www.example.org/');
    $form = $this->follow($list, 'Add a conference');
    $html = $this->submit($form, 'Created');

    self::assertSame(['Created'], $this->texts($html, '//h1'));
    self::assertSame(1, $this->countByTitle('Created'));
  }

  /**
   * The action does not call persistAll() before it returns the redirect.
   */
  #[Test]
  public function saveActionAddsANewConference(): void
  {
    $list = $this->request('https://www.example.org/');
    $form = $this->follow($list, 'Add a conference and return to the list');
    $html = $this->submit($form, 'Saved');

    self::assertContains('Saved', $this->texts($html, '//li'));
    self::assertSame(1, $this->countByTitle('Saved'));
  }

  #[Test]
  public function saveActionUpdatesAnExistingConference(): void
  {
    $list = $this->request('https://www.example.org/');
    $form = $this->follow($this->follow($list, 'PHP Meetup'), 'Edit');
    $html = $this->submit($form, 'PHP Day');

    self::assertSame(
      ['Symfony Day', 'TYPO3 Camp', 'PHP Day'],
      $this->texts($html, '//li'),
    );
    self::assertSame(1, $this->countByTitle('PHP Day'));
    self::assertSame(0, $this->countByTitle('PHP Meetup'));
  }

  private function follow(string $html, string $link): string
  {
    $href = $this->xpath($html)
      ->evaluate('string(//a[normalize-space(.)="' . $link . '"]/@href)');
    self::assertNotSame('', $href, 'Link not found: ' . $link);

    return $this->request('https://www.example.org' . $href);
  }

  /**
   * Submits the form with a new title and follows the redirect.
   */
  private function submit(string $html, string $title): string
  {
    $page = $this->xpath($html);
    $pairs = [];
    foreach ($page->query('//form//input[@name]') ?: [] as $input) {
      assert($input instanceof \DOMElement);
      $value = $input->getAttribute('id') === 'title'
        ? $title
        : $input->getAttribute('value');
      $pairs[] = urlencode($input->getAttribute('name'))
        . '=' . urlencode($value);
    }
    self::assertNotSame([], $pairs, 'Form not found');
    parse_str(implode('&', $pairs), $body);
    $action = $page->evaluate('string(//form/@action)');
    // The body has to be set, or the testing framework builds it from the
    // parsed body, which only works for values that are not nested
    $stream = new Stream('php://temp', 'rw');
    $stream->write(http_build_query($body));
    $response = $this->executeFrontendSubRequest(
      (new InternalRequest('https://www.example.org' . $action))
        ->withMethod('POST')
        ->withHeader('Content-Type', 'application/x-www-form-urlencoded')
        ->withBody($stream)
        ->withParsedBody($body),
    );
    self::assertSame(303, $response->getStatusCode());

    return $this->request($response->getHeaderLine('Location'));
  }

  private function request(string $uri): string
  {
    $response = $this->executeFrontendSubRequest(new InternalRequest($uri));
    self::assertSame(200, $response->getStatusCode());

    return (string)$response->getBody();
  }

  /**
   * @return list<string>
   */
  private function texts(string $html, string $expression): array
  {
    $texts = [];
    foreach ($this->xpath($html)->query($expression) ?: [] as $node) {
      assert($node instanceof \DOMNode);
      $texts[] = trim((string)$node->textContent);
    }

    return $texts;
  }

  private function xpath(string $html): \DOMXPath
  {
    $document = new \DOMDocument();
    $document->loadHTML($html, LIBXML_NOERROR);

    return new \DOMXPath($document);
  }

  private function countByTitle(string $title): int
  {
    return $this->getConnectionPool()
      ->getConnectionForTable(self::TABLE)
      ->count('*', self::TABLE, ['title' => $title]);
  }
}
