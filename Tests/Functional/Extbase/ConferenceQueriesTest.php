<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use MyVendor\MyExtensionQueries\Domain\Model\Comment;
use MyVendor\MyExtensionQueries\Domain\Model\Conference;
use MyVendor\MyExtensionQueries\Domain\Model\Speaker;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\SqlRecorder;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Pagination\SimplePagination;
use TYPO3\CMS\Extbase\Pagination\QueryResultPaginator;
use TYPO3\CMS\Extbase\Persistence\Generic\Exception\InconsistentQuerySettingsException;
use TYPO3\CMS\Extbase\Persistence\Generic\Qom\ConstraintInterface;
use TYPO3\CMS\Extbase\Persistence\Generic\Storage\Exception\BadConstraintException;
use TYPO3\CMS\Extbase\Persistence\Generic\Storage\Typo3DbQueryParser;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;
use TYPO3\CMS\Extbase\Persistence\QueryResultInterface;

/**
 * Checks what the page about Extbase queries says about constraints, limits,
 * query settings, results, and the moment at which changes are written.
 */
final class ConferenceQueriesTest extends ConferenceQueriesTestCase
{
  #[Test]
  public function customQueriesReturnTheMatchingConferences(): void
  {
    self::assertSame(
      ['Symfony Day', 'TYPO3 Camp'],
      $this->titles($this->conferences->findPublished()),
    );
    self::assertSame(
      ['TYPO3 Camp'],
      $this->titles($this->conferences->findUpcomingPublished()),
    );
    self::assertSame(
      ['Symfony Day', 'Archived', 'TYPO3 Camp', 'PHP Meetup'],
      $this->titles($this->conferences->findAllAcrossPages()),
    );
  }

  /**
   * @return \Generator<string, array{callable(QueryInterface<Conference>): ConstraintInterface, list<string>}>
   */
  public static function constraints(): \Generator
  {
    yield 'equals' => [
      static fn(QueryInterface $query) => $query->equals('seats', 200),
      ['TYPO3 Camp'],
    ];
    yield 'equals respects the case' => [
      static fn(QueryInterface $query) => $query->equals('title', 'typo3 camp'),
      [],
    ];
    yield 'equals ignores the case' => [
      static fn(QueryInterface $query)
        => $query->equals('title', 'typo3 camp', false),
      ['TYPO3 Camp'],
    ];
    yield 'like' => [
      static fn(QueryInterface $query) => $query->like('title', '%symfony%'),
      ['Symfony Day'],
    ];
    yield 'like on an integer property' => [
      static fn(QueryInterface $query) => $query->like('seats', '2%'),
      ['TYPO3 Camp'],
    ];
    yield 'in' => [
      static fn(QueryInterface $query) => $query->in('uid', [1, 3, 15]),
      ['Symfony Day', 'PHP Meetup'],
    ];
    yield 'greaterThan' => [
      static fn(QueryInterface $query) => $query->greaterThan('seats', 50),
      ['TYPO3 Camp'],
    ];
    yield 'greaterThanOrEqual' => [
      static fn(QueryInterface $query) => $query->greaterThanOrEqual('seats', 50),
      ['Symfony Day', 'TYPO3 Camp'],
    ];
    yield 'greaterThanOrEqual with a date' => [
      static fn(QueryInterface $query) => $query->greaterThanOrEqual(
        'conferenceDate',
        new \DateTimeImmutable('@4102531200'),
      ),
      ['PHP Meetup'],
    ];
    yield 'lessThan' => [
      static fn(QueryInterface $query) => $query->lessThan('seats', 50),
      ['PHP Meetup'],
    ];
    yield 'lessThanOrEqual' => [
      static fn(QueryInterface $query) => $query->lessThanOrEqual('seats', 50),
      ['Symfony Day', 'PHP Meetup'],
    ];
    yield 'closed range' => [
      static fn(QueryInterface $query) => $query->logicalAnd(
        $query->greaterThanOrEqual('seats', 30),
        $query->lessThanOrEqual('seats', 50),
      ),
      ['Symfony Day', 'PHP Meetup'],
    ];
    yield 'logicalOr' => [
      static fn(QueryInterface $query) => $query->logicalOr(
        $query->equals('published', false),
        $query->greaterThan('seats', 100),
      ),
      ['TYPO3 Camp', 'PHP Meetup'],
    ];
    yield 'logicalNot' => [
      static fn(QueryInterface $query)
        => $query->logicalNot($query->equals('published', true)),
      ['PHP Meetup'],
    ];
  }

  /**
   * @param callable(QueryInterface<Conference>): ConstraintInterface $constraint
   * @param list<string> $titles
   */
  #[DataProvider('constraints')]
  #[Test]
  public function constraintSelectsTheMatchingConferences(
    callable $constraint,
    array $titles,
  ): void {
    $query = $this->conferences->createQuery();
    $query->matching($constraint($query));

    self::assertSame($titles, $this->titles($query->execute()));
  }

