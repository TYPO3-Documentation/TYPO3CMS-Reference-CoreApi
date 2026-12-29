<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionBackendModule\Domain\Repository;

use MyVendor\MyExtensionBackendModule\Domain\Model\Conference;
use MyVendor\MyExtensionBackendModule\Domain\Model\ConferenceDemand;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;
use TYPO3\CMS\Extbase\Persistence\QueryResultInterface;
use TYPO3\CMS\Extbase\Persistence\Repository;

/**
 * @extends Repository<Conference>
 */
class ConferenceRepository extends Repository
{
  /** @return QueryResultInterface<int, Conference> */
  public function findDemanded(ConferenceDemand $demand): QueryResultInterface
  {
    $query = $this->createQuery();
    $constraints = [];

    if ($demand->searchWord !== '') {
      $pattern = '%' . $demand->searchWord . '%';
      $constraints[] = $query->logicalOr(
        $query->like('title', $pattern),
        $query->like('description', $pattern),
      );
    }
    if ($demand->status === ConferenceDemand::STATUS_PUBLISHED) {
      $constraints[] = $query->equals('published', true);
    }
    if ($demand->status === ConferenceDemand::STATUS_UNPUBLISHED) {
      $constraints[] = $query->equals('published', false);
    }

    if ($constraints !== []) {
      $query->matching($query->logicalAnd(...$constraints));
    }
    $query->setOrderings(['title' => QueryInterface::ORDER_ASCENDING]);

    return $query->execute();
  }
}
