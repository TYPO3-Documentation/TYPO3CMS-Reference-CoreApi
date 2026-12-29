<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionBeyondHtml\Controller;

use MyVendor\MyExtensionBeyondHtml\Domain\Model\Conference;
use MyVendor\MyExtensionBeyondHtml\Domain\Repository\ConferenceRepository;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Pagination\SimplePagination;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use TYPO3\CMS\Extbase\Mvc\View\JsonView;
use TYPO3\CMS\Extbase\Pagination\QueryResultPaginator;

class ConferenceController extends ActionController
{
  public function __construct(
    protected readonly ConferenceRepository $conferenceRepository,
  ) {}

  public function listAction(int $currentPage = 1): ResponseInterface
  {
    $paginator = new QueryResultPaginator(
      $this->conferenceRepository->findFiltered(
        (string)($this->settings['region'] ?? ''),
        (bool)($this->settings['currentYearOnly'] ?? false),
      ),
      $currentPage,
      (int)($this->settings['itemsPerPage'] ?? 10),
    );
    $this->view->assignMultiple([
      'conferences' => $paginator->getPaginatedItems(),
      'pagination' => new SimplePagination($paginator),
    ]);

    return $this->htmlResponse();
  }

  public function showAction(Conference $conference): ResponseInterface
  {
    $this->view->assign('conference', $conference);
    return $this->htmlResponse();
  }

  protected function initializeUpcomingAction(): void
  {
    $this->defaultViewObjectName = JsonView::class;
  }

  public function upcomingAction(): ResponseInterface
  {
    $conferences = [];
    foreach ($this->conferenceRepository->findUpcoming() as $conference) {
      $conferences[] = [
        'uid' => $conference->getUid(),
        'title' => $conference->getTitle(),
        'conferenceDate' => $conference->getConferenceDate(),
      ];
    }
    $this->view->assignMultiple([
      'conferences' => $conferences,
      'total' => count($conferences),
    ]);
    assert($this->view instanceof JsonView);
    $this->view->setVariablesToRender(['conferences', 'total']);

    return $this->jsonResponse();
  }

  public function countAction(): ResponseInterface
  {
    return $this->jsonResponse(json_encode(
      ['count' => $this->conferenceRepository->countAll()],
      JSON_THROW_ON_ERROR,
    ));
  }
}
