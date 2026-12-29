<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionQueries\Domain\Model;

use TYPO3\CMS\Extbase\Attribute\ORM\Cascade;
use TYPO3\CMS\Extbase\Attribute\ORM\Lazy;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;
use TYPO3\CMS\Extbase\Persistence\ObjectStorage;

class Conference extends AbstractEntity
{
  protected string $title = '';

  protected bool $published = false;

  protected ?\DateTime $conferenceDate = null;

  protected int $seats = 0;

  protected ?Location $location = null;

  /** @var ObjectStorage<Comment> */
  #[Cascade('remove')]
  protected ObjectStorage $comments;

  /** @var ObjectStorage<Speaker> */
  #[Lazy]
  protected ObjectStorage $speakers;

  public function __construct()
  {
    $this->initializeObject();
  }

  public function initializeObject(): void
  {
    $this->comments = new ObjectStorage();
    $this->speakers = new ObjectStorage();
  }

  public function getTitle(): string
  {
    return $this->title;
  }

  public function setTitle(string $title): void
  {
    $this->title = $title;
  }

  public function isPublished(): bool
  {
    return $this->published;
  }

  public function setPublished(bool $published): void
  {
    $this->published = $published;
  }

  public function getConferenceDate(): ?\DateTime
  {
    return $this->conferenceDate;
  }

  public function setConferenceDate(?\DateTime $conferenceDate): void
  {
    $this->conferenceDate = $conferenceDate;
  }

  public function getSeats(): int
  {
    return $this->seats;
  }

  public function setSeats(int $seats): void
  {
    $this->seats = $seats;
  }

  public function getLocation(): ?Location
  {
    return $this->location;
  }

  public function setLocation(?Location $location): void
  {
    $this->location = $location;
  }

  /** @return ObjectStorage<Comment> */
  public function getComments(): ObjectStorage
  {
    return $this->comments;
  }

  public function addComment(Comment $comment): void
  {
    $this->comments->attach($comment);
  }

  public function removeComment(Comment $comment): void
  {
    $this->comments->detach($comment);
  }

  /** @return ObjectStorage<Speaker> */
  public function getSpeakers(): ObjectStorage
  {
    return $this->speakers;
  }

  /** @param ObjectStorage<Speaker> $speakers */
  public function setSpeakers(ObjectStorage $speakers): void
  {
    $this->speakers = $speakers;
  }

  public function addSpeaker(Speaker $speaker): void
  {
    $this->speakers->attach($speaker);
  }

  public function removeSpeaker(Speaker $speaker): void
  {
    // Detaches the link only — the Speaker record itself is not deleted,
    // because it may still belong to other conferences.
    $this->speakers->detach($speaker);
  }
}
