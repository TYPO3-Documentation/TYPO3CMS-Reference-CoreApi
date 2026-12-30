<?php

declare(strict_types=1);

namespace T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\SystemFields;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

final class RecordWithIntersectionType extends AbstractEntity
{
  protected (\Countable&\Stringable)|null $crdate = null;
}
