<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionBeyondHtml\Controller;

use MyVendor\MyExtensionBeyondHtml\Domain\Model\Conference;
use MyVendor\MyExtensionBeyondHtml\Domain\Repository\ConferenceRepository;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use TYPO3\CMS\Extbase\Mvc\View\JsonView;

class ConferenceSeatsController extends ActionController
{
  public function __construct(
    protected readonly ConferenceRepository $conferenceRepository,
  ) {}

  protected function initializeSeatsAction(): void
  {
    $this->defaultViewObjectName = JsonView::class;
  }

  public function seatsAction(): ResponseInterface
  {
    $seats = [];
    foreach ($this->conferenceRepository->findUpcoming() as $conference) {
      $seats[] = [
        'uid' => $conference->getUid(),
        'seatsLeft' => $conference->getSeatsLeft(),
      ];
    }
    $this->view->assign('seats', $seats);
    assert($this->view instanceof JsonView);
    $this->view->setVariablesToRender(['seats']);

    return $this->jsonResponse();
  }

  public function conferenceAction(int $conference): ResponseInterface
  {
    $record = $this->conferenceRepository->findByUid($conference);
    if (!$record instanceof Conference) {
      return $this->jsonResponse(json_encode(
        ['error' => 'Conference not found'],
        JSON_THROW_ON_ERROR,
      ))->withStatus(404);
    }

    return $this->jsonResponse(json_encode(
      ['uid' => $record->getUid(), 'seatsLeft' => $record->getSeatsLeft()],
      JSON_THROW_ON_ERROR,
    ));
  }
}
