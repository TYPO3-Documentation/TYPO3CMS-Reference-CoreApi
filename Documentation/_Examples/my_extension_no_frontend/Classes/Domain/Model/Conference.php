<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionNoFrontend\Domain\Model;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

class Conference extends AbstractEntity
{
  protected string $title = '';

  protected bool $published = false;

  protected ?\DateTime $conferenceDate = null;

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
}
