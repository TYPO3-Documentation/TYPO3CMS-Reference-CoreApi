<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionView\Domain\Model;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;
use TYPO3\CMS\Extbase\Persistence\ObjectStorage;

class Conference extends AbstractEntity
{
  protected string $title = '';
  protected bool $published = false;
  protected ?\DateTimeImmutable $conferenceDate = null;

  /**
   * @var ObjectStorage<Speaker>
   */
  protected ObjectStorage $speakers;

  public function __construct()
  {
    $this->initializeObject();
  }

  public function initializeObject(): void
  {
    $this->speakers = new ObjectStorage();
  }

  public function getTitle(): string
  {
    return $this->title;
  }

  public function isPublished(): bool
  {
    return $this->published;
  }

  public function getConferenceDate(): ?\DateTimeImmutable
  {
    return $this->conferenceDate;
  }

  /**
   * @return ObjectStorage<Speaker>
   */
  public function getSpeakers(): ObjectStorage
  {
    return $this->speakers;
  }

  public function getMainSpeaker(): ?Speaker
  {
    return $this->speakers->toArray()[0] ?? null;
  }
}
