<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use MyVendor\MyExtension\Domain\Model\Conference;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\SystemFields\AbstractRecord;
use T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\SystemFields\RecordWithColumns;
use T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\SystemFields\RecordWithIntersectionType;
use T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\SystemFields\RecordWithoutColumns;
use T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\SystemFields\RecordWithUnionType;
use T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\SystemFields\RecordWithUntypedField;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;
use TYPO3\CMS\Extbase\Persistence\Generic\Mapper\Exception\UnknownPropertyTypeException;
use TYPO3\CMS\Extbase\Persistence\Generic\PersistenceManager;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * TYPO3 v14 only reads tstamp, crdate, deleted, and sorting with a
 * definition in "columns". The branch 14.3 has its own version of this test.
 */
final class SystemFieldsTest extends FunctionalTestCase
{
  private const NOW = 1750000000;
  private const WITHOUT_COLUMNS = 'tx_systemfields_without_columns';
  private const WITH_COLUMNS = 'tx_systemfields_with_columns';

  /** The fields without a default definition in "columns" */
  private const CTRL_ONLY = [
    'tstamp' => 1741564800,
    'crdate' => 1741478400,
    'deleted' => 1,
    'sorting' => 256,
  ];

  protected array $testExtensionsToLoad = [
    'myvendor/my-extension',
    __DIR__ . '/Fixtures/SystemFields',
  ];

  protected function setUp(): void
  {
    parent::setUp();
    $GLOBALS['EXEC_TIME'] = self::NOW;
  }

  #[Test]
  public function exampleModelReadsTstampAndCrdate(): void
  {
    $table = 'tx_myextension_domain_model_conference';
    $this->insert($table, ['tstamp' => 1741564800, 'crdate' => 1741478400]);
    $conference = $this->load(Conference::class);

    self::assertSame(1741564800, $conference->getTstamp());
    self::assertSame(1741478400, $conference->getCrdate());
  }

  #[Test]
  public function fieldsAreReadWithoutColumnsDefinition(): void
  {
    $this->insert(self::WITHOUT_COLUMNS, self::CTRL_ONLY);
    $record = $this->load(RecordWithoutColumns::class);

    self::assertSame(1741564800, $record->tstamp);
    self::assertSame(1741478400, $record->crdate);
    self::assertTrue($record->deleted);
    self::assertSame(256, $record->sorting);
  }

  #[Test]
  public function changedFieldsAreNotWrittenWithoutColumnsDefinition(): void
  {
    $this->insert(
      self::WITHOUT_COLUMNS,
      ['deleted' => 0] + self::CTRL_ONLY,
    );
    $record = $this->load(RecordWithoutColumns::class);
    $this->changeSystemFields($record);
    $this->save($record);

    self::assertEquals(
      ['title' => 'Test', 'deleted' => 0] + self::CTRL_ONLY,
      $this->row(self::WITHOUT_COLUMNS),
    );

    $record->title = 'New title';
    $this->save($record);

    self::assertEquals(
      [
        'title' => 'New title',
        'deleted' => 0,
        'tstamp' => self::NOW,
      ] + self::CTRL_ONLY,
      $this->row(self::WITHOUT_COLUMNS),
    );
  }

  #[Test]
  public function changedFieldsAreWrittenWithColumnsDefinition(): void
  {
    $this->insert(self::WITH_COLUMNS, ['deleted' => 0] + self::CTRL_ONLY);
    $record = $this->load(RecordWithColumns::class);
    $this->changeSystemFields($record);
    $this->save($record);

    self::assertEquals(
      [
        'title' => 'Test',
        'tstamp' => self::NOW,
        'crdate' => 2,
        'deleted' => 1,
        'sorting' => 3,
      ],
      $this->row(self::WITH_COLUMNS),
    );
  }

  #[Test]
  public function extbaseSetsTheDatesOfANewRecord(): void
  {
    $record = new RecordWithoutColumns();
    $record->tstamp = 1;
    $record->crdate = 2;
    $row = $this->add($record, self::WITHOUT_COLUMNS);

    self::assertEquals(self::NOW, $row['tstamp']);
    self::assertEquals(self::NOW, $row['crdate']);
    self::assertSame(1, $record->tstamp);
    self::assertSame(2, $record->crdate);
  }

