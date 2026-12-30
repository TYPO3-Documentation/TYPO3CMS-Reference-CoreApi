<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionLocalization\Domain\Model;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

class Conference extends AbstractEntity
{
  protected string $title = '';
  protected ?Location $location = null;

  /**
   * Stores a new conference in this language instead of the default language.
   *
   * @param int<-1, max> $languageUid
   */
  public function setLanguageUid(int $languageUid): void
  {
    $this->_languageUid = $languageUid;
  }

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
