<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\SystemFields;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

/**
 * Has a property for each system field that the page describes.
 */
abstract class AbstractRecord extends AbstractEntity
{
  public string $title = '';
  public ?int $tstamp = null;
  public ?int $crdate = null;
  public ?bool $deleted = null;
  public ?int $sorting = null;
  public ?bool $hidden = null;
  public ?int $starttime = null;
  public ?int $endtime = null;
  public ?string $feGroup = null;
  public ?bool $editlock = null;
  public ?string $description = null;
}
