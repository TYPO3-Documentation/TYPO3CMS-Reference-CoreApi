<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\SystemFields;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

/**
 * Has a property for each system field that the page describes.
 */
abstract class AbstractRecord extends AbstractEntity
{
  protected ?int $tstamp = null;
  protected ?int $crdate = null;
  protected ?bool $deleted = null;
  protected ?int $sorting = null;
  protected ?bool $hidden = null;
  protected ?int $starttime = null;
  protected ?int $endtime = null;
  protected ?string $feGroup = null;
  protected ?bool $editlock = null;
  protected ?string $description = null;
}
