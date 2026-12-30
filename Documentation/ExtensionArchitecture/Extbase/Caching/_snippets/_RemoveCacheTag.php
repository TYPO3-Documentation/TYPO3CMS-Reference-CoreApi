<?php

namespace MyVendor\MyExtension\Controller;

use MyVendor\MyExtension\Domain\Repository\ConferenceRepository;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Cache\CacheTag;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

class ConferenceController extends ActionController
{
  public function __construct(
    protected readonly ConferenceRepository $conferenceRepository,
  ) {}

  public function listAction(): ResponseInterface
  {
    // toArray() runs the query, which adds the tags
    $conferences = $this->conferenceRepository->findAll()->toArray();

    $cacheCollector = $this->request->getAttribute('frontend.cache.collector');
    $cacheCollector->removeCacheTags(
      new CacheTag('tx_myextension_domain_model_conference_5'),
    );

    $this->view->assign('conferences', $conferences);
    return $this->htmlResponse();
  }
}
