<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Backend\Http\Application;
use TYPO3\CMS\Backend\Module\ModuleProvider;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Extbase\Persistence\Generic\PersistenceManager;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Sends the requests of a logged-in backend user through the complete
 * backend, and follows the links and forms of both example modules.
 *
 * TYPO3 v15 checks each return URL with a method that Core has deprecated.
 * Tests that send such a URL therefore ignore deprecations.
 */
final class BackendModulesTest extends FunctionalTestCase
{
  private const CONFERENCES = 'my_extension_backend_module_conferences';
  private const MODERATION = 'my_extension_backend_module_moderation';
  private const CONFERENCE_TABLE
    = 'tx_myextensionbackendmodule_domain_model_conference';
  private const COMMENT_TABLE
    = 'tx_myextensionbackendmodule_domain_model_comment';
  private const ADMIN = 1;
  private const MODERATOR = 2;
  private const READER = 3;
  private const WRITER = 4;
  private const REFUSED = 'You are not allowed to add comments on this page.';

  protected array $coreExtensionsToLoad = [
    'fluid_styled_content',
  ];

  protected array $testExtensionsToLoad = [
    'myvendor/my-extension-backend-module',
  ];

  protected array $configurationToUseInTestInstance = [
    'EXTENSIONS' => [
      'my_extension_backend_module' => ['newRecordPid' => '42'],
    ],
  ];

  private string $sessionCookie = '';

  protected function setUp(): void
  {
    parent::setUp();
    $this->importCSVDataSet(__DIR__ . '/Fixtures/BackendModules.csv');
    $this->writeSite([]);
  }

  /**
   * A backend request can leave a query open on the connection that all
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
  public function onlyTheModerationModuleShowsThePageTree(): void
  {
    $modules = $this->get(ModuleProvider::class);

    self::assertSame(
      ['', '@typo3/backend/tree/page-tree-element'],
      [
        $modules->getModule(self::CONFERENCES)?->getNavigationComponent(),
        $modules->getModule(self::MODERATION)?->getNavigationComponent(),
      ],
    );
  }

  #[Test]
  public function userWithoutTheModuleIsSentToAnotherModule(): void
  {
    $this->logIn(self::MODERATOR);

    $response = $this->send($this->moduleUrl(self::CONFERENCES));

    self::assertSame(302, $response->getStatusCode());
    self::assertStringContainsString(
      '/module/my-extension-backend-module/moderation',
      $response->getHeaderLine('Location'),
    );
  }

  #[Test]
  public function moduleIsNotCalledForAPageTheUserMayNotSee(): void
  {
    $this->logIn(self::MODERATOR);

    $this->expectExceptionCode(1289917924);

    $this->send($this->moduleUrl(self::MODERATION, ['id' => 63]));
  }

  #[Test]
  public function conferencesComeFromTheConfiguredStoragePidOneLevelDeep(): void
  {
    $this->logIn(self::ADMIN);

    self::assertSame(
      ['Developer Days', 'Partner Meeting', 'TYPO3 Camp'],
      $this->conferences($this->open($this->moduleUrl(self::CONFERENCES))),
    );
  }

  /**
   * @return \Generator<string, array{string, string, list<string>}>
   */
  public static function filters(): \Generator
  {
    yield 'title or description' => [
      'TYPO3',
      '',
      ['Developer Days', 'TYPO3 Camp'],
    ];
    yield 'published' => ['', 'published', ['Partner Meeting', 'TYPO3 Camp']];
    yield 'unpublished' => ['', 'unpublished', ['Developer Days']];
    yield 'both filters' => ['TYPO3', 'published', ['TYPO3 Camp']];
  }

  /**
   * @param list<string> $expected
   */
  #[DataProvider('filters')]
  #[Test]
  public function filtersStaySetUntilTheUserResetsThem(
    string $searchWord,
    string $status,
    array $expected,
  ): void {
    $this->logIn(self::ADMIN);
    $list = $this->open($this->moduleUrl(self::CONFERENCES));

    $filtered = $this->filter($list, $searchWord, $status);
    self::assertSame($expected, $this->conferences($filtered));

    // A new login of the same user reads the filters from the database
    $this->logIn(self::ADMIN);
    $later = $this->open($this->moduleUrl(self::CONFERENCES));
    self::assertSame($expected, $this->conferences($later));
    self::assertSame(
      [$searchWord, $status],
      [
        $later->evaluate('string(//input[@name="demand[searchWord]"]/@value)'),
        $later->evaluate('string(//option[@selected]/@value)'),
      ],
    );

    $reset = $this->open($this->href($later, 'Reset filters'));
    self::assertCount(3, $this->conferences($reset));
    self::assertCount(3, $this->conferences(
      $this->open($this->moduleUrl(self::CONFERENCES)),
    ));
  }

