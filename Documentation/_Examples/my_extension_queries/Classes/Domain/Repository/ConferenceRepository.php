<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionQueries\Domain\Repository;

use MyVendor\MyExtensionQueries\Domain\Model\Conference;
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
    'uid' => QueryInterface::ORDER_ASCENDING,
  ];

  /**
   * @return QueryResultInterface<int, Conference>
   */
  public function findPublished(): QueryResultInterface
  {
    $query = $this->createQuery();
    $query->matching(
      $query->equals('published', true),
    );
    return $query->execute();
  }

  /**
   * @return QueryResultInterface<int, Conference>
   */
  public function findUpcomingPublished(): QueryResultInterface
  {
    $today = new \DateTimeImmutable('today');
    $query = $this->createQuery();
    $query->matching(
      $query->logicalAnd(
        $query->equals('published', true),
        $query->greaterThanOrEqual('conferenceDate', $today),
      ),
    );
    return $query->execute();
  }

  /**
   * @return QueryResultInterface<int, Conference>
   */
  public function findSlice(int $limit, int $offset = 0): QueryResultInterface
  {
    $query = $this->createQuery();
    $query->setLimit($limit);
    $query->setOffset($offset);
    return $query->execute();
  }

  /**
   * @return QueryResultInterface<int, Conference>
   */
  public function findAllAcrossPages(): QueryResultInterface
  {
    $query = $this->createQuery();
    $query->getQuerySettings()->setRespectStoragePage(false);
    return $query->execute();
  }
}
