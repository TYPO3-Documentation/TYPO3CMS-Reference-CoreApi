<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Security;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationChecker;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\AuthenticatedVoter;
use TYPO3\CMS\Backend\Http\Application;
use TYPO3\CMS\Backend\Module\ModuleInterface;
use TYPO3\CMS\Backend\Module\ModuleProvider;
use TYPO3\CMS\Backend\Module\ModuleRegistry;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Core\Authentication\Principal;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Security\Authorization\Policy\Scope;
use TYPO3\CMS\Core\Security\Authorization\PrincipalToken;
use TYPO3\CMS\Core\Security\Authorization\PrincipalUser;
use TYPO3\CMS\Core\Security\Authorization\SecurityRole;
use TYPO3\CMS\Core\Security\PermissionSet\PrincipalContext;
use TYPO3\CMS\Core\Security\PermissionSet\PrincipalRole;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Checks the voters of the pages on security voters and on module access
 * gates, together with the voters of the TYPO3 Core.
 */
final class SecurityVotersTest extends FunctionalTestCase
{
  private const PROJECTS = 'my_extension_security_voters_projects';
  private const ADMIN = 1;
  private const LEAD = 2;
  private const EDITOR = 3;
  private const TEAM_LEAD = 4;
  private const LEADING_EDITOR = 5;

  protected array $coreExtensionsToLoad = [
    'info',
  ];

  protected array $testExtensionsToLoad = [
    'myvendor/my-extension-security-voters',
  ];

  protected function setUp(): void
  {
    parent::setUp();
    $this->importCSVDataSet(__DIR__ . '/Fixtures/SecurityVoters.csv');
  }

  /**
   * @return \Generator<string, array{int, string, bool}>
   */
  public static function moduleAccess(): \Generator
  {
    yield 'own access value, administrator' => [
      self::ADMIN, self::PROJECTS, true,
    ];
    yield 'own access value, member of the group' => [
      self::LEAD, self::PROJECTS, true,
    ];
    yield 'own access value, member through a subgroup' => [
      self::TEAM_LEAD, self::PROJECTS, true,
    ];
    yield 'own access value, other group' => [
      self::EDITOR, self::PROJECTS, false,
    ];
    yield 'restricted module, administrator' => [
      self::ADMIN, 'web_info_overview', true,
    ];
    yield 'restricted module, although the group grants it' => [
      self::EDITOR, 'web_info_overview', false,
    ];
    yield 'module next to it that the same group grants' => [
      self::EDITOR, 'web_info_translations', true,
    ];
    yield 'module that no group grants' => [
      self::LEAD, 'web_layout', false,
    ];
  }

  #[Test]
  #[DataProvider('moduleAccess')]
  public function votersDecideOnModules(
    int $user,
    string $module,
    bool $expected,
  ): void {
    $backendUser = $this->setUpBackendUser($user);

    self::assertSame(
      $expected,
      $this->get(ModuleProvider::class)->accessGranted($module, $backendUser),
    );
  }

  /**
   * @return \Generator<string, array{int, bool, bool}>
   */
  public static function moduleContent(): \Generator
  {
    yield 'administrator' => [self::ADMIN, true, true];
    yield 'group without the page module' => [self::LEAD, false, false];
    yield 'group with the page module' => [self::LEADING_EDITOR, true, false];
  }

  #[Test]
  #[DataProvider('moduleContent')]
  public function moduleAsksForTheUserOfTheRequest(
    int $user,
    bool $canOpenPageModule,
    bool $isAdministrator,
  ): void {
    $response = $this->openProjects($user);
    $body = (string)$response->getBody();

    self::assertSame(200, $response->getStatusCode());
    self::assertStringContainsString('<h1>Projects</h1>', $body);
    self::assertSame(
      [$canOpenPageModule, $isAdministrator],
      [
        str_contains($body, 'Edit the pages'),
        str_contains($body, 'You are an administrator.'),
      ],
    );
  }

  #[Test]
  public function userWithoutAccessIsSentToAnotherModule(): void
  {
    $response = $this->openProjects(self::EDITOR);

    self::assertSame(302, $response->getStatusCode());
    self::assertStringNotContainsString(
      'my-extension-security-voters',
      $response->getHeaderLine('Location'),
    );
  }

  #[Test]
  public function frontendGroupWithTheSameIdGetsNoAccess(): void
  {
    $module = $this->module(self::PROJECTS);

    self::assertSame(
      [true, false],
      [
        $this->isGrantedFor($this->principal('backend', [3]), $module),
        $this->isGrantedFor($this->principal('frontend', [3]), $module),
      ],
    );
  }