  #[Test]
  public function containsFindsTheConferencesOfARelatedObject(): void
  {
    $kim = $this->persistenceManager->getObjectByIdentifier(1, Speaker::class);
    $great = $this->persistenceManager->getObjectByIdentifier(3, Comment::class);

    $query = $this->conferences->createQuery();
    $query->matching($query->contains('speakers', $kim));
    self::assertSame(
      ['Symfony Day', 'TYPO3 Camp'],
      $this->titles($query->execute()),
    );

    $query = $this->conferences->createQuery();
    $query->matching($query->contains('comments', $great));
    self::assertSame(['TYPO3 Camp'], $this->titles($query->execute()));
  }

  /**
   * @return \Generator<string, array{callable(QueryInterface<Conference>): ConstraintInterface}>
   */
  public static function constraintsWithoutAValue(): \Generator
  {
    yield 'in with an empty array' => [
      static fn(QueryInterface $query) => $query->in('uid', []),
    ];
    yield 'contains with null' => [
      static fn(QueryInterface $query) => $query->contains('speakers', null),
    ];
  }

  /**
   * @param callable(QueryInterface<Conference>): ConstraintInterface $constraint
   */
  #[DataProvider('constraintsWithoutAValue')]
  #[Test]
  public function constraintWithoutAValueThrowsWhenTheQueryRuns(
    callable $constraint,
  ): void {
    $query = $this->conferences->createQuery();
    $result = $query->matching($constraint($query))->execute();

    $this->expectException(BadConstraintException::class);
    $result->toArray();
  }

  #[Test]
  public function equalsWithNullBuildsIsNull(): void
  {
    $query = $this->conferences->createQuery();
    $query->matching($query->equals('title', null));

    self::assertMatchesRegularExpression(
      '/title["`]? IS NULL/',
      $this->buildSql($query),
    );
  }

  /**
   * The page recommends this conversion to debug a query.
   */
  #[Test]
  public function generatedSqlShowsConstraintsAndRestrictions(): void
  {
    $query = $this->conferences->createQuery();
    $query->matching($query->equals('published', true));
    $sql = $this->buildSql($query);

    foreach (['published', 'pid', 'sys_language_uid', 'hidden'] as $column) {
      self::assertStringContainsString($column, $sql);
    }
  }

  #[Test]
  public function sliceIsOrderedAndLimited(): void
  {
    self::assertSame(
      ['TYPO3 Camp', 'PHP Meetup'],
      $this->titles($this->conferences->findSlice(2, 1)),
    );
    self::assertCount(2, $this->conferences->findSlice(5, 1));

    $this->expectException(\InvalidArgumentException::class);
    $this->conferences->findSlice(0);
  }

  #[Test]
  public function countDoesNotLoadTheObjects(): void
  {
    $query = $this->conferences->createQuery();
    $query->matching($query->equals('published', true));
    $count = null;

    $queries = SqlRecorder::during(static function () use ($query, &$count): void {
      $count = $query->count();
    }, self::CONFERENCES);

    self::assertSame(2, $count);
    self::assertCount(1, $queries);
    self::assertStringContainsString('COUNT(', $queries[0]);
  }

  #[Test]
  public function queryRunsWhenItsResultIsUsed(): void
  {
    $result = null;
    $load = function () use (&$result): void {
      $result = $this->conferences->findPublished();
    };
    self::assertSame([], SqlRecorder::during($load, self::CONFERENCES));

    $use = function () use (&$result): void {
      self::assertInstanceOf(QueryResultInterface::class, $result);
      self::assertInstanceOf(Conference::class, $result->toArray()[0] ?? null);
      self::assertSame('Symfony Day', $result->getFirst()?->getTitle());
    };
    self::assertCount(1, SqlRecorder::during($use, self::CONFERENCES));
  }

  #[Test]
  public function rawResultContainsRowsAndLoadsNoRelations(): void
  {
    $query = $this->conferences->createQuery();
    $rows = [];

    $comments = SqlRecorder::during(static function () use ($query, &$rows): void {
      $rows = $query->execute(true);
    }, self::COMMENTS);

    self::assertSame([], $comments);
    self::assertSame(
      ['Symfony Day', 'TYPO3 Camp', 'PHP Meetup'],
      array_column($rows, 'title'),
    );
    self::assertSame(1000000000, $rows[0]['conference_date']);
  }

  #[Test]
  public function withoutLanguageRestrictionEveryTranslationIsReturned(): void
  {
    $query = $this->conferences->createQuery();
    $query->matching($query->equals('seats', 200));
    self::assertSame(['TYPO3 Camp'], $this->titles($query->execute()));

    $query = $this->conferences->createQuery();
    $query->matching($query->equals('seats', 200));
    $query->getQuerySettings()->setRespectSysLanguage(false);
    self::assertSame(
      ['TYPO3 Camp', 'Obóz TYPO3', 'TYPO3-Lager'],
      $this->titles($query->execute()),
    );
  }

