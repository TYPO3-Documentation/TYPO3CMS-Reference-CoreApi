<?php

declare(strict_types=1);

namespace MyVendor\MyExtensionQueries\Domain\Model;

use TYPO3\CMS\Extbase\Attribute\Validate;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

class Participant extends AbstractEntity
{
  #[Validate('NotEmpty')]
  #[Validate('EmailAddress')]
  protected string $email = '';

  public function getEmail(): string
  {
    return $this->email;
  }

  public function setEmail(string $email): void
  {
    $this->email = $email;
  }
}
