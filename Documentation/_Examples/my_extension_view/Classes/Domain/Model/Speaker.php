<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionView\Domain\Model;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

class Speaker extends AbstractEntity
{
  protected string $name = '';

  public function getName(): string
  {
    return $this->name;
  }
}
