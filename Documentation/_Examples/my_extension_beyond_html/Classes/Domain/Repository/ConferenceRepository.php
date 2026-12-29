<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionBeyondHtml\Domain\Repository;

use MyVendor\MyExtensionBeyondHtml\Domain\Model\Conference;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;
use TYPO3\CMS\Extbase\Persistence\QueryResultInterface;
use TYPO3\CMS\Extbase\Persistence\Repository;

/**
 * @extends Repository<Conference>
 */
class ConferenceRepository extends Repository
{
  protected $defaultOrderings = [
    'conferenceDate' => QueryInterface::ORDER_ASCENDING,
  ];

  /**
   * @return QueryResultInterface<int, Conference>
   */
  public function findFiltered(
    string $region,
    bool $currentYearOnly,
  ): QueryResultInterface {
    $query = $this->createQuery();
    $constraints = [];
    if ($region !== '') {
      $constraints[] = $query->equals('region', $region);
    }
    if ($currentYearOnly) {
      $constraints[] = $query->greaterThanOrEqual(
        'conferenceDate',
        new \DateTime('first day of January this year midnight'),
      );
      $constraints[] = $query->lessThan(
        'conferenceDate',
        new \DateTime('first day of January next year midnight'),
      );
    }
    if ($constraints !== []) {
      $query->matching($query->logicalAnd(...$constraints));
    }

    return $query->execute();
  }

  /**
   * @return QueryResultInterface<int, Conference>
   */
  public function findUpcoming(): QueryResultInterface
  {
    $query = $this->createQuery();
    $query->matching(
      $query->greaterThanOrEqual('conferenceDate', new \DateTime('today')),
    );

    return $query->execute();
  }

  /**
   * @param int[] $storagePageIds
   * @return QueryResultInterface<int, Conference>
   */
  public function findUpcomingInFolders(
    array $storagePageIds,
  ): QueryResultInterface {
    $query = $this->createQuery();
    $query->getQuerySettings()->setStoragePageIds($storagePageIds);
    $query->matching(
      $query->greaterThanOrEqual('conferenceDate', new \DateTime('today')),
    );

    return $query->execute();
  }
}
