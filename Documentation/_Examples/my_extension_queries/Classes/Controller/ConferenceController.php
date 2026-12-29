<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionQueries\Controller;

use MyVendor\MyExtensionQueries\Domain\Model\Conference;
use MyVendor\MyExtensionQueries\Domain\Repository\ConferenceRepository;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Pagination\SimplePagination;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use TYPO3\CMS\Extbase\Pagination\QueryResultPaginator;
use TYPO3\CMS\Extbase\Persistence\PersistenceManagerInterface;

class ConferenceController extends ActionController
{
  public function __construct(
    protected readonly ConferenceRepository $conferenceRepository,
    protected readonly PersistenceManagerInterface $persistenceManager,
  ) {}

  public function listAction(int $currentPage = 1): ResponseInterface
  {
    $conferences = $this->conferenceRepository->findAll();
    $paginator = new QueryResultPaginator($conferences, $currentPage, 10);
    $pagination = new SimplePagination($paginator);

    $this->view->assignMultiple([
      'paginator' => $paginator,
      'pagination' => $pagination,
    ]);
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

    // Force the write now: we need the new UID for the show action.
    $this->persistenceManager->persistAll();

    return $this->redirect('show', null, null, [
      'conference' => $conference->getUid(),
    ]);
  }

  /**
   * Without a conference, the form creates a new one.
   */
  public function editAction(?Conference $conference = null): ResponseInterface
  {
    $this->view->assign('conference', $conference);
    return $this->htmlResponse();
  }

  public function saveAction(Conference $conference): ResponseInterface
  {
    if ($this->persistenceManager->isNewObject($conference)) {
      $this->conferenceRepository->add($conference);
    } else {
      $this->conferenceRepository->update($conference);
    }

    return $this->redirect('list');
  }
}
