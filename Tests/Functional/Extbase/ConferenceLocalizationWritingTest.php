<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use MyVendor\MyExtensionLocalization\Domain\Model\Conference;
use MyVendor\MyExtensionLocalization\Domain\Model\Location;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Http\Stream;
use TYPO3\CMS\Extbase\Persistence\Generic\PersistenceManager;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;

/**
 * Checks in which language Extbase stores new and changed records.
 */
final class ConferenceLocalizationWritingTest extends ConferenceLocalizationTestCase
{
  private const LOCATION_TABLE
    = 'tx_myextensionlocalization_domain_model_location';

  /**
   * @return \Generator<string, array{string, int, bool}>
   */
  public static function languages(): \Generator
  {
    yield 'English' => ['/', 0, true];
    yield 'Polish' => ['/pl/', self::POLISH, true];
    // A language with fallback only shows records with a default language record
    yield 'German' => ['/de/', self::GERMAN, false];
  }

  #[DataProvider('languages')]
  #[Test]
  public function proposalIsStoredInTheLanguageOfTheVisitor(
    string $path,
    int $language,
    bool $listed,
  ): void {
    $response = $this->propose($path);

    self::assertSame(303, $response->getStatusCode());
    self::assertSame(
      ['sys_language_uid' => $language, 'l10n_parent' => 0],
      $this->row(self::TABLE, ['title' => 'New']),
    );
    $list = $this->request($response->getHeaderLine('Location'));
    self::assertSame(
      $listed,
      str_contains((string)$list->getBody(), '<li>New</li>'),
    );
  }

  #[Test]
  public function newRecordsAndTheirRelationsAreInTheDefaultLanguage(): void
  {
    $this->add($this->conference());

    $default = ['sys_language_uid' => 0, 'l10n_parent' => 0];
    self::assertSame($default, $this->row(self::TABLE, ['title' => 'New']));
    self::assertSame($default, $this->row(self::LOCATION_TABLE, ['name' => 'New']));
  }

  #[Test]
  public function languageOfAnObjectIsNotPassedOnToItsRelations(): void
  {
    $conference = $this->conference();
    $conference->setLanguageUid(self::POLISH);
    $this->add($conference);

    self::assertSame(
      ['sys_language_uid' => self::POLISH, 'l10n_parent' => 0],
      $this->row(self::TABLE, ['title' => 'New']),
    );
    self::assertSame(
      ['sys_language_uid' => 0, 'l10n_parent' => 0],
      $this->row(self::LOCATION_TABLE, ['name' => 'New']),
    );
  }

  #[Test]
  public function onlyALanguageWithFallbackShowsTheUntranslatedRecord(): void
  {
    $this->add($this->conference());
    $this->get(PersistenceManager::class)->clearState();

    $shown = [];
    foreach ([0, self::POLISH, self::GERMAN] as $language) {
      $shown[$language] = in_array(
        'New: New',
        $this->titles(
          $this->repository()->findAllForLanguageAspect($this->aspect($language)),
        ),
        true,
      );
    }

    self::assertSame(
      [0 => true, self::POLISH => false, self::GERMAN => true],
      $shown,
    );
  }

  #[Test]
  public function changesOfATranslationAreWrittenToTheTranslation(): void
  {
    $repository = $this->repository();
    foreach ($repository->findAllForLanguageAspect($this->aspect(self::POLISH)) as $conference) {
      if ($conference->getTitle() === 'Dni Deweloperow') {
        $conference->setTitle('Changed');
        $repository->update($conference);
      }
    }
    $this->get(PersistenceManager::class)->persistAll();

    $titles = $this->getConnectionPool()->getConnectionForTable(self::TABLE)
      ->select(['title'], self::TABLE, [], [], ['uid' => 'ASC'], 2)
      ->fetchFirstColumn();
    self::assertSame(['Developer Days', 'Changed'], $titles);
  }

  private function conference(): Conference
  {
    $location = new Location();
    $location->setName('New');
    $location->setPid(2);
    $conference = new Conference();
    $conference->setTitle('New');
    $conference->setPid(2);
    $conference->setLocation($location);

    return $conference;
  }

  private function add(Conference $conference): void
  {
    $this->repository()->add($conference);
    $this->get(PersistenceManager::class)->persistAll();
  }

  private function propose(string $path): ResponseInterface
  {
    $list = $this->xpath($this->request($path));
    $form = $this->xpath($this->request($list->evaluate('string(//a/@href)')));
    $pairs = [];
    foreach ($form->query('//form//input[@name]') ?: [] as $input) {
      assert($input instanceof \DOMElement);
      $value = $input->getAttribute('id') === 'title'
        ? 'New'
        : $input->getAttribute('value');
      $pairs[] = urlencode($input->getAttribute('name')) . '='
        . urlencode($value);
    }
    parse_str(implode('&', $pairs), $body);
    // The body has to be set, or the testing framework builds it from the
    // parsed body, which only works for values that are not nested
    $stream = new Stream('php://temp', 'rw');
    $stream->write(http_build_query($body));

    return $this->executeFrontendSubRequest(
      (new InternalRequest(
        'https://www.example.org' . $form->evaluate('string(//form/@action)'),
      ))
        ->withMethod('POST')
        ->withHeader('Content-Type', 'application/x-www-form-urlencoded')
        ->withBody($stream)
        ->withParsedBody($body),
    );
  }

  private function request(string $url): ResponseInterface
  {
    file_put_contents(
      $this->instancePath . '/typo3conf/sites/main/setup.typoscript',
      "page = PAGE\npage.10 < styles.content.get",
    );
    $response = $this->executeFrontendSubRequest(new InternalRequest(
      str_starts_with($url, '/') ? 'https://www.example.org' . $url : $url,
    ));
    self::assertSame(200, $response->getStatusCode(), $url);

    return $response;
  }

  private function xpath(ResponseInterface $response): \DOMXPath
  {
    $document = new \DOMDocument();
    $document->loadHTML((string)$response->getBody(), LIBXML_NOERROR);

    return new \DOMXPath($document);
  }

  /**
   * @param array<string, string> $where
   * @return array<string, int>
   */
  private function row(string $table, array $where): array
  {
    $row = $this->getConnectionPool()->getConnectionForTable($table)
      ->select(['sys_language_uid', 'l10n_parent'], $table, $where)
      ->fetchAssociative();
    self::assertIsArray($row);

    return array_map(intval(...), $row);
  }
}
