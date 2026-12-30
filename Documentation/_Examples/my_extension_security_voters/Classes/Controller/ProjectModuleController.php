<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionSecurityVoters\Controller;

use MyVendor\MyExtensionSecurityVoters\Service\ModuleLinkService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;

#[AsController]
final readonly class ProjectModuleController
{
  public function __construct(
    private ModuleTemplateFactory $moduleTemplateFactory,
    private ModuleLinkService $moduleLinkService,
  ) {}

  public function handleRequest(
    ServerRequestInterface $request,
  ): ResponseInterface {
    $view = $this->moduleTemplateFactory->create($request);
    $view->assignMultiple([
      'canOpenPageModule' => $this->moduleLinkService->canOpenPageModule(),
      'isAdministrator' => $this->moduleLinkService->isAdministrator(),
    ]);

    return $view->renderResponse('Projects');
  }
}
