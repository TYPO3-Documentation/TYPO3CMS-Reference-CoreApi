<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionCaching\Domain\Repository;

use MyVendor\MyExtensionCaching\Domain\Dto\ConferenceDemand;
use MyVendor\MyExtensionCaching\Domain\Model\Conference;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;
use TYPO3\CMS\Extbase\Persistence\QueryResultInterface;
use TYPO3\CMS\Extbase\Persistence\Repository;

/**
 * @extends Repository<Conference>
 */
class ConferenceRepository extends Repository
{
  /**
   * @return QueryResultInterface<int, Conference>
   */
  public function findLatest(int $limit): QueryResultInterface
  {
    $query = $this->createQuery();
    $query->setOrderings(['uid' => QueryInterface::ORDER_DESCENDING]);
    $query->setLimit($limit);
    return $query->execute();
  }

  /**
   * @return QueryResultInterface<int, Conference>
   */
  public function findByDemand(ConferenceDemand $demand): QueryResultInterface
  {
    $query = $this->createQuery();
    if ($demand->getSearchWord() !== '') {
      $query->matching(
        $query->like('title', '%' . $demand->getSearchWord() . '%'),
      );
    }
    $query->setOrderings([
      'title' => $demand->isDescending()
        ? QueryInterface::ORDER_DESCENDING
        : QueryInterface::ORDER_ASCENDING,
    ]);
    return $query->execute();
  }

  /**
   * Returns neighboring conferences, starting at a random position.
   *
   * @return QueryResultInterface<int, Conference>
   */
  public function findRecommendations(int $limit): QueryResultInterface
  {
    $lastStart = max(0, $this->countAll() - $limit);
    $query = $this->createQuery();
    $query->setLimit($limit);
    $query->setOffset(random_int(0, $lastStart));
    return $query->execute();
  }
}
