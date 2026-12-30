<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\SystemFields;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

final class RecordWithUntypedField extends AbstractEntity
{
  /** @phpstan-ignore missingType.property */
  protected $crdate;
}
