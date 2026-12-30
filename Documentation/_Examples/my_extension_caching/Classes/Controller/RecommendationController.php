<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionCaching\Controller;

use MyVendor\MyExtensionCaching\Domain\Repository\ConferenceRepository;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

class RecommendationController extends ActionController
{
  // All extensions share the runtime cache, so the identifier needs a prefix
  private const IDENTIFIER = 'my_extension_caching_recommendations';

  public function __construct(
    protected readonly ConferenceRepository $conferenceRepository,
    #[Autowire(service: 'cache.runtime')]
    protected readonly FrontendInterface $runtimeCache,
  ) {}

  public function listAction(): ResponseInterface
  {
    // The first box on the page picks the conferences, the second reuses them
    $html = $this->runtimeCache->get(self::IDENTIFIER);
    if ($html === false) {
      $this->view->assign(
        'conferences',
        $this->conferenceRepository->findRecommendations(3),
      );
      $html = $this->view->render();
      $this->runtimeCache->set(self::IDENTIFIER, $html);
    }

    return $this->htmlResponse($html);
  }
}
