<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionRouting\Domain\Model;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

class Talk extends AbstractEntity
{
  protected string $title = '';

  protected ?Conference $conference = null;

  public function getTitle(): string
  {
    return $this->title;
  }

  public function getConference(): ?Conference
  {
    return $this->conference;
  }
}
