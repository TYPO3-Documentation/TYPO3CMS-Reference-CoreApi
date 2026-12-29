<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionValidation\Controller;

use MyVendor\MyExtensionValidation\Domain\Model\Conference;
use MyVendor\MyExtensionValidation\Domain\Repository\ConferenceRepository;
use MyVendor\MyExtensionValidation\Validation\Validator\ConferenceDateValidator;
use MyVendor\MyExtensionValidation\Validation\Validator\ConferenceSpeakerValidator;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Extbase\Attribute\Validate;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use TYPO3\CMS\Extbase\Property\TypeConverter\DateTimeConverter;

class ConferenceController extends ActionController
{
  public function __construct(
    protected readonly ConferenceRepository $conferenceRepository,
  ) {}

  public function listAction(): ResponseInterface
  {
    $this->view->assign('conferences', $this->conferenceRepository->findAll());
    return $this->htmlResponse();
  }

  public function newAction(): ResponseInterface
  {
    $this->view->assign('conference', new Conference());
    return $this->htmlResponse();
  }

  protected function initializeCreateAction(): void
  {
    // The format in which <input type="date"> sends its value
    $configuration = $this->arguments
      ->getArgument('conference')
      ->getPropertyMappingConfiguration();
    foreach (['startDate', 'endDate'] as $property) {
      $configuration->forProperty($property)->setTypeConverterOption(
        DateTimeConverter::class,
        DateTimeConverter::CONFIGURATION_DATE_FORMAT,
        '!Y-m-d',
      );
    }
  }

  public function createAction(
    #[Validate(ConferenceDateValidator::class)]
    #[Validate(ConferenceSpeakerValidator::class)]
    Conference $conference,
  ): ResponseInterface {
    $this->conferenceRepository->add($conference);
    return $this->redirect('list');
  }
}
