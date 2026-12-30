<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionCaching\Controller;

use MyVendor\MyExtensionCaching\Domain\Dto\ConferenceDemand;
use MyVendor\MyExtensionCaching\Domain\Model\Conference;
use MyVendor\MyExtensionCaching\Domain\Repository\ConferenceRepository;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

class ConferenceSearchController extends ActionController
{
  private const TABLE = 'tx_myextensioncaching_domain_model_conference';

  // How long may a new conference stay invisible? Here: one day
  private const LIST_SECONDS = 24 * 60 * 60;

  // Flushed by its tag when the conference changes. Here: one year
  private const TEASER_SECONDS = 365 * 24 * 60 * 60;

  public function __construct(
    protected readonly ConferenceRepository $conferenceRepository,
    // Both caches are registered in ext_localconf.php in the group "pages"
    #[Autowire(service: 'cache.my_extension_caching_list')]
    protected readonly FrontendInterface $listCache,
    #[Autowire(service: 'cache.my_extension_caching_teaser')]
    protected readonly FrontendInterface $teaserCache,
  ) {}

  public function listAction(
    ?ConferenceDemand $demand = null,
  ): ResponseInterface {
    $demand ??= new ConferenceDemand();

    // Outer layer: the whole list. The identifier has to contain everything
    // that changes the result: every option of the demand, the language, and
    // the content element, because its settings and storage folder differ.
    $identifier = 'list_' . hash('xxh3', serialize([
      $demand->toArray(),
      $this->getLanguageId(),
      $this->request->getAttribute('currentContentObject')->data['uid'],
    ]));

    $html = $this->listCache->get($identifier);
    if ($html === false) {
      $conferences = $this->conferenceRepository->findByDemand($demand);
      $teasers = [];
      $tags = [];
      foreach ($conferences as $conference) {
        $teasers[] = $this->getTeaser($conference);
        $tags[] = self::TABLE . '_' . $conference->getUid();
      }
      $this->view->assignMultiple([
        'demand' => $demand,
        'teasers' => $teasers,
      ]);
      // Name the template: the view remembers the last one, the teaser
      $html = $this->view->render('List');
      // A change to one of these conferences flushes this list
      $this->listCache->set($identifier, $html, $tags, self::LIST_SECONDS);
    }

    return $this->htmlResponse($html);
  }

  /**
   * Inner layer: a teaser that did not change is reused in every list.
   */
  private function getTeaser(Conference $conference): string
  {
    $tag = self::TABLE . '_' . $conference->getUid();
    $identifier = $tag . '_' . $this->getLanguageId();
    $html = $this->teaserCache->get($identifier);
    if ($html === false) {
      $this->view->assign('conference', $conference);
      $html = $this->view->render('Teaser');
      $this->teaserCache->set($identifier, $html, [$tag], self::TEASER_SECONDS);
    }

    return $html;
  }

  private function getLanguageId(): int
  {
    return $this->request->getAttribute('language')->getLanguageId();
  }
}