  #[Test]
  public function filtersStayAppliedOnTheNextPageOfTheList(): void
  {
    for ($i = 1; $i <= 26; $i++) {
      $this->getConnectionPool()
        ->getConnectionForTable(self::CONFERENCE_TABLE)
        ->insert(self::CONFERENCE_TABLE, [
          'pid' => 42,
          'title' => sprintf('Meetup %02d', $i),
          'published' => 0,
        ]);
    }
    $this->logIn(self::ADMIN);

    $first = $this->filter(
      $this->open($this->moduleUrl(self::CONFERENCES)),
      'Meetup',
      '',
    );
    $second = $this->open($this->href($first, '2'));

    self::assertCount(25, $this->conferences($first));
    self::assertSame(['Meetup 26'], $this->conferences($second));
  }

  #[IgnoreDeprecations]
  #[Test]
  public function editFormReturnsToTheListTheUserCameFrom(): void
  {
    $this->logIn(self::ADMIN);
    $listUrl = $this->moduleUrl(self::CONFERENCES, ['currentPage' => 1]);
    $edit = $this->href($this->open($listUrl), 'Edit');

    self::assertSame($listUrl, $this->parameters($edit)['returnUrl']);
    self::assertSame(
      ['title', 'description', 'published'],
      $this->formFields($this->open($edit), 2),
    );
  }

  #[IgnoreDeprecations]
  #[Test]
  public function contextualLinkEditsTheTitleOnly(): void
  {
    $this->logIn(self::ADMIN);
    $list = $this->open($this->moduleUrl(self::CONFERENCES));
    $url = $list->evaluate(
      'string(//typo3-backend-contextual-record-edit-trigger/@url)',
    );

    self::assertSame(['title'], $this->formFields($this->open($url), 2));
  }

  #[Test]
  public function newConferenceIsCreatedOnTheConfiguredPage(): void
  {
    $this->logIn(self::ADMIN);
    $list = $this->open($this->moduleUrl(self::CONFERENCES));

    self::assertSame(
      [self::CONFERENCE_TABLE => [42 => 'new']],
      $this->parameters($this->href($list, 'New conference'))['edit'],
    );
  }

  #[IgnoreDeprecations]
  #[Test]
  public function deleteLinkMarksTheRecordAndReturnsToTheList(): void
  {
    $this->logIn(self::ADMIN);
    $listUrl = $this->moduleUrl(self::CONFERENCES, ['currentPage' => 1]);
    $delete = $this->href($this->open($listUrl), 'Delete');

    $response = $this->send($delete);

    self::assertSame(303, $response->getStatusCode());
    self::assertSame(
      'https://www.example.org' . $listUrl,
      $response->getHeaderLine('Location'),
    );
    self::assertSame(1, $this->record(self::CONFERENCE_TABLE, 2)['deleted']);
    self::assertSame(
      ['Partner Meeting', 'TYPO3 Camp'],
      $this->conferences($this->open($listUrl)),
    );
  }

  #[IgnoreDeprecations]
  #[Test]
  public function userWithoutPermissionSeesTheDeleteLinkButCannotDelete(): void
  {
    $this->logIn(self::READER);
    $list = $this->open($this->moduleUrl(self::CONFERENCES));

    $this->send($this->href($list, 'Delete'));

    self::assertSame(0, $this->record(self::CONFERENCE_TABLE, 2)['deleted']);
  }

  #[Test]
  public function moderationShowsAHintUntilAPageIsSelected(): void
  {
    $this->logIn(self::MODERATOR);

    $list = $this->open($this->moduleUrl(self::MODERATION));

    self::assertSame([], $this->comments($list));
    self::assertStringContainsString('No page selected', $this->text($list));
  }

