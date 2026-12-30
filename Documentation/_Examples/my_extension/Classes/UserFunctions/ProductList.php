<?php

declare(strict_types=1);

namespace MyVendor\MyExtension\UserFunctions;

use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Core\Attribute\AsAllowedCallable;
use TYPO3\CMS\Core\MetaTag\MetaTagManagerRegistry;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;

#[Autoconfigure(public: true)]
final readonly class ProductList
{
  public function __construct(
    private MetaTagManagerRegistry $metaTagManagerRegistry,
  ) {}

  /**
   * @param array<string, mixed> $configuration
   */
  #[AsAllowedCallable]
  public function render(
    string $content,
    array $configuration,
    ServerRequestInterface $request,
  ): string {
    $category = (int)($request->getQueryParams()['category'] ?? 0);
    if ($category > 0) {
      $this->metaTagManagerRegistry
        ->getManagerForProperty('canonical')
        ->addProperty('canonical', $this->urlOfCategory($request, $category));
    }

    return '<p>The list of products</p>';
  }

  private function urlOfCategory(
    ServerRequestInterface $request,
    int $category,
  ): string {
    $contentObject = $request->getAttribute('currentContentObject');
    assert($contentObject instanceof ContentObjectRenderer);

    return $contentObject->createUrl([
      'parameter' => 't3://page?uid=current',
      'additionalParams' => '&category=' . $category,
      'forceAbsoluteUrl' => true,
    ]);
  }
}
