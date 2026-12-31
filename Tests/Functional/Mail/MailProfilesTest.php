<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Mail;

use MyVendor\MyExtension\Mail\NewsletterSender;
use MyVendor\MyExtension\Mail\OrderNotifier;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Mailer\Transport\NullTransport;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Console\CommandRegistry;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Mail\MailerFactory;
use TYPO3\CMS\Core\Mail\MailerInterface;
use TYPO3\CMS\Core\Mail\MailMessage;
use TYPO3\CMS\Core\Mail\MailProfileResolver;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Checks the section on mail profiles of the page on the mail API. The null
 * transport keeps the emails, so the tests can read them.
 */
final class MailProfilesTest extends FunctionalTestCase
{
  private const CONFIGURATION = __DIR__
    . '/../../../Documentation/ApiOverview/Mail/_codesnippets/_MailProfiles.php';

  protected array $testExtensionsToLoad = [
    'myvendor/my-extension',
  ];

  protected array $configurationToUseInTestInstance = [
    'MAIL' => [
      'transport' => 'null',
      'defaultMailFromAddress' => 'noreply@example.org',
      'defaultMailFromName' => 'Example',
      'profiles' => [
        'newsletter' => [
          'defaultMailFromAddress' => 'news@example.org',
        ],
      ],
    ],
  ];

  #[Test]
  public function profileIsMergedOnTopOfTheGlobalSettings(): void
  {
    require self::CONFIGURATION;
    $settings = $this->get(MailProfileResolver::class)
      ->getSettings('newsletter');

    self::assertSame(
      [
        'smtp',
        'smtp.newsletter-provider.example:587',
        'news@example.org',
        'Example',
      ],
      [
        $settings['transport'],
        $settings['transport_smtp_server'],
        $settings['defaultMailFromAddress'],
        $settings['defaultMailFromName'],
      ],
    );
  }

  /**
   * @return \Generator<string, array{array<string, string>, bool}>
   */
  public static function profiles(): \Generator
  {
    yield 'own server' => [
      ['transport_smtp_server' => 'smtp.other.example'], false,
    ];
    yield 'own transport' => [['transport' => 'smtp'], false];
    yield 'own dsn' => [['dsn' => 'smtp://smtp.other.example'], false];
    yield 'only an own sender' => [
      ['defaultMailFromAddress' => 'info@example.org'], true,
    ];
  }

  /**
   * @param array<string, string> $profile
   */
  #[Test]
  #[DataProvider('profiles')]
  public function profileWithAnOwnServerDoesNotInheritTheCredentials(
    array $profile,
    bool $inheritsCredentials,
  ): void {
    require self::CONFIGURATION;
    $GLOBALS['TYPO3_CONF_VARS']['MAIL']['profiles']['other'] = $profile;
    $settings = $this->get(MailProfileResolver::class)->getSettings('other');

    self::assertSame(
      [$inheritsCredentials, $inheritsCredentials],
      [
        isset($settings['transport_smtp_username']),
        isset($settings['transport_smtp_password']),
      ],
    );
  }

  #[Test]
  public function newsletterIsSentWithTheSenderOfTheProfile(): void
  {
    $factory = $this->get(MailerFactory::class);

    new NewsletterSender($factory)->send('jane@example.com', 'Hello Jane');

    self::assertSame(
      '"Example" <news@example.org>',
      $this->senderOfLastEmail($factory->getMailer('newsletter')),
    );
  }

  #[Test]
  public function mailerWithoutAProfileIsTheInjectedMailer(): void
  {
    self::assertSame(
      $this->get(MailerInterface::class),
      $this->get(MailerFactory::class)->getMailer(),
    );
  }

  #[Test]
  public function unknownProfileThrowsAnException(): void
  {
    $this->expectExceptionObject(new \InvalidArgumentException(
      'Mail profile "newsleter" is not configured',
      1785920446,
    ));

    $this->get(MailerFactory::class)->getMailer('newsleter');
  }

  /**
   * @return \Generator<string, array{string, string}>
   */
  public static function siteProfiles(): \Generator
  {
    yield 'profile' => ['newsletter', '"Example" <news@example.org>'];
    yield 'no profile' => ['', '"Example" <noreply@example.org>'];
    yield 'unknown profile' => ['unknown', '"Example" <noreply@example.org>'];
  }