  /**
   * @return \Generator<string, array{list<string>}>
   */
  public static function siteSets(): \Generator
  {
    yield 'site without site sets' => [[]];
    yield 'site with a site set' => [['typo3/fluid-styled-content']];
  }

  /**
   * The extension sets storagePid 42 and recursive for all its modules.
   * The moderation module removes the storagePid and keeps recursive.
   *
   * @param list<string> $siteSets
   */
  #[DataProvider('siteSets')]
  #[Test]
  public function commentsOfTheSelectedPageIncludeHiddenOnesAndTheNewestIsFirst(
    array $siteSets,
  ): void {
    $this->writeSite($siteSets);
    $this->logIn(self::MODERATOR);

    self::assertSame(
      ['Hidden comment', 'Comment in a subfolder', 'First comment'],
      $this->comments($this->openComments(60)),
    );
    self::assertSame(
      ['Comment in a subfolder'],
      $this->comments($this->openComments(61)),
    );
  }

  #[Test]
  public function languageStaysSelectedOnAnotherPage(): void
  {
    $this->logIn(self::MODERATOR);
    $list = $this->openComments(60);

    $german = $this->open($this->href($list, 'German'));
    self::assertSame(['German comment'], $this->comments($german));
    self::assertSame([], $this->comments($this->openComments(61)));

    $all = $this->open($this->languageUrl($list, '-1'));
    self::assertSame(
      [
        'German comment',
        'Hidden comment',
        'Comment in a subfolder',
        'First comment',
      ],
      $this->comments($all),
    );
  }

  #[Test]
  public function visibilityToggleOfCoreHidesAndShowsAComment(): void
  {
    $this->logIn(self::MODERATOR);

    self::assertSame(200, $this->toggle('First comment')->getStatusCode());
    self::assertSame(1, $this->record(self::COMMENT_TABLE, 1)['hidden']);
    self::assertContains(
      'First comment',
      $this->comments($this->openComments(60)),
    );
    self::assertSame(1, $this->countHistory(1));

    self::assertSame(200, $this->toggle('First comment')->getStatusCode());
    self::assertSame(0, $this->record(self::COMMENT_TABLE, 1)['hidden']);
  }

  /**
   * @return \Generator<string, array{int, int}>
   */
  public static function usersWhoMayNotHideComments(): \Generator
  {
    yield 'may not change comments' => [self::READER, 400];
    yield 'may not change the field hidden' => [self::WRITER, 200];
  }

  #[DataProvider('usersWhoMayNotHideComments')]
  #[Test]
  public function visibilityToggleOfCoreChecksThePermissions(
    int $user,
    int $status,
  ): void {
    $this->logIn($user);

    self::assertSame($status, $this->toggle('First comment')->getStatusCode());
    self::assertSame(0, $this->record(self::COMMENT_TABLE, 1)['hidden']);
  }

  /**
   * @return \Generator<string, array{string, int, int}>
   */
  public static function answeredComments(): \Generator
  {
    yield 'hidden comment' => ['Hidden comment', 2, 60];
    yield 'comment in a subfolder' => ['Comment in a subfolder', 3, 61];
  }

  #[DataProvider('answeredComments')]
  #[Test]
  public function answerIsStoredNextToTheAnsweredComment(
    string $comment,
    int $uid,
    int $pid,
  ): void {
    $this->logIn(self::MODERATOR);

    $list = $this->follow($this->submitAnswer(60, $comment, 'Thank you'));

    self::assertStringContainsString(
      'The answer has been saved.',
      $this->text($list),
    );
    self::assertContains('Thank you', $this->comments($list));
    $answer = $this->record(self::COMMENT_TABLE, 9);
    self::assertSame(
      [$pid, 'moderator', 'Thank you', $uid, 0, 0],
      [
        $answer['pid'],
        $answer['author'],
        $answer['text'],
        (int)$answer['reply_to'],
        $answer['hidden'],
        $answer['sys_language_uid'],
      ],
    );
    self::assertSame(0, $this->countHistory(9));
  }

  #[Test]
  public function answerToAGermanCommentIsStoredInTheDefaultLanguage(): void
  {
    $this->logIn(self::MODERATOR);
    $this->open($this->href($this->openComments(60), 'German'));

    $this->submitAnswer(60, 'German comment', 'Thank you');

    $answer = $this->record(self::COMMENT_TABLE, 9);
    self::assertSame(
      [4, 0],
      [(int)$answer['reply_to'], $answer['sys_language_uid']],
    );
  }

