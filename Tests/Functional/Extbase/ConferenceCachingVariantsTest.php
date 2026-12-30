<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Mvc\Exception\InvalidActionNameException;
use TYPO3\CMS\Extbase\Persistence\Generic\PersistenceManager;
use TYPO3\CMS\Frontend\Page\CacheHashCalculator;

/**
 * Checks the statements about caching that the plugins of the example
 * extension do not show.
 */
final class ConferenceCachingVariantsTest extends ConferenceCachingTestCase
{
  /**
   * @return \Generator<string, array{string, int, bool}>
   */
  public static function actions(): \Generator
  {
    yield 'cacheable' => ['cached', 200, true];
    yield 'non-cacheable' => ['uncached', 200, false];
    yield 'forwards to a non-cacheable action' => ['forwarding', 200, true];
    yield 'redirects' => ['redirecting', 303, false];
    yield 'responds with an error' => ['failing', 404, false];
  }

  #[DataProvider('actions')]
  #[Test]
  public function firstActionDecidesAboutCaching(
    string $action,
    int $status,
    bool $cached,
  ): void {
    $results = [];
    foreach ([1, 2] as $visit) {
      $response = $this->request($this->path($action));
      self::assertSame($status, $response->getStatusCode());
      $results[$visit] = $response->getHeaderLine('Location')
        . $response->getBody();
    }

    self::assertSame($cached, $results[1] === $results[2]);
  }

  #[Test]
  public function fourthArgumentDoesNotRegisterAnAction(): void
  {
    $this->expectException(InvalidActionNameException::class);
    $this->request($this->path('notRegistered'));
  }

  #[Test]
  public function customQueryWithoutTagMissesANewConference(): void
  {
    $path = $this->path('latestWithoutTag');
    $before = $this->open($path);
    self::assertStringContainsString('Gamma Days, Beta Camp', $before);

    $this->addWithExtbase('New conference');
    self::assertSame($before, $this->open($path));

    $this->renameWithExtbase(3, 'Renamed');
    self::assertStringContainsString(
      'New conference, Renamed',
      $this->open($path),
    );
  }

  #[Test]
  public function findByShowsANewConference(): void
  {
    $path = $this->path('withoutLocation');
    self::assertStringNotContainsString('New', $this->open($path));

    $this->addWithExtbase('New conference');

    self::assertStringContainsString(
      'Gamma Days, New conference',
      $this->open($path),
    );
  }

  #[Test]
  public function removedTagIsMissingInThePageCache(): void
  {
    $path = $this->path('withoutTagOfFirst');
    $this->open($path);
    $tags = $this->getConnectionPool()
      ->getConnectionForTable('cache_pages_tags')
      ->select(['tag'], 'cache_pages_tags')
      ->fetchFirstColumn();

    self::assertNotContains(self::CONFERENCES . '_1', $tags);
    self::assertContains(self::CONFERENCES . '_2', $tags);
  }

  /**
   * @return \Generator<string, array{string, list<string>}>
   */
  public static function writes(): \Generator
  {
    $always = ['_pid_2', '', 'pageId_2'];
    yield 'add' => ['add', $always];
    yield 'update' => ['update', ['_1', ...$always]];
    yield 'remove' => ['remove', ['_1', ...$always]];
    yield 'direct query' => ['direct', []];
  }

  /**
   * @param list<string> $expected
   */
  #[DataProvider('writes')]
  #[Test]
  public function writingFlushesTagsInTheGroupPages(
    string $write,
    array $expected,
  ): void {
    $this->fillOwnCaches();

    match ($write) {
      'add' => $this->addWithExtbase('New conference'),
      'update' => $this->renameWithExtbase(1, 'Renamed'),
      'remove' => $this->removeWithExtbase(1),
      default => $this->changeDirectly(self::CONFERENCES, 1, 'Changed'),
    };

    self::assertSame($expected, $this->flushedTags('pages'));
    self::assertSame([], $this->flushedTags('default'));
  }

  #[Test]
  public function clearCacheCmdAddsATagOfAPage(): void
  {
    $this->changeDirectly('pages', 2, 'TCEMAIN.clearCacheCmd = 3', 'TSconfig');
    $this->fillOwnCaches();

    $this->renameWithExtbase(1, 'Renamed');

    self::assertContains('pageId_3', $this->flushedTags('pages'));
  }

  #[Test]
  public function clearingCanBeSwitchedOff(): void
  {
    file_put_contents(
      $this->instancePath . '/typo3conf/sites/main/setup.typoscript',
      "\nconfig.tx_extbase.persistence.enableAutomaticCacheClearing = 0",
      FILE_APPEND,
    );
    $before = $this->texts($this->open('/'), '//li');

    $this->submit(
      $this->link('/', 'Add a conference'),
      ['title' => 'New conference'],
    );

    self::assertSame($before, $this->texts($this->open('/'), '//li'));
  }

  private function path(string $action): string
  {
    $query = http_build_query(['tx_cachingvariants_variants' => [
      'action' => $action,
      'controller' => 'Variants',
    ]]);
    $hash = $this->get(CacheHashCalculator::class)
      ->generateForParameters($query . '&id=6');

    return '/variants?' . $query . '&cHash=' . $hash;
  }

  private function removeWithExtbase(int $uid): void
  {
    $persistenceManager = GeneralUtility::makeInstance(PersistenceManager::class);
    $persistenceManager->remove($this->findConference($uid));
    $persistenceManager->persistAll();
    $this->flushLikeAPlugin();
  }

  private function fillOwnCaches(): void
  {
    foreach (['pages', 'default'] as $group) {
      foreach ($this->tags() as $name => $tag) {
        $this->get(CacheManager::class)
          ->getCache('caching_variants_' . $group)
          ->set('entry' . $name, 'content', [$tag]);
      }
    }
  }

  /**
   * @return list<string>
   */
  private function flushedTags(string $group): array
  {
    $flushed = [];
    foreach ($this->tags() as $name => $tag) {
      $cache = $this->get(CacheManager::class)
        ->getCache('caching_variants_' . $group);
      if (!$cache->has('entry' . $name)) {
        $flushed[] = $name;
      }
    }

    return $flushed;
  }

  /**
   * @return array<string, string>
   */
  private function tags(): array
  {
    return [
      '_1' => self::CONFERENCES . '_1',
      '_pid_2' => self::CONFERENCES . '_pid_2',
      '' => self::CONFERENCES,
      'pageId_2' => 'pageId_2',
      'pageId_3' => 'pageId_3',
    ];
  }
}
