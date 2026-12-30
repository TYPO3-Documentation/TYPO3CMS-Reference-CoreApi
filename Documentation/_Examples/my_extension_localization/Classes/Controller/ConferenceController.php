<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionLocalization\Controller;

use MyVendor\MyExtensionLocalization\Domain\Model\Conference;
use MyVendor\MyExtensionLocalization\Domain\Repository\ConferenceRepository;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

class ConferenceController extends ActionController
{
  public function __construct(
    protected readonly ConferenceRepository $conferenceRepository,
    protected readonly Context $context,
  ) {}

  public function createAction(Conference $conference): ResponseInterface
  {
    $languageId = $this->context
      ->getPropertyFromAspect('language', 'contentId');
    $conference->setLanguageUid($languageId);

    $this->conferenceRepository->add($conference);

    return $this->redirect('list');
  }

  public function newAction(): ResponseInterface
  {
    return $this->htmlResponse();
  }

  public function listAction(): ResponseInterface
  {
    $this->view->assign('conferences', $this->conferenceRepository->findAll());
    return $this->htmlResponse();
  }
}
