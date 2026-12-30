<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionView\Controller;

use MyVendor\MyExtensionView\Domain\Model\Conference;
use MyVendor\MyExtensionView\Domain\Repository\ConferenceRepository;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\View\ViewInterface;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

class ConferenceController extends ActionController
{
  public function __construct(
    protected readonly ConferenceRepository $conferenceRepository,
  ) {}

  protected function initializeView(ViewInterface $view): void
  {
    $site = $this->request->getAttribute('site');
    if ($site instanceof Site) {
      $view->assign('siteSettings', $site->getSettings()->getAll());
    }
  }

  public function listAction(): ResponseInterface
  {
    $this->view->assign('conferences', $this->conferenceRepository->findAll());
    $this->view->assign('title', 'Upcoming conferences');
    return $this->htmlResponse();
  }

  public function showAction(Conference $conference): ResponseInterface
  {
    $this->view->assignMultiple([
      'conference' => $conference,
      'speakers' => $conference->getSpeakers(),
    ]);
    return $this->htmlResponse();
  }

  public function compactAction(): ResponseInterface
  {
    $this->view->assign('conferences', $this->conferenceRepository->findAll());
    return $this->htmlResponse(
      $this->view->render('Conference/CustomList'),
    );
  }
}
