<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionRouting\Controller;

use MyVendor\MyExtensionRouting\Domain\Model\Conference;
use MyVendor\MyExtensionRouting\Domain\Repository\ConferenceRepository;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Pagination\SimplePagination;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use TYPO3\CMS\Extbase\Pagination\QueryResultPaginator;

class ConferenceController extends ActionController
{
  public function __construct(
    protected readonly ConferenceRepository $conferenceRepository,
  ) {}

  public function listAction(
    int $currentPage = 1,
    int $status = 0,
  ): ResponseInterface {
    $conferences = $status === 0
      ? $this->conferenceRepository->findAll()
      : $this->conferenceRepository->findBy(['status' => $status]);
    $paginator = new QueryResultPaginator($conferences, $currentPage, 10);

    $this->view->assignMultiple([
      'paginator' => $paginator,
      'pagination' => new SimplePagination($paginator),
    ]);
    return $this->htmlResponse();
  }

  public function showAction(?Conference $conference = null): ResponseInterface
  {
    if ($conference === null) {
      return $this->redirect('list');
    }

    $shareUri = $this->uriBuilder
      ->reset()
      ->setCreateAbsoluteUri(true)
      ->uriFor('show', ['conference' => $conference]);

    $this->view->assignMultiple([
      'conference' => $conference,
      'shareUri' => $shareUri,
    ]);
    return $this->htmlResponse();
  }

  public function nextAction(): ResponseInterface
  {
    $conference = $this->conferenceRepository->findOneBy(['status' => 1]);
    if ($conference === null) {
      return $this->redirect('list');
    }

    $this->uriBuilder->reset();
    $detailPageUid = (int)($this->settings['detailPageUid'] ?? 0);
    if ($detailPageUid > 0) {
      $this->uriBuilder->setTargetPageUid($detailPageUid);
    }

    return $this->redirectToUri(
      $this->uriBuilder->uriFor('show', ['conference' => $conference]),
    );
  }
}
