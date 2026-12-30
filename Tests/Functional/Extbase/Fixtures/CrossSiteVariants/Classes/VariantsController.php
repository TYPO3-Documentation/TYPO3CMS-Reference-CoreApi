<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\CrossSiteVariants\Classes;

use MyVendor\MyExtensionCrossSite\Domain\Model\Conference;
use MyVendor\MyExtensionCrossSite\Domain\Repository\ConferenceRepository;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Context\LanguageAspect;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

class VariantsController extends ActionController
{
  public function __construct(
    private readonly ConferenceRepository $conferenceRepository,
  ) {}

  public function configuredPagesAction(): ResponseInterface
  {
    return $this->titles($this->conferenceRepository->findAll());
  }

  public function allPagesAction(): ResponseInterface
  {
    $query = $this->conferenceRepository->createQuery();
    $query->getQuerySettings()->setRespectStoragePage(false);

    return $this->titles($query->execute());
  }

  /**
   * The language of the storage site, but with a fallback of its own.
   */
  public function ownFallbackAction(): ResponseInterface
  {
    $italian = new LanguageAspect(2, 2, LanguageAspect::OVERLAYS_MIXED, [0]);

    return $this->titles(
      $this->conferenceRepository->findAllInStorage([2], $italian),
    );
  }

  public function createInFirstPageAction(): ResponseInterface
  {
    return $this->create(null);
  }

  public function createInNamedPageAction(): ResponseInterface
  {
    return $this->create(3);
  }

  /**
   * @param int<0, max>|null $pageId
   */
  private function create(?int $pageId): ResponseInterface
  {
    $conference = new Conference();
    $conference->setTitle('New');
    if ($pageId !== null) {
      $conference->setPid($pageId);
    }
    $this->conferenceRepository->add($conference);

    return $this->htmlResponse('created');
  }

  /**
   * @param iterable<Conference> $conferences
   */
  private function titles(iterable $conferences): ResponseInterface
  {
    $html = '';
    foreach ($conferences as $conference) {
      $html .= '<li>' . $conference->getTitle() . ': '
        . $conference->getLocation()?->getName() . '</li>';
    }

    return $this->htmlResponse('<ul>' . $html . '</ul>');
  }
}
