<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use MyVendor\MyExtensionDto\Domain\Model\Dto\MeasurementsDto;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\Dto\MappingTarget;
use TYPO3\CMS\Core\Cache\Backend\Typo3DatabaseBackend;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Http\Stream;
use TYPO3\CMS\Extbase\Property\Exception as PropertyException;
use TYPO3\CMS\Extbase\Property\PropertyMapper;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Submits the form of the BMI calculator and checks how the DTO gets its
 * values, is validated, is converted to a model, and is kept in the session.
 */
final class BmiCalculatorPluginTest extends FunctionalTestCase
{
  private const TABLE = 'tx_myextensiondto_domain_model_measurements';
  private const HEIGHT = 'The given subject was not in the valid range'
    . ' (0.5 - 2.5).';
  private const WEIGHT = 'The given subject was not in the valid range'
    . ' (1 - 500).';

  protected array $coreExtensionsToLoad = [
    'fluid_styled_content',
  ];

  protected array $testExtensionsToLoad = [
    'myvendor/my-extension-dto',
  ];

  /**
   * The testing framework switches the page cache off. With the cache, the
   * session test fails if an action that reads the session is cacheable.
   */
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
    $this->importCSVDataSet(__DIR__ . '/Fixtures/BmiCalculator.csv');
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
  public function dtoPassesDefaultValuesToTheForm(): void
  {
    $response = $this->openForm();

    self::assertSame(['1.73', '73'], $this->formValues($response));
    self::assertSame([], $this->storedMeasurements());
  }

  #[Test]
  public function dtoReceivesTheFormInput(): void
  {
    $response = $this->submit(['height' => '1.8', 'weight' => '81']);

    self::assertSame(200, $response->getStatusCode());
    self::assertSame(
      'A person with 1.8 m and 81 kg has a body mass index (BMI) of 25.0.',
      $this->xpath($response)->evaluate('normalize-space(//p[@id="result"])'),
    );
  }

  #[Test]
  public function measurementsAreStoredInCentimeters(): void
  {
    // The float 1.15 * 100 is slightly below 115
    $this->submit(['height' => '1.15', 'weight' => '20']);

    self::assertSame(
      [['pid' => 2, 'height' => 115, 'weight' => 20]],
      $this->storedMeasurements(),
    );
  }

  /**
   * @return \Generator<string, array{array<string, string>, array<string, list<string>>}>
   */
  public static function invalidMeasurements(): \Generator
  {
    yield 'height in centimeters' => [
      ['height' => '180'],
      ['height' => [self::HEIGHT]],
    ];
    yield 'empty fields' => [
      ['height' => '', 'weight' => ''],
      ['height' => [self::HEIGHT], 'weight' => [self::WEIGHT]],
    ];
    yield 'text that is not a number' => [
      ['height' => 'tall'],
      [
        'height' => [
          // The property "message" of an error keeps its placeholders
          '"%s" cannot be converted to a float value.',
          self::HEIGHT,
        ],
      ],
    ];
  }

  /**
   * @param array<string, string> $values
   * @param array<string, list<string>> $errors
   */
  #[DataProvider('invalidMeasurements')]
  #[Test]
  public function invalidDtoLeadsBackToTheFormAndNothingIsStored(
    array $values,
    array $errors,
  ): void {
    $response = $this->submit($values);

    self::assertSame($errors, $this->errorsByField($response));
    self::assertSame(
      array_values(
        array_replace(['height' => '1.8', 'weight' => '81'], $values),
      ),
      $this->formValues($response),
    );
    self::assertStringContainsString(
      'Check your measurements.',
      (string)$response->getBody(),
    );
    self::assertSame([], $this->storedMeasurements());
  }

  #[Test]
  public function sessionKeepsTheMeasurementsOfOneVisitor(): void
  {
    $response = $this->submit(['height' => '1.6', 'weight' => '55']);
    $cookie = $response->getHeaderLine('Set-Cookie');
    self::assertMatchesRegularExpression('/^fe_typo_user=[^;]+/', $cookie);
    // Without an expiry date the browser drops the cookie when it closes
    self::assertDoesNotMatchRegularExpression('/expires|max-age/i', $cookie);
    $value = substr(explode(';', $cookie)[0], strlen('fe_typo_user='));

    self::assertSame(
      ['1.6', '55'],
      $this->formValues($this->openForm(['fe_typo_user' => $value])),
    );
    self::assertSame(['1.73', '73'], $this->formValues($this->openForm()));
  }

  #[Test]
  public function serializedDtoCanBeRestored(): void
  {
    $dto = new MeasurementsDto(1.73, 73);

    self::assertEquals($dto, MeasurementsDto::deserialize($dto->serialize()));
  }

