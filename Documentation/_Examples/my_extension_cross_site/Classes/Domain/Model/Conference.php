<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionCrossSite\Domain\Model;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

class Conference extends AbstractEntity
{
  protected string $title = '';

  protected ?Location $location = null;

  public function getTitle(): string
  {
    return $this->title;
  }

  public function setTitle(string $title): void
  {
    $this->title = $title;
  }

  public function getLocation(): ?Location
  {
    return $this->location;
  }

  public function setLocation(?Location $location): void
  {
    $this->location = $location;
  }
}
