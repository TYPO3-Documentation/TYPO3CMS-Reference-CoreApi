<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionRouting\Domain\Repository;

use MyVendor\MyExtensionRouting\Domain\Model\Conference;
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
  public function findBetween(
    \DateTimeImmutable $start,
    \DateTimeImmutable $end,
  ): QueryResultInterface {
    $query = $this->createQuery();
    $query->matching(
      $query->logicalAnd(
        $query->greaterThanOrEqual('conferenceDate', $start),
        $query->lessThan('conferenceDate', $end),
      ),
    );
    return $query->execute();
  }
}
