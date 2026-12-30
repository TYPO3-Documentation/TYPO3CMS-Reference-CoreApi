<?php

declare(strict_types=1);

namespace MyVendor\MyExtension\Controller;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Context\PageContext;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;

final readonly class ConferenceController
{
  public function __construct(
    private ModuleTemplateFactory $moduleTemplateFactory,
  ) {}

  public function handleRequest(
    ServerRequestInterface $request,
  ): ResponseInterface {
    $view = $this->moduleTemplateFactory->create($request);
    $pageContext = $request->getAttribute('pageContext');

    if (
      !$pageContext instanceof PageContext
      || !$pageContext->isAccessible()
    ) {
      return $view->renderResponse('Conference/NoPage');
    }

    $view->assignMultiple([
      'pageId' => $pageContext->pageId,
      'pageTitle' => $pageContext->getPageTitle(),
      // Page TSconfig below mod.my_extension_conference
      'settings' => $pageContext->getModuleTsConfig('my_extension_conference'),
    ]);

    return $view->renderResponse('Conference/Index');
  }
}
