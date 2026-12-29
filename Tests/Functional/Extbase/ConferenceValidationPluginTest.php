<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Http\Stream;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Submits the forms of the custom validator page with valid and invalid
 * values and checks which messages appear next to which field.
 */
final class ConferenceValidationPluginTest extends FunctionalTestCase
{
  private const TABLE = 'tx_myextensionvalidation_domain_model_conference';
  private const EMPTY = 'The given subject was empty.';
  private const NULL = 'The given subject was NULL.';
  private const END_BEFORE_START = 'The conference must end after it starts.';
  private const SPEAKER = 'A conference that starts in less than four weeks'
    . ' needs a speaker.';

  protected array $coreExtensionsToLoad = [
    'fluid_styled_content',
  ];

  protected array $testExtensionsToLoad = [
    'myvendor/my-extension-validation',
  ];

  protected function setUp(): void
  {
    parent::setUp();
    $this->importCSVDataSet(__DIR__ . '/Fixtures/ConferenceValidation.csv');
    $this->get(SiteWriter::class)->createNewBasicSite(
      'main',
      1,
      'https://www.example.org/',
    );
    $this->setUpFrontendRootPage(1, [
      'EXT:fluid_styled_content/Configuration/TypoScript/setup.typoscript',
      'EXT:my_extension_validation/Configuration/Sets/Main/setup.typoscript',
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

  /**
   * @return \Generator<string, array{array<string, string>, array<string, string>}>
   */
  public static function invalidConferences(): \Generator
  {
    yield 'end before start' => [
      ['endDate' => self::day(50)],
      ['endDate' => self::END_BEFORE_START],
    ];
    yield 'end on the day of the start' => [
      ['endDate' => self::day(60)],
      ['endDate' => self::END_BEFORE_START],
    ];
    yield 'starts soon without a speaker' => [
      ['startDate' => self::day(14), 'speaker' => ''],
      ['speaker' => self::SPEAKER],
    ];
    yield 'errors of the model and of both validators' => [
      [
        'title' => '',
        'startDate' => self::day(14),
        'endDate' => self::day(13),
        'speaker' => '',
      ],
      [
        'title' => self::EMPTY,
        'endDate' => self::END_BEFORE_START,
        'speaker' => self::SPEAKER,
      ],
    ];
    yield 'validators of the argument get an object without dates' => [
      ['startDate' => '', 'endDate' => ''],
      ['startDate' => self::NULL, 'endDate' => self::NULL],
    ];
  }

  /**
   * @param array<string, string> $values
   * @param array<string, string> $errors
   */
  #[DataProvider('invalidConferences')]
  #[Test]
  public function errorsAppearNextToTheFieldAndNothingIsStored(
    array $values,
    array $errors,
  ): void {
    $html = $this->submitNewConference($values);

    self::assertSame($errors, $this->errorsByField($html));
    self::assertSame(3, $this->countConferences());
  }

  #[Test]
  public function submittedValuesStayInTheForm(): void
  {
    $html = $this->submitNewConference(['endDate' => self::day(50)]);

    $form = $this->xpath($html);
    self::assertSame(
      ['TYPO3 Camp', self::day(60), self::day(50)],
      [
        $form->evaluate('string(//input[@id="title"]/@value)'),
        $form->evaluate('string(//input[@id="startDate"]/@value)'),
        $form->evaluate('string(//input[@id="endDate"]/@value)'),
      ],
    );
  }

  #[Test]
  public function validConferenceIsStored(): void
  {
    $this->submitNewConference([]);

    self::assertSame(4, $this->countConferences());
  }

  #[Test]
  public function speakerIsOptionalMoreThanFourWeeksAhead(): void
  {
    $this->submitNewConference(['speaker' => '']);

    self::assertSame(4, $this->countConferences());
  }

  /**
   * @return \Generator<string, array{string, int, string}>
   */
  public static function registrations(): \Generator
  {
    $error = 'At least %d seat(s) must be available for registration.';
    yield 'no seat left' => ['Register', 1, sprintf($error, 1)];
    yield 'few seats' => [
      'Register',
      2,
      'You are registered for Few seats.',
    ];
    yield 'group and few seats' => [
      'Register a group',
      2,
      sprintf($error, 10),
    ];
    yield 'group and many seats' => [
      'Register a group',
      3,
      'Your group is registered for Many seats.',
    ];
  }

  #[DataProvider('registrations')]
  #[Test]
  public function minimumOfSeatsComesFromAttributeOrSettings(
    string $button,
    int $conference,
    string $message,
  ): void {
    $html = $this->submit(
      $this->request(new InternalRequest('https://www.example.org/')),
      '//form[.//input[@value="' . $button . '"]]'
        . '[.//input[@type="hidden" and @value="' . $conference . '"]]',
      [],
    );

    self::assertSame(
      $message,
      $this->xpath($html)->evaluate('normalize-space(//p)'),
    );
  }

  /**
   * @param array<string, string> $values replace those of a valid conference
   */
  private function submitNewConference(array $values): string
  {
    $list = $this->xpath(
      $this->request(new InternalRequest('https://www.example.org/')),
    );
    $link = $list->evaluate('string(//a[.="Add a conference"]/@href)');

    return $this->submit(
      $this->request(new InternalRequest('https://www.example.org' . $link)),
      '//form',
      array_replace([
        'title' => 'TYPO3 Camp',
        'startDate' => self::day(60),
        'endDate' => self::day(61),
        'speaker' => 'Kim',
        'availableSeats' => '20',
      ], $values),
    );
  }

  /**
   * Submits a form with its hidden fields and follows a redirect.
   *
   * @param array<string, string> $values
   */
  private function submit(string $html, string $form, array $values): string
  {
    $page = $this->xpath($html);
    $pairs = [];
    foreach ($page->query($form . '//input[@name]') ?: [] as $input) {
      assert($input instanceof \DOMElement);
      $pairs[] = urlencode($input->getAttribute('name')) . '=' . urlencode(
        $values[$input->getAttribute('id')] ?? $input->getAttribute('value'),
      );
    }
    self::assertNotSame([], $pairs, 'Form not found: ' . $form);
    parse_str(implode('&', $pairs), $body);
    $action = $page->evaluate('string(' . $form . '/@action)');
    // The body has to be set, or the testing framework builds it from the
    // parsed body, which only works for values that are not nested
    $stream = new Stream('php://temp', 'rw');
    $stream->write(http_build_query($body));
    $request = (new InternalRequest('https://www.example.org' . $action))
      ->withMethod('POST')
      ->withHeader('Content-Type', 'application/x-www-form-urlencoded')
      ->withBody($stream)
      ->withParsedBody($body);
    $response = $this->executeFrontendSubRequest($request);
    if ($response->getStatusCode() === 303) {
      $target = $response->getHeaderLine('Location');

      return $this->request(new InternalRequest($target));
    }

    return (string)$response->getBody();
  }

  private function request(InternalRequest $request): string
  {
    $response = $this->executeFrontendSubRequest($request);
    self::assertSame(200, $response->getStatusCode());

    return (string)$response->getBody();
  }

  /**
   * @return array<string, string>
   */
  private function errorsByField(string $html): array
  {
    $errors = [];
    $page = $this->xpath($html);
    foreach ($page->query('//div[p[@class="error"]]') ?: [] as $field) {
      assert($field instanceof \DOMElement);
      $errors[$page->evaluate('string(input/@id)', $field)]
        = $page->evaluate('normalize-space(p)', $field);
    }

    return $errors;
  }

  private function xpath(string $html): \DOMXPath
  {
    $document = new \DOMDocument();
    $document->loadHTML($html, LIBXML_NOERROR);

    return new \DOMXPath($document);
  }

  private function countConferences(): int
  {
    return $this->getConnectionPool()
      ->getConnectionForTable(self::TABLE)
      ->count('*', self::TABLE, []);
  }

  private static function day(int $daysFromNow): string
  {
    return date('Y-m-d', time() + $daysFromNow * 86400);
  }
}
