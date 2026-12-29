<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionDto\Controller;

use MyVendor\MyExtensionDto\Domain\Model\Dto\MeasurementsDto;
use MyVendor\MyExtensionDto\Domain\Model\Measurements;
use MyVendor\MyExtensionDto\Domain\Repository\MeasurementsRepository;
use MyVendor\MyExtensionDto\Service\BmiCalculatorService;
use MyVendor\MyExtensionDto\Service\UserSessionService;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

class CalculatorController extends ActionController
{
  public function __construct(
    protected readonly BmiCalculatorService $bmiCalculatorService,
    protected readonly MeasurementsRepository $measurementsRepository,
    protected readonly UserSessionService $userSessionService,
  ) {}

  public function formAction(): ResponseInterface
  {
    $defaultValues = $this->userSessionService->loadFromSession($this->request)
      ?? new MeasurementsDto(1.73, 73);
    $this->view->assign('defaultValues', $defaultValues);
    return $this->htmlResponse();
  }

  public function resultAction(MeasurementsDto $measurements): ResponseInterface
  {
    $this->view->assign('measurements', $measurements);
    $this->view->assign(
      'result',
      $this->bmiCalculatorService->calculate($measurements),
    );
    $this->measurementsRepository->add(
      Measurements::fromMeasurementsDto($measurements),
    );
    $this->userSessionService->storeIntoSession($this->request, $measurements);
    return $this->htmlResponse();
  }

  #[\Override]
  protected function getErrorFlashMessage(): bool|string
  {
    return 'Check your measurements.';
  }
}
