<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionCrossSite\Controller;

use MyVendor\MyExtensionCrossSite\Domain\Model\Conference;
use MyVendor\MyExtensionCrossSite\Domain\Repository\ConferenceRepository;
use MyVendor\MyExtensionCrossSite\Service\SharedStorageResolver;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Context\LanguageAspectFactory;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

class ConferenceController extends ActionController
{
  public function __construct(
    protected readonly ConferenceRepository $conferenceRepository,
    protected readonly SharedStorageResolver $sharedStorageResolver,
  ) {}

  public function listAction(): ResponseInterface
  {
    $storageSite = $this->sharedStorageResolver->resolveStorageSite(
      $this->settings['storageSiteIdentifier'],
    );

    // The language the visitor is browsing, in the site being rendered.
    $currentLanguage = $this->request->getAttribute('language');

    $storageLanguage = $this->sharedStorageResolver->resolveStorageLanguage(
      $storageSite,
      $currentLanguage,
    );

    // The storage site does not offer the visitor's locale:
    // fall back to its default language.
    $storageLanguage ??= $storageSite->getDefaultLanguage();

    $conferences = $this->conferenceRepository->findAllInStorage(
      [(int)$this->settings['storagePageId']],
      LanguageAspectFactory::createFromSiteLanguage($storageLanguage),
    );

    $this->view->assign('conferences', $conferences);
    return $this->htmlResponse();
  }

  public function newAction(): ResponseInterface
  {
    return $this->htmlResponse();
  }

  public function createAction(Conference $conference): ResponseInterface
  {
    $this->conferenceRepository->add($conference);
    return $this->redirect('list');
  }
}
