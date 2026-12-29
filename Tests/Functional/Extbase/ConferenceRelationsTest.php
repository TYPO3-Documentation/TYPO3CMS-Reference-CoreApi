<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase;

use MyVendor\MyExtensionQueries\Domain\Model\Comment;
use MyVendor\MyExtensionQueries\Domain\Model\Conference;
use MyVendor\MyExtensionQueries\Domain\Model\Location;
use MyVendor\MyExtensionQueries\Domain\Model\Speaker;
use PHPUnit\Framework\Attributes\Test;
use T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\SqlRecorder;

/**
 * Checks how the relations of a conference are loaded, stored, and removed.
 */
final class ConferenceRelationsTest extends ConferenceQueriesTestCase
{
  #[Test]
  public function relatedObjectsAreMapped(): void
  {
    $conference = $this->find(1);

    self::assertInstanceOf(Location::class, $conference->getLocation());
    self::assertSame('Berlin', $conference->getLocation()->getName());
    self::assertNull($this->find(3)->getLocation());
    self::assertCount(0, $this->find(3)->getComments());
  }

  /**
   * "foreign_sortby" and the MM table define the order, not the uid.
   */
  #[Test]
  public function childrenAreSortedByTheTcaOfTheRelation(): void
  {
    self::assertSame(
      ['Read first', 'Read second'],
      $this->texts($this->find(1)),
    );
    self::assertSame(['Robin', 'Kim'], $this->names($this->find(1)));
  }

  #[Test]
  public function eagerRelationRunsOneQueryPerConference(): void
  {
    $conferences = $this->conferences->findAll();

    // Neither the comments nor the location is used, the list is only loaded
    $load = static fn() => $conferences->toArray();
    self::assertCount(3, SqlRecorder::during($load, self::COMMENTS));

    $use = function () use ($conferences): void {
      foreach ($conferences as $conference) {
        $this->texts($conference);
      }
    };
    self::assertCount(0, SqlRecorder::during($use, self::COMMENTS));
  }

  #[Test]
  public function lazyRelationRunsOneQueryPerConferenceOnAccess(): void
  {
    $conferences = $this->conferences->findAll();

    $load = static fn() => $conferences->toArray();
    self::assertCount(0, SqlRecorder::during($load, self::SPEAKERS_MM));

    $use = function () use ($conferences): void {
      foreach ($conferences as $conference) {
        $this->names($conference);
      }
    };
    self::assertCount(3, SqlRecorder::during($use, self::SPEAKERS_MM));
    self::assertCount(0, SqlRecorder::during($use, self::SPEAKERS_MM));
  }

  #[Test]
  public function countingALazyRelationAlsoRunsOneQueryPerConference(): void
  {
    $conferences = $this->conferences->findAll()->toArray();
    $count = static fn() => array_map(
      static fn(Conference $conference): int
        => $conference->getSpeakers()->count(),
      $conferences,
    );

    self::assertCount(3, SqlRecorder::during($count, self::SPEAKERS_MM));
  }

  #[Test]
  public function sharedLocationIsLoadedOnce(): void
  {
    $this->getConnectionPool()
      ->getConnectionForTable(self::CONFERENCES)
      ->update(self::CONFERENCES, ['location' => 1], ['pid' => 2]);
    $conferences = $this->conferences->findAll();

    $load = static fn() => $conferences->toArray();
    self::assertCount(1, SqlRecorder::during($load, self::LOCATIONS));
  }

  #[Test]
  public function removingAConferenceDeletesItsCommentsButNoSharedRecords(): void
  {
    $this->conferences->remove($this->find(1));
    $this->persistenceManager->persistAll();

    self::assertSame(1, $this->stored(self::CONFERENCES, 'deleted', 1));
    self::assertSame(1, $this->stored(self::COMMENTS, 'deleted', 1));
    self::assertSame(1, $this->stored(self::COMMENTS, 'deleted', 2));
    self::assertSame(0, $this->stored(self::COMMENTS, 'deleted', 3));
    self::assertSame(0, $this->stored(self::SPEAKERS, 'deleted', 1));
    self::assertSame(0, $this->stored(self::LOCATIONS, 'deleted', 1));
  }

  #[Test]
  public function removingASpeakerDeletesOnlyTheLink(): void
  {
    $conference = $this->find(1);
    foreach ($conference->getSpeakers()->toArray() as $speaker) {
      if ($speaker->getName() === 'Kim') {
        $conference->removeSpeaker($speaker);
      }
    }
    $this->conferences->update($conference);
    $this->persistenceManager->persistAll();

    self::assertSame([['1', '2'], ['2', '1']], $this->speakerLinks());
    self::assertSame(0, $this->stored(self::SPEAKERS, 'deleted', 1));
  }

  #[Test]
  public function removingACommentDeletesItBecauseOfTheCascade(): void
  {
    $conference = $this->find(2);
    foreach ($conference->getComments()->toArray() as $comment) {
      $conference->removeComment($comment);
    }
    $this->conferences->update($conference);
    $this->persistenceManager->persistAll();

    self::assertSame(1, $this->stored(self::COMMENTS, 'deleted', 3));
  }

  #[Test]
  public function addedObjectsAreStoredWithTheConference(): void
  {
    $conference = $this->find(3);
    $comment = new Comment();
    $comment->setText('New');
    $conference->addComment($comment);
    $speaker = $this->persistenceManager
      ->getObjectByIdentifier(2, Speaker::class);
    self::assertInstanceOf(Speaker::class, $speaker);
    $conference->addSpeaker($speaker);
    $this->conferences->update($conference);
    $this->persistenceManager->persistAll();

    self::assertNotNull($comment->getUid());
    self::assertSame(
      3,
      $this->stored(self::COMMENTS, 'conference', $comment->getUid()),
    );
    self::assertContains(['3', '2'], $this->speakerLinks());
  }

  /**
   * @return list<string>
   */
  private function texts(Conference $conference): array
  {
    $texts = [];
    foreach ($conference->getComments() as $comment) {
      $texts[] = $comment->getText();
    }

    return $texts;
  }

  /**
   * @return list<string>
   */
  private function names(Conference $conference): array
  {
    $names = [];
    foreach ($conference->getSpeakers() as $speaker) {
      $names[] = $speaker->getName();
    }

    return $names;
  }

  /**
   * @return list<array{string, string}>
   */
  private function speakerLinks(): array
  {
    $rows = $this->getConnectionPool()
      ->getConnectionForTable(self::SPEAKERS_MM)
      ->select(
        ['uid_local', 'uid_foreign'],
        self::SPEAKERS_MM,
        [],
        [],
        ['uid_local' => 'ASC', 'uid_foreign' => 'ASC'],
      )
      ->fetchAllAssociative();

    return array_map(
      static fn(array $row): array => [
        (string)$row['uid_local'],
        (string)$row['uid_foreign'],
      ],
      $rows,
    );
  }
}