  #[Test]
  public function emptyAnswerShowsTheFormWithAnError(): void
  {
    $this->logIn(self::MODERATOR);

    $response = $this->submitAnswer(60, 'First comment', '');

    $form = $this->xpath($response);
    self::assertStringContainsString(
      'The given subject was empty.',
      $form->evaluate('string(//div[@class="alert alert-danger"])'),
    );
    self::assertStringContainsString(
      'First comment',
      $form->evaluate('string(//blockquote)'),
    );
    self::assertSame(8, $this->countComments());
  }

  /**
   * @return \Generator<string, array{int, int, string}>
   */
  public static function usersWithoutPermission(): \Generator
  {
    yield 'may not edit content on the page' => [
      self::MODERATOR,
      62,
      'Comment to read',
    ];
    yield 'may not change comments' => [self::READER, 60, 'First comment'];
  }

  #[DataProvider('usersWithoutPermission')]
  #[Test]
  public function answerFormIsRefusedWithoutPermission(
    int $user,
    int $page,
    string $comment,
  ): void {
    $this->logIn($user);
    $url = $this->openComments($page)->evaluate(
      'string(//tr[td[.="' . $comment . '"]]//a/@href)',
    );

    $list = $this->follow($this->send($url));

    self::assertStringContainsString(self::REFUSED, $this->text($list));
  }

  /**
   * The selected page is one the moderator may use, the comment is not.
   *
   * @return \Generator<string, array{int}>
   */
  public static function commentsOfOtherPages(): \Generator
  {
    yield 'may only read the page' => [6];
    yield 'may not see the page' => [7];
  }

  #[DataProvider('commentsOfOtherPages')]
  #[Test]
  public function commentInTheUrlIsCheckedByBothActions(int $comment): void
  {
    $this->logIn(self::MODERATOR);
    $formUrl = $this->openComments(60)->evaluate(
      'string(//tr[td[.="First comment"]]//a/@href)',
    );
    $form = $this->open($formUrl);
    $saveUrl = $form->evaluate('string(//form/@action)');

    // Read each answer before the next request: the list shows every waiting
    // flash message
    $pages = [];
    $pages[] = $this->text($this->follow(
      $this->send($this->replaceComment($formUrl, $comment)),
    ));
    $pages[] = $this->text($this->follow($this->send(
      $this->replaceComment($saveUrl, $comment),
      $this->answerValues($form, 'Thank you'),
    )));

    foreach ($pages as $page) {
      self::assertStringContainsString(self::REFUSED, $page);
      self::assertStringNotContainsString('Comment of others', $page);
    }
    self::assertSame(8, $this->countComments());
  }

  private function replaceComment(string $url, int $comment): string
  {
    $changed = preg_replace('/([?&]comment=)1\b/', '${1}' . $comment, $url);
    self::assertNotSame($url, $changed);

    return (string)$changed;
  }

  #[Test]
  public function answerIsOnlyAcceptedAsPostRequest(): void
  {
    $this->logIn(self::MODERATOR);
    $form = $this->openAnswerForm(60, 'First comment');
    $url = $form->evaluate('string(//form/@action)');

    $response = $this->send($url . '&answer%5Btext%5D=Thank+you');

    self::assertSame(405, $response->getStatusCode());
    self::assertSame(8, $this->countComments());
  }

  #[Test]
  public function answerWithAForgedTokenLeadsToTheLogin(): void
  {
    $this->logIn(self::MODERATOR);
    $form = $this->openAnswerForm(60, 'First comment');
    $url = $form->evaluate('string(//form/@action)');

    $response = $this->send(
      (string)preg_replace('/token=\w+/', 'token=forged', $url),
      $this->answerValues($form, 'Thank you'),
    );

    self::assertStringContainsString(
      '/typo3/login',
      $response->getHeaderLine('Location'),
    );
    self::assertSame(8, $this->countComments());
  }

