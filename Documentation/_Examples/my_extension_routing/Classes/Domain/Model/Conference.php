<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionRouting\Domain\Model;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

class Conference extends AbstractEntity
{
  protected string $title = '';

  protected ?\DateTime $conferenceDate = null;

  protected int $status = 1;

  public function getTitle(): string
  {
    return $this->title;
  }

  public function getConferenceDate(): ?\DateTime
  {
    return $this->conferenceDate;
  }

  public function getStatus(): int
  {
    return $this->status;
  }
}