  #[Test]
  public function hiddenAndDeletedConferencesNeedQuerySettings(): void
  {
    $query = $this->conferences->createQuery();
    $query->matching($query->equals('seats', 10));
    self::assertSame([], $this->titles($query->execute()));

    $query = $this->conferences->createQuery();
    $query->matching($query->equals('seats', 10));
    $query->getQuerySettings()->setIgnoreEnableFields(true);
    self::assertSame(['Hidden'], $this->titles($query->execute()));

    $query = $this->conferences->createQuery();
    $query->matching($query->equals('seats', 10));
    $query->getQuerySettings()->setIgnoreEnableFields(true);
    $query->getQuerySettings()->setIncludeDeleted(true);
    self::assertSame(['Hidden', 'Deleted'], $this->titles($query->execute()));
  }

  #[Test]
  public function deletedAloneThrowsAnExceptionInTheFrontend(): void
  {
    $query = $this->conferences->createQuery();
    $query->getQuerySettings()->setIncludeDeleted(true);

    $this->expectException(InconsistentQuerySettingsException::class);
    $query->execute()->toArray();
  }

  #[Test]
  public function backendRequestIgnoresEnableFieldsByDefault(): void
  {
    $settings = $this->conferences->createQuery()->getQuerySettings();
    self::assertFalse($settings->getIgnoreEnableFields());

    $this->startRequest(SystemEnvironmentBuilder::REQUESTTYPE_BE);
    $settings = $this->conferences->createQuery()->getQuerySettings();
    self::assertTrue($settings->getIgnoreEnableFields());
  }

  #[Test]
  public function paginatorLoadsOnlyTheCurrentPage(): void
  {
    $paginator = null;
    $queries = SqlRecorder::during(function () use (&$paginator): void {
      $paginator = new QueryResultPaginator($this->conferences->findAll(), 2, 2);
    }, self::CONFERENCES);
    foreach ($queries as $sql) {
      self::assertStringContainsString('COUNT(', $sql);
    }

    self::assertInstanceOf(QueryResultPaginator::class, $paginator);
    self::assertSame(3, $paginator->getTotalNumberOfItems());
    self::assertSame(
      [1, 2],
      (new SimplePagination($paginator))->getAllPageNumbers(),
    );
    $titles = [];
    $queries = SqlRecorder::during(function () use ($paginator, &$titles): void {
      $titles = $this->titles($paginator->getPaginatedItems());
    }, self::CONFERENCES);
    self::assertSame(['PHP Meetup'], $titles);
    self::assertCount(1, $queries);
    self::assertStringContainsString('LIMIT 2 OFFSET 2', $queries[0]);
  }

  #[Test]
  public function changeWithoutUpdateIsLost(): void
  {
    $conference = $this->find(1);
    $conference->setTitle('Changed');
    $this->persistenceManager->persistAll();
    self::assertSame(
      'Symfony Day',
      $this->stored(self::CONFERENCES, 'title', 1),
    );

    $this->conferences->update($conference);
    $this->persistenceManager->persistAll();
    self::assertSame('Changed', $this->stored(self::CONFERENCES, 'title', 1));
  }

  #[Test]
  public function updateWritesOnlyTheChangedProperties(): void
  {
    $conference = $this->find(1);
    $this->getConnectionPool()
      ->getConnectionForTable(self::CONFERENCES)
      ->update(self::CONFERENCES, ['title' => 'Changed elsewhere'], ['uid' => 1]);

    $conference->setSeats(60);
    $this->conferences->update($conference);
    $this->persistenceManager->persistAll();

    self::assertSame(60, $this->stored(self::CONFERENCES, 'seats', 1));
    self::assertSame(
      'Changed elsewhere',
      $this->stored(self::CONFERENCES, 'title', 1),
    );
  }

  #[Test]
  public function updateAlsoWritesChangedRelatedObjects(): void
  {
    $conference = $this->find(2);
    foreach ($conference->getComments() as $comment) {
      $comment->setText('Edited');
    }
    $this->conferences->update($conference);
    $this->persistenceManager->persistAll();

    self::assertSame('Edited', $this->stored(self::COMMENTS, 'text', 3));
  }

  #[Test]
  public function newConferenceGetsItsUidFromPersistAll(): void
  {
    $conference = new Conference();
    $conference->setTitle('New');
    $this->conferences->add($conference);
    self::assertNull($conference->getUid());
    self::assertTrue($this->persistenceManager->isNewObject($conference));

    $this->persistenceManager->persistAll();

    self::assertNotNull($conference->getUid());
    self::assertFalse($this->persistenceManager->isNewObject($conference));
    self::assertSame(
      'New',
      $this->stored(self::CONFERENCES, 'title', $conference->getUid()),
    );
  }

  /**
   * @param QueryInterface<Conference> $query
   */
  private function buildSql(QueryInterface $query): string
  {
    return $this->get(Typo3DbQueryParser::class)
      ->convertQueryToDoctrineQueryBuilder($query)
      ->getSQL();
  }
}
