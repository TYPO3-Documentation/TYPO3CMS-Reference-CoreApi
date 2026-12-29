<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionBeyondHtml\Domain\Model;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

class Conference extends AbstractEntity
{
  protected string $title = '';
  protected string $description = '';
  protected string $region = '';
  protected ?\DateTime $conferenceDate = null;
  protected int $seats = 0;
  protected int $registrations = 0;

  public function getTitle(): string
  {
    return $this->title;
  }

  public function getDescription(): string
  {
    return $this->description;
  }

  public function getRegion(): string
  {
    return $this->region;
  }

  public function getConferenceDate(): ?\DateTime
  {
    return $this->conferenceDate;
  }

  public function getSeatsLeft(): int
  {
    return max(0, $this->seats - $this->registrations);
  }
}
