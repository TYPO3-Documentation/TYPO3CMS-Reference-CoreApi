<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionValidation\Domain\Model;

use TYPO3\CMS\Extbase\Attribute\Validate;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

class Conference extends AbstractEntity
{
  #[Validate('NotEmpty')]
  protected string $title = '';

  #[Validate('NotEmpty')]
  protected ?\DateTime $startDate = null;

  #[Validate('NotEmpty')]
  protected ?\DateTime $endDate = null;

  protected string $speaker = '';

  protected int $availableSeats = 0;

  public function getTitle(): string
  {
    return $this->title;
  }

  public function setTitle(string $title): void
  {
    $this->title = $title;
  }

  public function getStartDate(): ?\DateTime
  {
    return $this->startDate;
  }

  public function setStartDate(?\DateTime $startDate): void
  {
    $this->startDate = $startDate;
  }

  public function getEndDate(): ?\DateTime
  {
    return $this->endDate;
  }

  public function setEndDate(?\DateTime $endDate): void
  {
    $this->endDate = $endDate;
  }

  public function getSpeaker(): string
  {
    return $this->speaker;
  }

  public function setSpeaker(string $speaker): void
  {
    $this->speaker = $speaker;
  }

  public function getAvailableSeats(): int
  {
    return $this->availableSeats;
  }

  public function setAvailableSeats(int $availableSeats): void
  {
    $this->availableSeats = $availableSeats;
  }
}
