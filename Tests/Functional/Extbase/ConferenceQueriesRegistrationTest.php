<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Configuration\ConfigurationManager;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Http\Stream;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Registers a participant, with a mail server that answers and without one.
 */
final class ConferenceQueriesRegistrationTest extends FunctionalTestCase
{
  private const TABLE = 'tx_myextensionqueries_domain_model_participant';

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
    $this->getConnectionPool()->getConnectionForTable('tt_content')->update(
      'tt_content',
      ['CType' => 'myextensionqueries_registration'],
      ['uid' => 1],
    );
    $this->get(SiteWriter::class)->createNewBasicSite(
      'main',
      1,
      'https://www.example.org/',
    );
    $this->setUpFrontendRootPage(1, [
      'EXT:fluid_styled_content/Configuration/TypoScript/setup.typoscript',
    ]);
    // Show an error message in place of a failed plugin, as in production
    $this->addTypoScriptToTemplateRecord(
      1,
      "config.contentObjectExceptionHandler = 1\n"
      . "page = PAGE\npage.10 < styles.content.get",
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
  public function registrationIsSavedAndMailIsSent(): void
  {
    $mailbox = $this->instancePath . '/typo3temp/registration.mbox';

    $response = $this->register('kim@example.org', [
      'MAIL/transport' => 'mbox',
      'MAIL/transport_mbox_file' => $mailbox,
    ]);

    self::assertSame(303, $response->getStatusCode());
    self::assertSame(1, $this->countByEmail('kim@example.org'));
    self::assertStringContainsString(
      'To: kim@example.org',
      (string)file_get_contents($mailbox),
    );
  }

  #[Test]
  public function registrationIsSavedWhenTheMailCannotBeSent(): void
  {
    // Nothing listens on this port
    $response = $this->register('kim@example.org', [
      'MAIL/transport' => 'smtp',
      'MAIL/transport_smtp_server' => '127.0.0.1:1',
    ]);

    self::assertStringContainsString(
      'Oops, an error occurred!',
      (string)$response->getBody(),
    );
    self::assertSame(1, $this->countByEmail('kim@example.org'));
  }

  /**
   * @param array<string, string> $mailSettings
   */
  private function register(
    string $email,
    array $mailSettings,
  ): ResponseInterface {
    // A frontend request in a test reads its configuration from settings.php
    $this->get(ConfigurationManager::class)
      ->setLocalConfigurationValuesByPathValuePairs($mailSettings);
    $form = $this->executeFrontendSubRequest(
      new InternalRequest('https://www.example.org/'),
    );
    $document = new \DOMDocument();
    $document->loadHTML((string)$form->getBody(), LIBXML_NOERROR);
    $page = new \DOMXPath($document);
    $pairs = [];
    foreach ($page->query('//form//input[@name]') ?: [] as $input) {
      assert($input instanceof \DOMElement);
      $value = $input->getAttribute('id') === 'email'
        ? $email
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

    return $this->executeFrontendSubRequest(
      (new InternalRequest('https://www.example.org' . $action))
        ->withMethod('POST')
        ->withHeader('Content-Type', 'application/x-www-form-urlencoded')
        ->withBody($stream)
        ->withParsedBody($body),
    );
  }

  private function countByEmail(string $email): int
  {
    return $this->getConnectionPool()
      ->getConnectionForTable(self::TABLE)
      ->count('*', self::TABLE, ['email' => $email]);
  }
}
