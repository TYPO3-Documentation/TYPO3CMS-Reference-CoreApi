<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionCaching\Service;

use TYPO3\CMS\Core\Cache\Flush\CacheFlushDemand;
use TYPO3\CMS\Core\Cache\Flush\CacheFlusher;
use TYPO3\CMS\Core\Database\ConnectionPool;

class ConferenceImportService
{
  private const TABLE = 'tx_myextensioncaching_domain_model_conference';

  public function __construct(
    protected readonly ConnectionPool $connectionPool,
    protected readonly CacheFlusher $cacheFlusher,
  ) {}

  /**
   * @param list<string> $titles
   */
  public function import(array $titles, int $pageId): void
  {
    $connection = $this->connectionPool->getConnectionForTable(self::TABLE);
    $demand = CacheFlushDemand::create();
    foreach ($titles as $title) {
      $connection->insert(self::TABLE, ['pid' => $pageId, 'title' => $title]);
      $uid = (int)$connection->lastInsertId();
      $demand = $demand->withRecord(self::TABLE, $uid);
    }

    // Flush once, after all records have been written
    $this->cacheFlusher->flush($demand);
  }
}
