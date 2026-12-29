<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionBackendModule\Domain\Model;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

class Conference extends AbstractEntity
{
  protected string $title = '';
  protected string $description = '';
  protected bool $published = false;

  public function getTitle(): string
  {
    return $this->title;
  }

  public function setTitle(string $title): void
  {
    $this->title = $title;
  }

  public function getDescription(): string
  {
    return $this->description;
  }

  public function setDescription(string $description): void
  {
    $this->description = $description;
  }

  public function isPublished(): bool
  {
    return $this->published;
  }

  public function setPublished(bool $published): void
  {
    $this->published = $published;
  }
}