  #[Test]
  public function fieldThatTheFormDoesNotContainIsRejected(): void
  {
    $this->expectExceptionCode(1297759968);
    $this->expectExceptionMessage('It is not allowed to map property "admin"');

    $this->submit([], ['admin' => '1']);
  }

  #[Test]
  public function constructorAndSetterReceiveTheValues(): void
  {
    $target = $this->get(PropertyMapper::class)->convert(
      ['height' => '1.8', 'weight' => '81'],
      MappingTarget::class,
    );

    self::assertInstanceOf(MappingTarget::class, $target);
    self::assertSame(
      [1.8, 81, 'Default'],
      [$target->height, $target->getWeight(), $target->name],
    );
  }

  /**
   * @return \Generator<string, array{array<string, string>, int}>
   */
  public static function valuesThatCannotBeMapped(): \Generator
  {
    yield 'public property without parameter or setter' => [
      ['height' => '1.8', 'note' => 'Hello'],
      1303379126,
    ];
    yield 'required parameter is missing' => [
      ['weight' => '81'],
      1268734872,
    ];
    yield 'value of a required parameter cannot be converted' => [
      ['height' => 'tall', 'weight' => '81'],
      1268734872,
    ];
  }

  /**
   * @param array<string, string> $values
   */
  #[DataProvider('valuesThatCannotBeMapped')]
  #[Test]
  public function mappingFails(array $values, int $code): void
  {
    try {
      $this->get(PropertyMapper::class)->convert($values, MappingTarget::class);
      self::fail('The values were mapped.');
    } catch (PropertyException $exception) {
      self::assertSame($code, $exception->getPrevious()?->getCode());
    }
  }

  /**
   * @param array<string, string> $cookies
   */
  private function openForm(array $cookies = []): ResponseInterface
  {
    $response = $this->executeFrontendSubRequest(
      (new InternalRequest('https://www.example.org/'))
        ->withCookieParams($cookies),
    );
    self::assertSame(200, $response->getStatusCode());

    return $response;
  }

  /**
   * Submits the rendered form with its hidden fields.
   *
   * @param array<string, string> $values replace those of a valid DTO
   * @param array<string, string> $forged are added to the DTO in the request
   */
  private function submit(array $values, array $forged = []): ResponseInterface
  {
    $values = array_replace(['height' => '1.8', 'weight' => '81'], $values);
    $page = $this->xpath($this->openForm());
    $pairs = [];
    foreach ($page->query('//form//input[@name]') ?: [] as $input) {
      assert($input instanceof \DOMElement);
      $pairs[] = urlencode($input->getAttribute('name')) . '=' . urlencode(
        $values[$input->getAttribute('id')] ?? $input->getAttribute('value'),
      );
    }
    self::assertNotSame([], $pairs, 'Form not found');
    foreach ($forged as $name => $value) {
      $pairs[] = urlencode(
        'tx_myextensiondto_bmicalculator[measurements][' . $name . ']',
      ) . '=' . urlencode($value);
    }
    parse_str(implode('&', $pairs), $body);
    // The body has to be set, or the testing framework builds it from the
    // parsed body, which only works for values that are not nested
    $stream = new Stream('php://temp', 'rw');
    $stream->write(http_build_query($body));
    $action = $page->evaluate('string(//form/@action)');

    return $this->executeFrontendSubRequest(
      (new InternalRequest('https://www.example.org' . $action))
        ->withMethod('POST')
        ->withHeader('Content-Type', 'application/x-www-form-urlencoded')
        ->withBody($stream)
        ->withParsedBody($body),
    );
  }

  /**
   * @return array{string, string}
   */
  private function formValues(ResponseInterface $response): array
  {
    $page = $this->xpath($response);

    return [
      $page->evaluate('string(//input[@id="height"]/@value)'),
      $page->evaluate('string(//input[@id="weight"]/@value)'),
    ];
  }

  /**
   * @return array<string, list<string>>
   */
  private function errorsByField(ResponseInterface $response): array
  {
    $errors = [];
    $page = $this->xpath($response);
    foreach ($page->query('//p[@class="error"]') ?: [] as $error) {
      assert($error instanceof \DOMElement);
      $errors[$page->evaluate('string(../input/@id)', $error)][]
        = trim($error->textContent);
    }

    return $errors;
  }

  private function xpath(ResponseInterface $response): \DOMXPath
  {
    $document = new \DOMDocument();
    $document->loadHTML((string)$response->getBody(), LIBXML_NOERROR);

    return new \DOMXPath($document);
  }

  /**
   * @return list<array<string, mixed>>
   */
  private function storedMeasurements(): array
  {
    return $this->getConnectionPool()
      ->getConnectionForTable(self::TABLE)
      ->select(['pid', 'height', 'weight'], self::TABLE)
      ->fetchAllAssociative();
  }
}
