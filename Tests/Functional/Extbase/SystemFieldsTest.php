<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use MyVendor\MyExtension\Domain\Model\Conference;
use PHPUnit\Framework\Attributes\Test;
use T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\SystemFields\RecordWithColumns;
use T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\SystemFields\RecordWithoutColumns;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;
use TYPO3\CMS\Extbase\Persistence\Generic\PersistenceManager;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * TYPO3 v15 reads all system fields without a definition in "columns", so
 * these tests only apply to TYPO3 v14.
 */
final class SystemFieldsTest extends FunctionalTestCase
{
  /** The fields without a definition in "columns" */
  private const CTRL_ONLY = [
    'tstamp' => 1741564800,
    'crdate' => 1741478400,
    'deleted' => 1,
    'sorting' => 256,
  ];

  /** The fields that TYPO3 defines in "columns" itself */
  private const DEFINED_BY_CORE = [
    'hidden' => 1,
    'starttime' => 1741651200,
    'endtime' => 1744243200,
    'fe_group' => '-2',
    'editlock' => 1,
    'description' => 'Internal note',
  ];

  protected array $testExtensionsToLoad = [
    'myvendor/my-extension',
    __DIR__ . '/Fixtures/SystemFields',
  ];

  #[Test]
  public function exampleModelReadsTstampAndCrdate(): void
  {
    $conference = $this->load(
      Conference::class,
      'tx_myextension_domain_model_conference',
      ['tstamp' => 1741564800, 'crdate' => 1741478400],
    );

    self::assertSame(1741564800, $conference->getTstamp());
    self::assertSame(1741478400, $conference->getCrdate());
  }

  #[Test]
  public function fieldsWithoutColumnsDefinitionStayEmpty(): void
  {
    $record = $this->load(
      RecordWithoutColumns::class,
      'tx_systemfields_without_columns',
      self::CTRL_ONLY,
    );

    self::assertNull($record->_getProperty('tstamp'));
    self::assertNull($record->_getProperty('crdate'));
    self::assertNull($record->_getProperty('deleted'));
    self::assertNull($record->_getProperty('sorting'));
  }

  #[Test]
  public function passthroughDefinitionMakesTheFieldsReadable(): void
  {
    $record = $this->load(
      RecordWithColumns::class,
      'tx_systemfields_with_columns',
      self::CTRL_ONLY,
    );

    self::assertSame(1741564800, $record->_getProperty('tstamp'));
    self::assertSame(1741478400, $record->_getProperty('crdate'));
    self::assertTrue($record->_getProperty('deleted'));
    self::assertSame(256, $record->_getProperty('sorting'));
  }

  #[Test]
  public function coreDefinesTheOtherFieldsItself(): void
  {
    $record = $this->load(
      RecordWithoutColumns::class,
      'tx_systemfields_without_columns',
      self::DEFINED_BY_CORE,
    );

    self::assertTrue($record->_getProperty('hidden'));
    self::assertSame(1741651200, $record->_getProperty('starttime'));
    self::assertSame(1744243200, $record->_getProperty('endtime'));
    self::assertSame('-2', $record->_getProperty('feGroup'));
    self::assertTrue($record->_getProperty('editlock'));
    self::assertSame('Internal note', $record->_getProperty('description'));
  }

  /**
   * Inserts a record and loads it with Extbase, also if it is hidden or
   * deleted.
   *
   * @template T of AbstractEntity
   * @param class-string<T> $className
   * @param array<string, int|string> $fields
   * @return T
   */
  private function load(
    string $className,
    string $table,
    array $fields,
  ): AbstractEntity {
    $this->getConnectionPool()
      ->getConnectionForTable($table)
      ->insert($table, ['uid' => 1, 'pid' => 0, 'title' => 'Test'] + $fields);

    $query = $this->get(PersistenceManager::class)
      ->createQueryForType($className);
    $query->getQuerySettings()
      ->setRespectStoragePage(false)
      ->setIgnoreEnableFields(true)
      ->setIncludeDeleted(true);
    $record = $query->execute()->getFirst();
    self::assertInstanceOf($className, $record);

    return $record;
  }
}
