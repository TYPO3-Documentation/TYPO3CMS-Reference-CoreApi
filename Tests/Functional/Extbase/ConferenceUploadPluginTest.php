<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Http\Stream;
use TYPO3\CMS\Core\Http\UploadedFile;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Uploads and deletes files with the plugin of the file upload page. Each
 * test submits the form that the plugin renders, as a browser does.
 */
final class ConferenceUploadPluginTest extends FunctionalTestCase
{
  private const FORM_NAMESPACE = 'tx_myextensionupload_conferenceupload';
  private const LOGOS = '/user_upload/conference_logos/';
  private const IMPRESSIONS = '/user_upload/conference_impressions/';

  protected array $coreExtensionsToLoad = [
    'fluid_styled_content',
  ];

  protected array $testExtensionsToLoad = [
    'myvendor/my-extension-upload',
  ];

  protected function setUp(): void
  {
    parent::setUp();
    GeneralUtility::rmdir($this->fileadmin() . '/user_upload', true);
    $this->importCSVDataSet(__DIR__ . '/Fixtures/ConferenceUpload.csv');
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
  public function uploadedFilesAreStoredWithARandomSuffixAndReferenced(): void
  {
    $this->createConference();

    self::assertCount(1, $this->storedFiles(self::LOGOS));
    self::assertMatchesRegularExpression(
      '/^logo-[0-9a-f]{16}\.png$/',
      $this->storedFiles(self::LOGOS)[0],
    );
    self::assertCount(2, $this->storedFiles(self::IMPRESSIONS));
    self::assertSame(1, $this->countReferences('logo'));
    self::assertSame(2, $this->countReferences('impressions'));
  }

  #[Test]
  public function detailViewShowsTheUploadedImages(): void
  {
    $this->createConference();

    $html = $this->openLink('Read more');

    self::assertStringContainsString('<h1>TYPO3 Camp</h1>', $html);
    self::assertSame(3, substr_count($html, '<img '));
  }

  #[Test]
  public function fileOfAnotherTypeIsRejected(): void
  {
    $response = $this->submit(
      $this->openLink('Add a conference'),
      ['title' => 'TYPO3 Camp'],
      ['logo' => $this->upload('logo.txt', str_repeat('Text ', 4000))],
    );

    $this->assertRejectedWithoutTraces([
      "The mime type 'text/plain' is not allowed.",
      "The file extension 'txt' is not allowed.",
    ], $response);
  }

  #[Test]
  public function phpScriptWithTheNameOfAnImageIsRejected(): void
  {
    $response = $this->submit(
      $this->openLink('Add a conference'),
      ['title' => 'TYPO3 Camp'],
      ['logo' => $this->upload(
        'logo.png',
        '<?php ' . str_repeat('echo 1; ', 4000),
      )],
    );

    $this->assertRejectedWithoutTraces([
      "The mime type 'text/x-php' is not allowed.",
      'The resolved media type "text/x-php" is not allowed for file extension "png".',
    ], $response);
  }

  #[Test]
  public function fileBelowTheMinimumSizeIsRejected(): void
  {
    $response = $this->submit(
      $this->openLink('Add a conference'),
      ['title' => 'TYPO3 Camp'],
      ['logo' => $this->upload('logo.png', $this->image(4))],
    );

    $this->assertRejectedWithoutTraces([
      'The file must be larger than 10.00 Kilobyte in size.',
    ], $response);
  }

  #[Test]
  public function fileIsNotStoredWhenAnotherPropertyIsInvalid(): void
  {
    $response = $this->submit(
      $this->openLink('Add a conference'),
      ['title' => ''],
      ['logo' => $this->upload('logo.png')],
    );

    $this->assertRejectedWithoutTraces([
      'The given subject was empty.',
    ], $response);
  }

  #[Test]
  public function deleteCheckboxRemovesTheLogoAndItsFile(): void
  {
    $this->createConference();

    $this->submit($this->openLink('Edit'), [], [], ['deleteLogo']);

    self::assertSame([], $this->storedFiles(self::LOGOS));
    self::assertSame(0, $this->countReferences('logo'));
    self::assertCount(2, $this->storedFiles(self::IMPRESSIONS));
    self::assertSame(2, substr_count($this->openLink('Edit'), 'type="checkbox"'));
  }

  #[Test]
  public function deleteCheckboxRemovesOneOfSeveralImpressions(): void
  {
    $this->createConference();
    $before = $this->storedFiles(self::IMPRESSIONS);

    $this->submit($this->openLink('Edit'), [], [], ['deleteImpression0']);

    $after = $this->storedFiles(self::IMPRESSIONS);
    self::assertCount(1, $after);
    self::assertContains($after[0], $before);
    self::assertSame(1, $this->countReferences('impressions'));
    self::assertCount(1, $this->storedFiles(self::LOGOS));
    self::assertSame(2, substr_count($this->openLink('Read more'), '<img '));
  }

  private function createConference(): void
  {
    $response = $this->submit(
      $this->openLink('Add a conference'),
      ['title' => 'TYPO3 Camp'],
      [
        'logo' => $this->upload('logo.png'),
        'impressions' => [
          $this->upload('hall.png'),
          $this->upload('stage.png'),
        ],
      ],
    );
    self::assertSame(303, $response->getStatusCode());

    // Follow the redirect to the list, as a browser does
    $list = $this->request(
      new InternalRequest($response->getHeaderLine('Location')),
    );
    self::assertStringContainsString('<h2>TYPO3 Camp</h2>', $list);
  }

  /**
   * @param list<string> $errors
   */
  private function assertRejectedWithoutTraces(
    array $errors,
    ResponseInterface $response,
  ): void {
    self::assertSame(200, $response->getStatusCode());
    self::assertSame($errors, $this->errors((string)$response->getBody()));
    self::assertSame([], $this->storedFiles(self::LOGOS));
    self::assertSame(0, $this->countReferences('logo'));
    self::assertSame(0, $this->getConnectionPool()
      ->getConnectionForTable('tx_myextensionupload_domain_model_conference')
      ->count('*', 'tx_myextensionupload_domain_model_conference', []));
  }

  /**
   * @return list<string>
   */
  private function errors(string $html): array
  {
    $errors = [];
    foreach ($this->xpath($html)->query('//p[@class="error"]') ?: [] as $node) {
      $errors[] = (string)$node->nodeValue;
    }

    return $errors;
  }

  /**
   * Opens the list and follows the first link with the given text.
   */
  private function openLink(string $text): string
  {
    $list = $this->xpath($this->request(new InternalRequest('https://www.example.org/')));
    $href = $list->evaluate('string(//a[normalize-space()="' . $text . '"]/@href)');
    self::assertNotSame('', $href, 'The list has no link "' . $text . '"');

    return $this->request(new InternalRequest('https://www.example.org' . $href));
  }

  /**
   * Submits the form of the page with its hidden fields.
   *
   * @param array<string, string> $values
   * @param array<string, UploadedFile|list<UploadedFile>> $files
   * @param list<string> $checkboxes ids of the checkboxes to select
   */
  private function submit(
    string $html,
    array $values,
    array $files,
    array $checkboxes = [],
  ): ResponseInterface {
    $form = $this->xpath($html);
    self::assertSame(
      'multipart/form-data',
      $form->evaluate('string(//form/@enctype)'),
    );
    $pairs = [];
    $inputs = $form->query('//form//input[@name]') ?: [];
    foreach ($inputs as $input) {
      assert($input instanceof \DOMElement);
      $isSelected = match ($input->getAttribute('type')) {
        'file' => false,
        'checkbox' => in_array($input->getAttribute('id'), $checkboxes, true),
        default => true,
      };
      if ($isSelected) {
        $pairs[] = urlencode($input->getAttribute('name'))
          . '=' . urlencode($input->getAttribute('value'));
      }
    }
    parse_str(implode('&', $pairs), $body);
    $body = array_replace_recursive(
      $body,
      [self::FORM_NAMESPACE => ['conference' => $values]],
    );

    $action = $form->evaluate('string(//form/@action)');
    $request = (new InternalRequest('https://www.example.org' . $action))
      ->withMethod('POST')
      ->withParsedBody($body)
      ->withBody($this->bodyStream($body))
      ->withUploadedFiles([self::FORM_NAMESPACE => ['conference' => $files]]);

    return $this->executeFrontendSubRequest($request);
  }

  /**
   * The testing framework builds the body from the parsed body unless the
   * request has one, and fails on uploaded files.
   *
   * @param array<int|string, mixed> $body
   */
  private function bodyStream(array $body): Stream
  {
    $stream = new Stream('php://temp', 'rw');
    $stream->write(http_build_query($body));
    $stream->rewind();

    return $stream;
  }

  private function request(InternalRequest $request): string
  {
    $response = $this->executeFrontendSubRequest($request);
    self::assertSame(200, $response->getStatusCode());

    return (string)$response->getBody();
  }

  private function xpath(string $html): \DOMXPath
  {
    $document = new \DOMDocument();
    $document->loadHTML($html, LIBXML_NOERROR);

    return new \DOMXPath($document);
  }

  private function upload(string $name, ?string $content = null): UploadedFile
  {
    $path = GeneralUtility::tempnam('upload');
    file_put_contents($path, $content ?? $this->image(100));

    return new UploadedFile($path, (int)filesize($path), UPLOAD_ERR_OK, $name);
  }

  /**
   * Creates a PNG image of random pixels, which cannot be compressed: 100
   * pixels in width and height are more than the minimum size of 10K.
   *
   * @param positive-int $size
   */
  private function image(int $size): string
  {
    $image = imagecreatetruecolor($size, $size);
    for ($x = 0; $x < $size; $x++) {
      for ($y = 0; $y < $size; $y++) {
        imagesetpixel($image, $x, $y, random_int(0, 0xFFFFFF));
      }
    }
    ob_start();
    imagepng($image);

    return (string)ob_get_clean();
  }

  /**
   * @return list<string>
   */
  private function storedFiles(string $folder): array
  {
    $files = glob($this->fileadmin() . $folder . '*.*') ?: [];

    return array_map(basename(...), $files);
  }

  private function countReferences(string $field): int
  {
    return $this->getConnectionPool()
      ->getConnectionForTable('sys_file_reference')
      ->count('*', 'sys_file_reference', ['fieldname' => $field, 'deleted' => 0]);
  }

  private function fileadmin(): string
  {
    return Environment::getPublicPath() . '/fileadmin';
  }
}