  #[Test]
  #[DataProvider('siteProfiles')]
  public function siteSelectsTheProfile(string $profile, string $sender): void
  {
    $this->importCSVDataSet(__DIR__ . '/../Command/Fixtures/SiteRoot.csv');
    // Core caches the settings of a site, so each case gets its own site
    $identifier = 'site-' . $profile;
    $siteWriter = $this->get(SiteWriter::class);
    $siteWriter->createNewBasicSite(
      $identifier,
      1,
      'https://www.example.org/',
      ['typo3/email'],
    );
    $siteWriter->writeSettings(
      $identifier,
      ['email' => ['mailProfile' => $profile]],
    );
    $site = $this->get(SiteFinder::class)->getSiteByIdentifier($identifier);
    $request = new ServerRequest('https://www.example.org/')
      ->withAttribute('site', $site);
    $factory = $this->get(MailerFactory::class);

    new OrderNotifier($factory)->notify($request, 'jane@example.com');

    self::assertSame(
      $sender,
      $this->senderOfLastEmail($factory->getMailerForSite($site)),
    );
  }

  #[Test]
  public function profileDoesNotInheritTheSpool(): void
  {
    $GLOBALS['TYPO3_CONF_VARS']['MAIL']['transport_spool_type'] = 'memory';

    self::assertInstanceOf(
      NullTransport::class,
      $this->get(MailerFactory::class)->getMailer('newsletter')->getTransport(),
    );
  }

  #[Test]
  public function profileMustNotShareTheSpoolFolder(): void
  {
    $this->useSpoolFolders('global', 'global');

    $this->expectExceptionCode(1794593262);

    $this->get(MailerFactory::class)->getMailer('newsletter');
  }

  #[Test]
  public function commandSendsOnlyTheSelectedSpool(): void
  {
    [$global, $newsletter] = $this->useSpoolFolders('global', 'newsletter');
    $factory = $this->get(MailerFactory::class);
    $email = new MailMessage()->to('jane@example.com')->text('Hello Jane');
    $factory->getMailer()->send(clone $email);
    $factory->getMailer('newsletter')->send(clone $email);
    self::assertSame([1, 1], $this->countEmails($global, $newsletter));

    $commandTester = new CommandTester(
      $this->get(CommandRegistry::class)->get('mailer:spool:send'),
    );

    self::assertSame(
      Command::SUCCESS,
      $commandTester->execute(['--profile' => 'newsletter']),
    );
    self::assertSame([1, 0], $this->countEmails($global, $newsletter));

    $factory->getMailer('newsletter')->send(clone $email);
    self::assertSame([1, 1], $this->countEmails($global, $newsletter));

    self::assertSame(Command::SUCCESS, $commandTester->execute([]));
    self::assertSame([0, 1], $this->countEmails($global, $newsletter));
  }

  /**
   * @return array{string, string}
   */
  private function useSpoolFolders(string $global, string $newsletter): array
  {
    $path = $this->instancePath . '/typo3temp/var/spool-';
    $GLOBALS['TYPO3_CONF_VARS']['MAIL']['transport_spool_type'] = 'file';
    $GLOBALS['TYPO3_CONF_VARS']['MAIL']['transport_spool_filepath']
      = $path . $global;
    $GLOBALS['TYPO3_CONF_VARS']['MAIL']['profiles']['newsletter'] += [
      'transport_spool_type' => 'file',
      'transport_spool_filepath' => $path . $newsletter,
    ];

    return [$path . $global, $path . $newsletter];
  }

  /**
   * @return list<int>
   */
  private function countEmails(string ...$folders): array
  {
    return array_map(
      static fn(string $folder): int
        => count(glob($folder . '/*.message') ?: []),
      array_values($folders),
    );
  }

  private function senderOfLastEmail(MailerInterface $mailer): string
  {
    $email = $mailer->getSentMessage()?->getOriginalMessage();
    self::assertInstanceOf(MailMessage::class, $email);

    return $email->getFrom()[0]->toString();
  }
}
