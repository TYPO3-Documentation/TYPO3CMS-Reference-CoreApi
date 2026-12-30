<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\CachingVariants\Classes;

use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Frontend\Event\ModifyCacheLifetimeForPageEvent;

/**
 * Records the lifetime the event receives, and replaces it when asked to.
 */
final class PageLifetimeListener
{
  public static ?int $received = null;
  public static ?int $replacement = null;

  #[AsEventListener]
  public function __invoke(ModifyCacheLifetimeForPageEvent $event): void
  {
    self::$received = $event->getCacheLifetime();
    if (self::$replacement !== null) {
      $event->setCacheLifetime(self::$replacement);
    }
  }
}
