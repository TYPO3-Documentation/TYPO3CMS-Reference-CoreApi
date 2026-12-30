<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\MiddlewareProbe\Classes;

use MyVendor\MyExtensionNoFrontend\Domain\Model\Conference;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\FrontendRestrictionContainer;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManagerInterface;
use TYPO3\CMS\Extbase\Persistence\PersistenceManagerInterface;

/**
 * Answers a request that names this class in the parameter "probe" with
 * everything a middleware at this position can use.
 */
abstract class AbstractProbe implements MiddlewareInterface
{
  public function __construct(
    private readonly PersistenceManagerInterface $persistenceManager,
    private readonly ConfigurationManagerInterface $configurationManager,
    private readonly Context $context,
    private readonly ConnectionPool $connectionPool,
  ) {}

  public function process(
    ServerRequestInterface $request,
    RequestHandlerInterface $handler,
  ): ResponseInterface {
    $name = basename(strtr(static::class, '\\', '/'));
    if (($request->getQueryParams()['probe'] ?? '') !== $name) {
      return $handler->handle($request);
    }

    $result = [
      'site' => get_debug_type($request->getAttribute('site')),
      'language' => get_debug_type($request->getAttribute('language')),
      'typoScript' => $request->getAttribute('frontend.typoscript') !== null,
      'globalRequest' => isset($GLOBALS['TYPO3_REQUEST']),
      'contextLanguage' => $this->context
        ->getPropertyFromAspect('language', 'id'),
      'defaultStorage' => $this->titles(null),
      'folder' => $this->titles([2]),
      'databaseApi' => $this->titlesFromDatabaseApi(),
    ];
    $this->configurationManager->setRequest($request);
    $result['folderWithRequest'] = $this->titles([2]);

    return new JsonResponse($result);
  }

  /**
   * @return list<string>
   */
  private function titlesFromDatabaseApi(): array
  {
    $table = 'tx_myextensionnofrontend_domain_model_conference';
    $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
    $queryBuilder->setRestrictions(
      GeneralUtility::makeInstance(FrontendRestrictionContainer::class),
    );

    return array_map(strval(...), $queryBuilder
      ->select('title')
      ->from($table)
      ->where('pid = 2', 'sys_language_uid = 0')
      ->orderBy('uid')
      ->executeQuery()
      ->fetchFirstColumn());
  }

  /**
   * @param list<int>|null $storagePageIds
   * @return list<string>|string the titles, or the class of an exception
   */
  private function titles(?array $storagePageIds): array|string
  {
    $titles = [];
    try {
      $query = $this->persistenceManager
        ->createQueryForType(Conference::class);
      if ($storagePageIds !== null) {
        $query->getQuerySettings()->setStoragePageIds($storagePageIds);
      }
      foreach ($query->execute() as $conference) {
        $titles[] = $conference->getTitle();
      }
    } catch (\Exception $exception) {
      return $exception::class;
    }

    return $titles;
  }
}
