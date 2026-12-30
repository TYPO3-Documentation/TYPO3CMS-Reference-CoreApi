<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\MiddlewareProbe\Classes;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

class RootRecord extends AbstractEntity
{
  protected string $title = '';

  public function getTitle(): string
  {
    return $this->title;
  }
}
