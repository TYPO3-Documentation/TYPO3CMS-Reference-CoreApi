<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionRouting\Controller;

use MyVendor\MyExtensionRouting\Domain\Repository\ConferenceRepository;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Pagination\SimplePagination;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use TYPO3\CMS\Extbase\Pagination\QueryResultPaginator;

class ArchiveController extends ActionController
{
  public function __construct(
    protected readonly ConferenceRepository $conferenceRepository,
  ) {}

  /**
   * Without a month, the list shows the conferences of the whole year.
   */
  public function listAction(
    int $year = 2025,
    ?int $month = null,
    int $currentPage = 1,
  ): ResponseInterface {
    $start = (new \DateTimeImmutable())
      ->setDate($year, $month ?? 1, 1)
      ->setTime(0, 0);
    $end = $start->modify($month === null ? '+1 year' : '+1 month');
    $conferences = $this->conferenceRepository->findBetween($start, $end);
    $paginator = new QueryResultPaginator($conferences, $currentPage, 10);

    $this->view->assignMultiple([
      'year' => $year,
      'month' => $month,
      'paginator' => $paginator,
      'pagination' => new SimplePagination($paginator),
    ]);
    return $this->htmlResponse();
  }
}
