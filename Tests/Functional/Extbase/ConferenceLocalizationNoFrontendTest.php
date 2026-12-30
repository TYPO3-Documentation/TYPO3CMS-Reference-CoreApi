<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use MyVendor\MyExtensionLocalization\Command\ConferenceReminderCommand;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\Console\Tester\CommandTester;
use TYPO3\CMS\Backend\Http\Application;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Core\Context\LanguageAspect;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;

/**
 * Checks which language Extbase reads in a command and in a backend module.
 */
final class ConferenceLocalizationNoFrontendTest extends ConferenceLocalizationTestCase
{
  private const ENGLISH_LIST = [
    'All languages: Warsaw',
    'Developer Days: Warsaw',
    'Not translated: Warsaw',
  ];
  private const POLISH_LIST = [
    'All languages: Warszawa',
    'Dni Deweloperow: Warszawa',
    'Only Polish: Warszawa',
  ];

  protected array $configurationToUseInTestInstance = [
    'MAIL' => ['transport' => 'mbox', 'transport_mbox_file' => 'mbox'],
  ];

  #[Test]
  public function withoutALanguageOnlyTheDefaultLanguageIsRead(): void
  {
    $repository = $this->repository();
    $aspect = $repository->createQuery()->getQuerySettings()
      ->getLanguageAspect();

    self::assertSame(0, $aspect->getId());
    self::assertSame(
      LanguageAspect::OVERLAYS_ON_WITH_FLOATING,
      $aspect->getOverlayType(),
    );
    self::assertSame(self::ENGLISH_LIST, $this->titles($repository->findAll()));
  }

  #[Test]
  public function relationsFollowTheLanguageOfTheQuery(): void
  {
    self::assertSame(self::POLISH_LIST, $this->titles(
      $this->repository()->findAllForLanguageAspect($this->aspect(self::POLISH)),
    ));
  }

  #[Test]
  public function commandMailsEachUserInTheirLanguage(): void
  {
    $mbox = $this->instancePath . '/typo3temp/var/transient/mbox';
    $GLOBALS['TYPO3_CONF_VARS']['MAIL']['transport_mbox_file'] = $mbox;

    $command = new CommandTester($this->get(ConferenceReminderCommand::class));
    self::assertSame(0, $command->execute(['site' => 'main']));

    $mails = [];
    // The next mail follows the text without a line break
    $content = str_replace('From: ', "\nFrom: ", (string)file_get_contents($mbox));
    foreach (explode('To: ', $content) as $mail) {
      if (preg_match('/^(\w+)@example.org/', $mail, $user) === 1) {
        preg_match_all('/^(?:All|Dev|Dni|Not|Only).*$/m', $mail, $titles);
        $mails[$user[1]] = array_map(trim(...), $titles[0]);
        sort($mails[$user[1]]);
      }
    }
    $english = ['All languages', 'Developer Days', 'Not translated'];
    self::assertSame([
      'ada' => $english,
      'ola' => ['All languages', 'Dni Deweloperow', 'Only Polish'],
      'udo' => $english,
    ], $mails);
  }

  /**
   * @return \Generator<string, array{array<string, int>, string, list<string>}>
   */
  public static function modules(): \Generator
  {
    yield 'page of the site' => [
      ['id' => 2],
      'English',
      self::ENGLISH_LIST,
    ];
    yield 'language without fallback' => [
      ['id' => 2, 'languageId' => 1],
      'Polish',
      self::POLISH_LIST,
    ];
    yield 'language with fallback' => [
      ['id' => 2, 'languageId' => 2],
      'German',
      self::ENGLISH_LIST,
    ];
    yield 'language that the site does not have' => [
      ['id' => 2, 'languageId' => 9],
      'English',
      self::ENGLISH_LIST,
    ];
    yield 'page without a site' => [['id' => 4], 'Default', []];
    yield 'no page selected' => [[], 'Default', []];
  }

  /**
   * @param array<string, int> $parameters
   * @param list<string> $expected
   */
  #[DataProvider('modules')]
  #[Test]
  public function moduleListsTheConferencesLikeTheFrontend(
    array $parameters,
    string $language,
    array $expected,
  ): void {
    $html = (string)$this->module($parameters)->getBody();

    $document = new \DOMDocument();
    $document->loadHTML($html, LIBXML_NOERROR);
    $xpath = new \DOMXPath($document);
    self::assertSame(
      'Conferences: ' . $language,
      $xpath->evaluate('string(//h1)'),
    );
    $items = [];
    foreach ($xpath->query('//ul[@class="conferences"]/li') ?: [] as $item) {
      assert($item instanceof \DOMElement);
      $items[] = trim($item->textContent);
    }
    sort($items);
    self::assertSame($expected, $items);
  }

  /**
   * @param array<string, int> $parameters
   */
  private function module(array $parameters): ResponseInterface
  {
    $backendUser = $this->setUpBackendUser(1);
    $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)
      ->createFromUserPreferences($backendUser);
    $url = 'https://www.example.org' . $this->get(UriBuilder::class)
      ->buildUriFromRoute('my_extension_localization_conferences', $parameters);
    $query = (string)parse_url($url, PHP_URL_QUERY);
    parse_str($query, $queryParameters);

    $response = $this->get(Application::class)->handle(
      (new ServerRequest($url, 'GET', null, [], [
        'HTTP_HOST' => 'www.example.org',
        'HTTPS' => 'on',
        'REMOTE_ADDR' => '127.0.0.1',
        'REQUEST_METHOD' => 'GET',
        'REQUEST_URI' => parse_url($url, PHP_URL_PATH) . '?' . $query,
        'QUERY_STRING' => $query,
        'SCRIPT_NAME' => '/index.php',
        'SCRIPT_FILENAME' => $this->instancePath . '/index.php',
      ]))
        ->withQueryParams($queryParameters)
        ->withCookieParams([
          'be_typo_user' => $backendUser->getSession()->getJwt(),
        ]),
    );
    self::assertSame(200, $response->getStatusCode());

    return $response;
  }
}