  #[Test]
  public function columnsDefinitionWritesTheCreationDateOfTheModel(): void
  {
    $record = new RecordWithColumns();
    $record->tstamp = 1;
    $record->crdate = 2;
    $row = $this->add($record, self::WITH_COLUMNS);

    self::assertEquals(self::NOW, $row['tstamp']);
    self::assertEquals(2, $row['crdate']);
  }

  #[Test]
  public function columnsDefinitionKeepsTheDateIfTheModelHasNone(): void
  {
    $row = $this->add(new RecordWithColumns(), self::WITH_COLUMNS);

    self::assertEquals(self::NOW, $row['tstamp']);
    self::assertEquals(self::NOW, $row['crdate']);
  }

  #[Test]
  public function objectKeepsTheOldDateUntilItIsLoadedAgain(): void
  {
    $this->insert(
      self::WITHOUT_COLUMNS,
      ['deleted' => 0] + self::CTRL_ONLY,
    );
    $record = $this->load(RecordWithoutColumns::class);
    $record->title = 'New title';
    $this->save($record);
    self::assertSame(1741564800, $record->tstamp);

    $this->get(PersistenceManager::class)->clearState();
    $record = $this->load(RecordWithoutColumns::class);
    self::assertSame(self::NOW, $record->tstamp);
  }

  #[Test]
  public function removeMarksTheRecordAsDeleted(): void
  {
    $this->insert(
      self::WITHOUT_COLUMNS,
      ['deleted' => 0] + self::CTRL_ONLY,
    );
    $manager = $this->get(PersistenceManager::class);
    $manager->remove($this->load(RecordWithoutColumns::class));
    $manager->persistAll();

    self::assertEquals(1, $this->row(self::WITHOUT_COLUMNS)['deleted']);
  }

  /**
   * @param class-string<AbstractEntity> $className
   */
  #[Test]
  #[DataProvider('modelsWithoutSingleType')]
  public function propertyWithoutSingleTypeThrows(string $className): void
  {
    $this->insert(self::WITHOUT_COLUMNS, self::CTRL_ONLY);

    $this->expectException(UnknownPropertyTypeException::class);
    $this->load($className);
  }

  /**
   * @return iterable<string, array{class-string<AbstractEntity>}>
   */
  public static function modelsWithoutSingleType(): iterable
  {
    yield 'untyped' => [RecordWithUntypedField::class];
    yield 'union' => [RecordWithUnionType::class];
    yield 'intersection' => [RecordWithIntersectionType::class];
  }

  /**
   * @param array<string, int|string> $fields
   */
  private function insert(string $table, array $fields): void
  {
    $this->getConnectionPool()
      ->getConnectionForTable($table)
      ->insert($table, ['uid' => 1, 'pid' => 0, 'title' => 'Test'] + $fields);
  }

  /**
   * Loads the first record, also if it is deleted.
   *
   * @template T of AbstractEntity
   * @param class-string<T> $className
   * @return T
   */
  private function load(string $className): AbstractEntity
  {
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

  private function changeSystemFields(AbstractRecord $record): void
  {
    $record->tstamp = 1;
    $record->crdate = 2;
    $record->deleted = true;
    $record->sorting = 3;
  }

  /**
   * @return array<string, mixed>
   */
  private function add(AbstractEntity $record, string $table): array
  {
    $manager = $this->get(PersistenceManager::class);
    $manager->add($record);
    $manager->persistAll();

    return $this->row($table);
  }

  private function save(AbstractEntity $record): void
  {
    $manager = $this->get(PersistenceManager::class);
    $manager->update($record);
    $manager->persistAll();
  }

  /**
   * @return array<string, mixed>
   */
  private function row(string $table): array
  {
    $query = $this->getConnectionPool()->getQueryBuilderForTable($table);
    $query->getRestrictions()->removeAll();
    $row = $query
      ->select('title', 'tstamp', 'crdate', 'deleted', 'sorting')
      ->from($table)
      ->where('uid = 1')
      ->executeQuery()
      ->fetchAssociative();
    self::assertIsArray($row);

    return $row;
  }
}
