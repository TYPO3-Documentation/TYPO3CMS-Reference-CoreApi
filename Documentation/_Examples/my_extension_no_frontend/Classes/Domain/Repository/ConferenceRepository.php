<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionNoFrontend\Domain\Repository;

use MyVendor\MyExtensionNoFrontend\Domain\Model\Conference;
use TYPO3\CMS\Core\Context\LanguageAspect;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;
use TYPO3\CMS\Extbase\Persistence\QueryResultInterface;
use TYPO3\CMS\Extbase\Persistence\Repository;

/**
 * @extends Repository<Conference>
 */
class ConferenceRepository extends Repository
{
  /**
   * @param array<int> $storagePageIds
   * @return QueryResultInterface<int, Conference>
   */
  public function findPublishedBefore(
    \DateTimeImmutable $date,
    array $storagePageIds,
  ): QueryResultInterface {
    $query = $this->createQuery();
    $query->getQuerySettings()->setStoragePageIds($storagePageIds);
    $query->matching(
      $query->logicalAnd(
        $query->equals('published', true),
        $query->lessThan('conferenceDate', $date),
      ),
    );
    return $query->execute();
  }

  /**
   * @param array<int> $storagePageIds
   * @return QueryResultInterface<int, Conference>
   */
  public function findPublishedForApi(
    array $storagePageIds,
    LanguageAspect $languageAspect,
  ): QueryResultInterface {
    $query = $this->createQuery();
    $query->getQuerySettings()
      ->setStoragePageIds($storagePageIds)
      ->setLanguageAspect($languageAspect);
    $query->matching($query->equals('published', true));
    $query->setOrderings([
      'conferenceDate' => QueryInterface::ORDER_ASCENDING,
    ]);
    return $query->execute();
  }
}
