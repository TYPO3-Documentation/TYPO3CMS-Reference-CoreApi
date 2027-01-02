<?php

declare(strict_types=1);

namespace MyVendor\MyExtension\EventListener;

use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\SystemResource\Event\BeforeCacheBustingVersionIsAddedEvent;

#[AsEventListener(
  identifier: 'my-extension/content-hash-cache-busting-version',
)]
final readonly class ContentHashCacheBustingVersion
{
  public function __invoke(BeforeCacheBustingVersionIsAddedEvent $event): void
  {
    $hash = substr($event->resource->getHash(), 0, 12);
    $event->setVersion((string)hexdec($hash));
  }
}