  #[Test]
  public function requestWithoutLoginGetsNoAccess(): void
  {
    $checker = $this->get(AuthorizationCheckerInterface::class);

    self::assertFalse(
      $checker->isGranted(Scope::ACCESS, $this->module(self::PROJECTS)),
    );
    self::assertFalse(
      $checker->isGranted(AuthenticatedVoter::IS_AUTHENTICATED),
    );
  }

  #[Test]
  public function accessValueWithoutAVoterIsDeniedForAdministrators(): void
  {
    $module = self::createStub(ModuleInterface::class);
    $module->method('getIdentifier')->willReturn('my_module');
    $module->method('getAccess')->willReturn('unknown');
    $administrator = $this->principal('backend', [], PrincipalRole::ADMIN);

    self::assertFalse($this->isGrantedFor($administrator, $module));
  }

  /**
   * @return \Generator<string, array{string, PrincipalRole, list<string>}>
   */
  public static function roles(): \Generator
  {
    yield 'frontend user' => [
      'frontend',
      PrincipalRole::USER,
      ['ROLE_USER', 'ROLE_FRONTEND_USER', 'ROLE_FRONTEND_GROUP_5'],
    ];
    yield 'backend user' => [
      'backend',
      PrincipalRole::USER,
      ['ROLE_USER', 'ROLE_BACKEND_USER', 'ROLE_BACKEND_GROUP_5'],
    ];
    yield 'administrator' => [
      'backend',
      PrincipalRole::ADMIN,
      [
        'ROLE_USER',
        'ROLE_BACKEND_USER',
        'ROLE_ADMIN',
        'ROLE_BACKEND_GROUP_5',
      ],
    ];
    yield 'system maintainer' => [
      'backend',
      PrincipalRole::MAINTAINER,
      [
        'ROLE_USER',
        'ROLE_BACKEND_USER',
        'ROLE_ADMIN',
        'ROLE_MAINTAINER',
        'ROLE_BACKEND_GROUP_5',
      ],
    ];
  }

  /**
   * @param list<string> $expected
   */
  #[Test]
  #[DataProvider('roles')]
  public function userHasTheDocumentedRoles(
    string $realm,
    PrincipalRole $role,
    array $expected,
  ): void {
    $this->get(TokenStorageInterface::class)->setToken(
      new PrincipalToken($this->principal($realm, [5], $role)),
    );
    $checker = $this->get(AuthorizationCheckerInterface::class);
    $candidates = [
      ...array_column(SecurityRole::cases(), 'value'),
      'ROLE_BACKEND_GROUP_5',
      'ROLE_FRONTEND_GROUP_5',
    ];

    self::assertEqualsCanonicalizing(
      $expected,
      array_values(array_filter($candidates, $checker->isGranted(...))),
    );
    self::assertTrue(
      $checker->isGranted(AuthenticatedVoter::IS_AUTHENTICATED),
    );
  }

  private function module(string $identifier): ModuleInterface
  {
    return $this->get(ModuleRegistry::class)->getModule($identifier);
  }

  /**
   * @param list<int> $groups
   */
  private function principal(
    string $realm,
    array $groups,
    PrincipalRole $role = PrincipalRole::USER,
  ): Principal {
    return new Principal(
      new PrincipalContext($role, 2, $groups),
      $realm,
      'jane',
    );
  }

  private function isGrantedFor(
    Principal $principal,
    ModuleInterface $module,
  ): bool {
    $checker = $this->get(AuthorizationCheckerInterface::class);
    self::assertInstanceOf(AuthorizationChecker::class, $checker);

    return $checker->isGrantedForUser(
      new PrincipalUser($principal),
      Scope::ACCESS,
      $module,
    );
  }

  /**
   * Sends a request through all middlewares of the backend.
   */
  private function openProjects(int $user): ResponseInterface
  {
    $backendUser = $this->setUpBackendUser($user);
    $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)
      ->createFromUserPreferences($backendUser);
    $url = 'https://www.example.org' . $this->get(UriBuilder::class)
      ->buildUriFromRoute(self::PROJECTS);
    $path = (string)parse_url($url, PHP_URL_PATH);
    $query = (string)parse_url($url, PHP_URL_QUERY);
    parse_str($query, $parameters);
    $request = new ServerRequest($url, 'GET', null, [], [
      'HTTP_HOST' => 'www.example.org',
      'HTTPS' => 'on',
      'REMOTE_ADDR' => '127.0.0.1',
      'REQUEST_METHOD' => 'GET',
      'REQUEST_URI' => $path . '?' . $query,
      'QUERY_STRING' => $query,
      'SCRIPT_NAME' => '/index.php',
      'SCRIPT_FILENAME' => $this->instancePath . '/index.php',
    ]);

    return $this->get(Application::class)->handle(
      $request
        ->withQueryParams($parameters)
        ->withCookieParams([
          'be_typo_user' => $backendUser->getSession()->getJwt(),
        ]),
    );
  }
}
