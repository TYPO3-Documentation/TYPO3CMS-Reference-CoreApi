<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionLocalization\Domain\Model;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

class FrontendUser extends AbstractEntity
{
  protected string $email = '';
  protected int $languageId = 0;

  public function getEmail(): string
  {
    return $this->email;
  }

  public function getLanguageId(): int
  {
    return $this->languageId;
  }
}
