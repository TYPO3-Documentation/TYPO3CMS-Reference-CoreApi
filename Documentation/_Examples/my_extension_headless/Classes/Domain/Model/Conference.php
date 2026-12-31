<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionHeadless\Domain\Model;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

class Conference extends AbstractEntity
{
  protected string $title = '';
  protected string $description = '';
  protected int $seatsLeft = 0;

  public function getTitle(): string
  {
    return $this->title;
  }

  public function getDescription(): string
  {
    return $this->description;
  }

  public function getSeatsLeft(): int
  {
    return $this->seatsLeft;
  }
}
