<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use MyVendor\MyExtensionNoFrontend\Command\UnpublishPastConferencesCommand;
use MyVendor\MyExtensionNoFrontend\Domain\Model\Conference;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Console\Tester\CommandTester;
use T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\MiddlewareProbe\Classes\RootRecord;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManagerInterface;
use TYPO3\CMS\Extbase\Configuration\Exception\NoServerRequestGivenException;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;
use TYPO3\CMS\Extbase\Persistence\Generic\PersistenceManager;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Uses Extbase without a request, as a command does.
 */
final class ConferenceCommandTest extends FunctionalTestCase
{
  private const TABLE = 'tx_myextensionnofrontend_domain_model_conference';

  protected array $testExtensionsToLoad = [
    'myvendor/my-extension-no-frontend',
    __DIR__ . '/Fixtures/MiddlewareProbe',
  ];

  protected function setUp(): void
  {
    parent::setUp();
    $this->importCSVDataSet(__DIR__ . '/Fixtures/ConferenceNoFrontend.csv');
  }

  protected function tearDown(): void
  {
    unset($GLOBALS['TYPO3_REQUEST']);
    parent::tearDown();
  }

  /**
   * @return \Generator<string, array{array<string, string>, list<int>}>
   */
  public static function folders(): \Generator
  {
    yield 'folder' => [['storagePid' => '2'], [1, 7]];
    yield 'folder and subfolder' => [
      ['storagePid' => '2', '--depth' => '1'],
      [1, 2, 7],
    ];
    yield 'folder without conferences' => [['storagePid' => '1'], []];
  }

  /**
   * @param array<string, string> $input
   * @param list<int> $unpublished
   */
  #[DataProvider('folders')]
  #[Test]
  public function commandUnpublishesPastConferences(
    array $input,
    array $unpublished,
  ): void {
    $published = $this->publishedConferences();
    $command = new CommandTester(
      $this->get(UnpublishPastConferencesCommand::class),
    );

    self::assertSame(0, $command->execute($input));
    self::assertSame(
      count($unpublished) . " conferences unpublished.\n",
      $command->getDisplay(true),
    );
    self::assertSame(
      array_values(array_diff($published, $unpublished)),
      $this->publishedConferences(),
    );
  }

  #[Test]
  public function changesStayInMemoryWithoutPersistAll(): void
  {
    $persistenceManager = $this->get(PersistenceManager::class);
    $conference = new Conference();
    $conference->setTitle('New');
    $persistenceManager->add($conference);
    self::assertSame([], $this->pagesOfNewConferences());

    $persistenceManager->persistAll();
    self::assertSame([0], $this->pagesOfNewConferences());
  }

  #[Test]
  public function newConferenceIsStoredOnThePageItNames(): void
  {
    $conference = new Conference();
    $conference->setTitle('New');
    $conference->setPid(2);
    $persistenceManager = $this->get(PersistenceManager::class);
    $persistenceManager->add($conference);
    $persistenceManager->persistAll();

    self::assertSame([2], $this->pagesOfNewConferences());
  }

  #[Test]
  public function queriesSearchPageZeroOnly(): void
  {
    $query = $this->get(PersistenceManager::class)
      ->createQueryForType(Conference::class);

    self::assertSame([0], $query->getQuerySettings()->getStoragePageIds());
    self::assertSame([], $this->titles(Conference::class));
  }

  #[Test]
  public function queriesDoNotRestrictARootLevelTableToPages(): void
  {
    self::assertSame(
      ['At the root level', 'In a folder'],
      $this->titles(RootRecord::class),
    );
  }

  #[Test]
  public function queriesReturnVisibleRecordsOfTheDefaultLanguage(): void
  {
    self::assertSame(
      ['Past', 'Future', 'Members only', 'Unpublished'],
      $this->titles(Conference::class, [2]),
    );
  }

  #[Test]
  public function configurationCannotBeRead(): void
  {
    $this->expectException(NoServerRequestGivenException::class);
    $this->get(ConfigurationManagerInterface::class)->getConfiguration(
      ConfigurationManagerInterface::CONFIGURATION_TYPE_SETTINGS,
      'MyExtensionNoFrontend',
    );
  }

  #[Test]
  public function globalFrontendRequestBreaksQueries(): void
  {
    $this->setGlobalRequest(SystemEnvironmentBuilder::REQUESTTYPE_FE);

    $this->expectException(\RuntimeException::class);
    $this->titles(Conference::class, [2]);
  }

  #[Test]
  public function globalBackendRequestIncludesHiddenRecords(): void
  {
    $this->setGlobalRequest(SystemEnvironmentBuilder::REQUESTTYPE_BE);

    self::assertSame(
      [
        'Past',
        'Future',
        'Not started',
        'Ended',
        'Members only',
        'Unpublished',
        'Hidden',
      ],
      $this->titles(Conference::class, [2]),
    );
  }

  private function setGlobalRequest(int $applicationType): void
  {
    $GLOBALS['TYPO3_REQUEST'] = (new ServerRequest('https://example.org/'))
      ->withAttribute('applicationType', $applicationType);
  }

  /**
   * @param class-string<AbstractEntity> $class
   * @param list<int>|null $storagePageIds
   * @return list<string>
   */
  private function titles(string $class, ?array $storagePageIds = null): array
  {
    $query = $this->get(PersistenceManager::class)->createQueryForType($class);
    if ($storagePageIds !== null) {
      $query->getQuerySettings()->setStoragePageIds($storagePageIds);
    }
    $titles = [];
    foreach ($query->execute() as $record) {
      assert($record instanceof Conference || $record instanceof RootRecord);
      $titles[] = $record->getTitle();
    }

    return $titles;
  }

  /**
   * @return list<int>
   */
  private function publishedConferences(): array
  {
    return $this->column('uid', ['published' => 1]);
  }

  /**
   * @return list<int>
   */
  private function pagesOfNewConferences(): array
  {
    return $this->column('pid', ['title' => 'New']);
  }

  /**
   * @param array<string, int|string> $where
   * @return list<int>
   */
  private function column(string $column, array $where): array
  {
    $queryBuilder = $this->getConnectionPool()
      ->getQueryBuilderForTable(self::TABLE);
    $queryBuilder->getRestrictions()->removeAll();
    $queryBuilder->select($column)->from(self::TABLE)->orderBy('uid');
    foreach ($where as $field => $value) {
      $queryBuilder->andWhere($queryBuilder->expr()->eq(
        $field,
        $queryBuilder->createNamedParameter($value),
      ));
    }

    return array_map(
      intval(...),
      $queryBuilder->executeQuery()->fetchFirstColumn(),
    );
  }
}
