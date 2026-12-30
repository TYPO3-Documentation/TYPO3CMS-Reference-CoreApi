<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionLocalization\Command;

use MyVendor\MyExtensionLocalization\Domain\Model\Conference;
use MyVendor\MyExtensionLocalization\Domain\Repository\ConferenceRepository;
use MyVendor\MyExtensionLocalization\Domain\Repository\FrontendUserRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Context\LanguageAspectFactory;
use TYPO3\CMS\Core\Mail\MailerInterface;
use TYPO3\CMS\Core\Mail\MailMessage;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Persistence\Generic\QuerySettingsInterface;
use TYPO3\CMS\Extbase\Persistence\Repository;

#[AsCommand(
  name: 'myextensionlocalization:conferencereminder',
  description: 'Mail all frontend users a reminder in their own language',
)]
class ConferenceReminderCommand extends Command
{
  public function __construct(
    protected readonly ConferenceRepository $conferenceRepository,
    protected readonly FrontendUserRepository $frontendUserRepository,
    protected readonly SiteFinder $siteFinder,
    protected readonly MailerInterface $mailer,
  ) {
    parent::__construct();
  }

  protected function configure(): void
  {
    $this->addArgument('site', InputArgument::REQUIRED, 'Site identifier');
  }

  protected function execute(
    InputInterface $input,
    OutputInterface $output,
  ): int {
    // There is no site in a command, so the site the mails belong to has
    // to be named explicitly.
    $site = $this->siteFinder->getSiteByIdentifier($input->getArgument('site'));
    $settings = $site->getSettings();
    $this->useStorageFolder(
      $this->frontendUserRepository,
      (int)$settings->get('myExtensionLocalization.frontendUserStoragePid', 0),
    );
    $this->useStorageFolder(
      $this->conferenceRepository,
      (int)$settings->get('myExtensionLocalization.conferenceStoragePid', 0),
    );

    foreach ($this->frontendUserRepository->findAll() as $user) {
      // The user record of this example stores a language ID of the site.
      $siteLanguage = $site->getLanguageById($user->getLanguageId());

      // The language's own configuration, exactly as the frontend of
      // this site would apply it.
      $languageAspect = LanguageAspectFactory::createFromSiteLanguage(
        $siteLanguage,
      );

      $conferences = $this->conferenceRepository
        ->findAllForLanguageAspect($languageAspect);

      $titles = array_map(
        static fn(Conference $conference): string => $conference->getTitle(),
        $conferences->toArray(),
      );
      $this->mailer->send(
        (new MailMessage())
          ->from('conferences@example.org')
          ->to($user->getEmail())
          ->subject('Upcoming conferences')
          ->text(implode("\n", $titles)),
      );
    }

    return Command::SUCCESS;
  }

  /**
   * @param Repository<*> $repository
   */
  protected function useStorageFolder(
    Repository $repository,
    int $storagePid,
  ): void {
    // Without configuration, every query of the repository searches page 0
    $querySettings = GeneralUtility::makeInstance(QuerySettingsInterface::class);
    $querySettings->setStoragePageIds([$storagePid]);
    $repository->setDefaultQuerySettings($querySettings);
  }
}
