<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use PHPUnit\Framework\Attributes\Test;
use T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\CachingVariants\Classes\PageLifetimeListener;

/**
 * Checks what decides how long a page with a plugin stays in the cache.
 */
final class ConferenceCacheLifetimeTest extends ConferenceCachingTestCase
{
  private const YEAR = 365 * 24 * 60 * 60;

  protected function tearDown(): void
  {
    PageLifetimeListener::$received = null;
    PageLifetimeListener::$replacement = null;
    parent::tearDown();
  }

  #[Test]
  public function endOfAConferenceLimitsTheLifetime(): void
  {
    $this->changeDirectly(self::CONFERENCES, 1, time() + 9000, 'endtime');
    PageLifetimeListener::$replacement = 100000;
    $this->open('/');

    self::assertSame(self::YEAR, PageLifetimeListener::$received);
    $this->assertLifetime(9000);
  }

  #[Test]
  public function startOfAFutureConferenceDoesNotLimitTheLifetime(): void
  {
    $this->changeDirectly(self::CONFERENCES, 1, time() + 9000, 'starttime');
    $this->open('/');

    $this->assertLifetime(self::YEAR);
  }

  #[Test]
  public function configCacheConsidersTheStartOfAFutureConference(): void
  {
    file_put_contents(
      $this->instancePath . '/typo3conf/sites/main/setup.typoscript',
      "\nconfig.cache.all = " . self::CONFERENCES . ':2',
      FILE_APPEND,
    );
    $this->changeDirectly(self::CONFERENCES, 1, time() + 9000, 'starttime');
    $this->open('/');

    $this->assertLifetime(9000);
  }

  #[Test]
  public function eventShortensTheLifetime(): void
  {
    PageLifetimeListener::$replacement = 5000;
    $this->open('/');

    $this->assertLifetime(5000);
  }

  #[Test]
  public function cacheTimeoutOfThePageWinsOverTypoScript(): void
  {
    file_put_contents(
      $this->instancePath . '/typo3conf/sites/main/setup.typoscript',
      "\nconfig.cache_period = 7000",
      FILE_APPEND,
    );
    $this->open('/');
    $this->assertLifetime(7000);

    $this->changeDirectly('pages', 3, 3600, 'cache_timeout');
    $this->open('/search');
    self::assertSame(3600, PageLifetimeListener::$received);
  }

  private function assertLifetime(int $expected): void
  {
    $expires = $this->getConnectionPool()
      ->getConnectionForTable('cache_pages')
      ->select(['expires'], 'cache_pages')
      ->fetchOne();

    self::assertEqualsWithDelta($expected, (int)$expires - time(), 60);
  }
}