  /**
   * @param list<string> $siteSets
   */
  private function writeSite(array $siteSets): void
  {
    $language = ['enabled' => true, 'websiteTitle' => ''];
    $this->get(SiteWriter::class)->write('main', [
      'rootPageId' => 1,
      'base' => 'https://www.example.org/',
      'dependencies' => $siteSets,
      'languages' => [
        $language + [
          'languageId' => 0,
          'title' => 'English',
          'base' => '/',
          'locale' => 'en_US.UTF-8',
          'flag' => 'us',
        ],
        $language + [
          'languageId' => 1,
          'title' => 'German',
          'base' => '/de/',
          'locale' => 'de_DE.UTF-8',
          'flag' => 'de',
        ],
      ],
    ]);
  }

  private function logIn(int $user): void
  {
    $backendUser = $this->setUpBackendUser($user);
    $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)
      ->createFromUserPreferences($backendUser);
    $this->sessionCookie = $backendUser->getSession()->getJwt();
  }

  /**
   * @param array<string, int|string> $parameters
   */
  private function moduleUrl(string $module, array $parameters = []): string
  {
    return (string)$this->get(UriBuilder::class)
      ->buildUriFromRoute($module, $parameters);
  }

  /**
   * Sends a request through all middlewares of the backend. The request is
   * a POST request if there is a body.
   *
   * @param array<string, mixed>|null $body
   */
  private function send(string $url, ?array $body = null): ResponseInterface
  {
    // Each request of a browser starts without loaded objects
    $this->get(PersistenceManager::class)->clearState();
    $method = $body === null ? 'GET' : 'POST';
    $url = 'https://www.example.org'
      . str_replace('https://www.example.org', '', $url);
    $path = (string)parse_url($url, PHP_URL_PATH);
    $query = (string)parse_url($url, PHP_URL_QUERY);
    $request = new ServerRequest($url, $method, null, [], [
      'HTTP_HOST' => 'www.example.org',
      'HTTPS' => 'on',
      'REMOTE_ADDR' => '127.0.0.1',
      'REQUEST_METHOD' => $method,
      'REQUEST_URI' => $path . '?' . $query,
      'QUERY_STRING' => $query,
      'SCRIPT_NAME' => '/index.php',
      'SCRIPT_FILENAME' => $this->instancePath . '/index.php',
    ]);

    return $this->get(Application::class)->handle(
      $request
        ->withQueryParams($this->parameters($url))
        ->withParsedBody($body)
        ->withCookieParams(['be_typo_user' => $this->sessionCookie]),
    );
  }

  private function open(string $url): \DOMXPath
  {
    $response = $this->send($url);
    self::assertSame(200, $response->getStatusCode());

    return $this->xpath($response);
  }

  private function follow(ResponseInterface $response): \DOMXPath
  {
    self::assertSame(303, $response->getStatusCode());

    return $this->open($response->getHeaderLine('Location'));
  }

  private function openComments(int $page): \DOMXPath
  {
    return $this->open($this->moduleUrl(self::MODERATION, ['id' => $page]));
  }

  private function filter(
    \DOMXPath $list,
    string $searchWord,
    string $status,
  ): \DOMXPath {
    $body = $this->hiddenValues($list, 'demand');
    $body['demand'] = ['searchWord' => $searchWord, 'status' => $status];
    $action = $list->evaluate('string(//form[@name="demand"]/@action)');

    return $this->xpath($this->send($action, $body));
  }

  private function toggle(string $comment): ResponseInterface
  {
    $list = $this->openComments(60);
    $row = '//tr[td[.="' . $comment . '"]]';
    $status = $list->evaluate(
      'string(' . $row . '//button/@data-datahandler-status)',
    );

    // The request that @typo3/backend/recordlist.js sends
    return $this->send(
      (string)$this->get(UriBuilder::class)
        ->buildUriFromRoute('ajax_record_toggle_visibility'),
      [
        'table' => $list->evaluate('string(' . $row . '/@data-table)'),
        'uid' => $list->evaluate('string(' . $row . '/@data-uid)'),
        'action' => $status === 'visible' ? 'hide' : 'show',
      ],
    );
  }

  private function openAnswerForm(int $page, string $comment): \DOMXPath
  {
    return $this->open($this->openComments($page)->evaluate(
      'string(//tr[td[.="' . $comment . '"]]//a/@href)',
    ));
  }

  private function submitAnswer(
    int $page,
    string $comment,
    string $text,
  ): ResponseInterface {
    $form = $this->openAnswerForm($page, $comment);

    return $this->send(
      $form->evaluate('string(//form/@action)'),
      $this->answerValues($form, $text),
    );
  }

  /**
   * @return array<string, mixed>
   */
  private function answerValues(\DOMXPath $form, string $text): array
  {
    return ['answer' => ['text' => $text]]
      + $this->hiddenValues($form, 'answer');
  }

  /**
   * @return array<string, mixed>
   */
  private function hiddenValues(\DOMXPath $page, string $form): array
  {
    $pairs = [];
    $fields = $page->query(
      '//form[@name="' . $form . '"]//input[@type="hidden"]',
    );
    foreach ($fields ?: [] as $input) {
      assert($input instanceof \DOMElement);
      $pairs[] = urlencode($input->getAttribute('name'))
        . '=' . urlencode($input->getAttribute('value'));
    }

    return $this->parse(implode('&', $pairs));
  }

  /**
   * @return array<string, mixed>
   */
  private function parameters(string $url): array
  {
    return $this->parse((string)parse_url($url, PHP_URL_QUERY));
  }

  /**
   * @return array<string, mixed>
   */
  private function parse(string $query): array
  {
    parse_str($query, $values);
    $parameters = [];
    foreach ($values as $name => $value) {
      $parameters[(string)$name] = $value;
    }

    return $parameters;
  }

  private function xpath(ResponseInterface $response): \DOMXPath
  {
    $document = new \DOMDocument();
    $document->loadHTML(
      '<?xml encoding="utf-8" ?>' . $response->getBody(),
      LIBXML_NOERROR,
    );

    return new \DOMXPath($document);
  }

  private function href(\DOMXPath $page, string $label): string
  {
    $href = $page->evaluate(
      'string(//a[normalize-space(.)="' . $label . '"]/@href)',
    );
    self::assertNotSame('', $href, 'Link not found: ' . $label);

    return $href;
  }

  private function languageUrl(\DOMXPath $list, string $language): string
  {
    return $list->evaluate(
      'string(//a[contains(@href, "language=' . $language . '")]/@href)',
    );
  }

  private function text(\DOMXPath $page): string
  {
    return $page->evaluate('normalize-space(//body)');
  }

  /**
   * @return list<string>
   */
  private function conferences(\DOMXPath $list): array
  {
    return $this->texts($list, '//table/tr/td[1]');
  }

  /**
   * @return list<string>
   */
  private function comments(\DOMXPath $list): array
  {
    return $this->texts($list, '//table/tr/td[3]');
  }

  /**
   * @return list<string>
   */
  private function texts(\DOMXPath $page, string $query): array
  {
    $texts = [];
    foreach ($page->query($query) ?: [] as $node) {
      assert($node instanceof \DOMElement);
      $texts[] = trim((string)$node->textContent);
    }

    return $texts;
  }

  /**
   * @return list<string>
   */
  private function formFields(\DOMXPath $form, int $uid): array
  {
    $prefix = 'data[' . self::CONFERENCE_TABLE . '][' . $uid . '][';
    $fields = [];
    $nodes = $form->query('//*[starts-with(@name, "' . $prefix . '")]');
    foreach ($nodes ?: [] as $node) {
      assert($node instanceof \DOMElement);
      $name = substr($node->getAttribute('name'), strlen($prefix), -1);
      $fields[$name] = $name;
    }

    return array_values($fields);
  }

  /**
   * @return array<string, mixed>
   */
  private function record(string $table, int $uid): array
  {
    return $this->records($table)[$uid];
  }

  private function countComments(): int
  {
    return count($this->records(self::COMMENT_TABLE));
  }

  /**
   * @return array<int, array<string, mixed>> hidden and deleted ones included
   */
  private function records(string $table): array
  {
    $queryBuilder = $this->getConnectionPool()->getQueryBuilderForTable($table);
    $queryBuilder->getRestrictions()->removeAll();
    $rows = $queryBuilder->select('*')
      ->from($table)
      ->executeQuery()
      ->fetchAllAssociative();

    return array_column($rows, null, 'uid');
  }

  private function countHistory(int $comment): int
  {
    return $this->getConnectionPool()
      ->getConnectionForTable('sys_history')
      ->count('*', 'sys_history', [
        'tablename' => self::COMMENT_TABLE,
        'recuid' => $comment,
      ]);
  }
}
