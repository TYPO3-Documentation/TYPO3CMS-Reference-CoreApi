<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionCaching\Service;

use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Database\ConnectionPool;

class ConferenceImportService
{
  private const TABLE = 'tx_myextensioncaching_domain_model_conference';

  public function __construct(
    protected readonly ConnectionPool $connectionPool,
    protected readonly CacheManager $cacheManager,
  ) {}

  /**
   * @param list<string> $titles
   */
  public function import(array $titles, int $pageId): void
  {
    $connection = $this->connectionPool->getConnectionForTable(self::TABLE);
    // Lists that show all records of the table or of the storage page
    $tags = [self::TABLE, self::TABLE . '_pid_' . $pageId];
    foreach ($titles as $title) {
      $connection->insert(self::TABLE, ['pid' => $pageId, 'title' => $title]);
      $tags[] = self::TABLE . '_' . $connection->lastInsertId();
    }

    // Flush once, after all records have been written
    $this->cacheManager->flushCachesInGroupByTags('pages', $tags);
  }
}
