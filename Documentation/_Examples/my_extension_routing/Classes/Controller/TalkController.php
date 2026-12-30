<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionRouting\Controller;

use MyVendor\MyExtensionRouting\Domain\Model\Conference;
use MyVendor\MyExtensionRouting\Domain\Model\Talk;
use MyVendor\MyExtensionRouting\Domain\Repository\TalkRepository;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

class TalkController extends ActionController
{
  public function __construct(
    protected readonly TalkRepository $talkRepository,
  ) {}

  public function listAction(Conference $conference): ResponseInterface
  {
    $this->view->assignMultiple([
      'conference' => $conference,
      'talks' => $this->talkRepository->findBy(['conference' => $conference]),
    ]);
    return $this->htmlResponse();
  }

  public function showAction(
    Conference $conference,
    Talk $talk,
  ): ResponseInterface {
    $this->view->assignMultiple([
      'conference' => $conference,
      'talk' => $talk,
    ]);
    return $this->htmlResponse();
  }
}
