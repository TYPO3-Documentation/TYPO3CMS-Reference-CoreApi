<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\CachingVariants\Classes;

use MyVendor\MyExtensionCaching\Domain\Model\Conference;
use MyVendor\MyExtensionCaching\Domain\Repository\ConferenceRepository;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Cache\CacheTag;
use TYPO3\CMS\Extbase\Http\ForwardResponse;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

/**
 * Each action returns a new value whenever TYPO3 runs it, so two equal
 * responses show that the second one came from the cache.
 */
class VariantsController extends ActionController
{
  public function __construct(
    private readonly ConferenceRepository $conferenceRepository,
  ) {}

  public function cachedAction(): ResponseInterface
  {
    return $this->htmlResponse(uniqid('cached '));
  }

  public function uncachedAction(): ResponseInterface
  {
    return $this->htmlResponse(uniqid('uncached '));
  }

  public function notRegisteredAction(): ResponseInterface
  {
    return $this->htmlResponse(uniqid('not registered '));
  }

  public function forwardingAction(): ResponseInterface
  {
    return new ForwardResponse('uncached');
  }

  public function redirectingAction(): ResponseInterface
  {
    return $this->redirectToUri(uniqid('https://www.example.org/'));
  }

  public function failingAction(): ResponseInterface
  {
    return $this->htmlResponse(uniqid('failing '))->withStatus(404);
  }

  public function latestWithoutTagAction(): ResponseInterface
  {
    return $this->titles($this->conferenceRepository->findLatest(3));
  }

  public function withoutLocationAction(): ResponseInterface
  {
    return $this->titles(
      $this->conferenceRepository->findBy(['location' => 0]),
    );
  }

  public function withoutTagOfFirstAction(): ResponseInterface
  {
    // Extbase adds the tags when it runs the query, so read the records first
    $response = $this->titles($this->conferenceRepository->findAll());
    $this->request->getAttribute('frontend.cache.collector')->removeCacheTags(
      new CacheTag('tx_myextensioncaching_domain_model_conference_1'),
    );

    return $response;
  }

  /**
   * @param iterable<Conference> $conferences
   */
  private function titles(iterable $conferences): ResponseInterface
  {
    $titles = [];
    foreach ($conferences as $conference) {
      $titles[] = $conference->getTitle();
    }

    return $this->htmlResponse(implode(', ', $titles));
  }
}
