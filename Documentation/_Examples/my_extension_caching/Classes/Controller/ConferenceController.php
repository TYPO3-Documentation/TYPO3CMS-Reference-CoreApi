<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionCaching\Controller;

use MyVendor\MyExtensionCaching\Domain\Model\Conference;
use MyVendor\MyExtensionCaching\Domain\Repository\ConferenceRepository;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Cache\CacheTag;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

class ConferenceController extends ActionController
{
  public function __construct(
    protected readonly ConferenceRepository $conferenceRepository,
  ) {}

  public function listAction(): ResponseInterface
  {
    $this->view->assign(
      'conferences',
      $this->conferenceRepository->findAll(),
    );
    return $this->htmlResponse();
  }

  public function latestAction(): ResponseInterface
  {
    // A new conference has to appear here, but no tag of the conferences
    // shown so far stands for it. Depend on the whole table instead:
    $this->request->getAttribute('frontend.cache.collector')->addCacheTags(
      new CacheTag('tx_myextensioncaching_domain_model_conference'),
    );

    $this->view->assign(
      'conferences',
      $this->conferenceRepository->findLatest(3),
    );
    return $this->htmlResponse();
  }

  public function showAction(Conference $conference): ResponseInterface
  {
    $this->view->assign('conference', $conference);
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
