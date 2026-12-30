<?php

declare(strict_types=1);

use T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\SystemFields;

return [
  SystemFields\RecordWithoutColumns::class => [
    'tableName' => 'tx_systemfields_without_columns',
  ],
  SystemFields\RecordWithColumns::class => [
    'tableName' => 'tx_systemfields_with_columns',
  ],
  SystemFields\RecordWithUntypedField::class => [
    'tableName' => 'tx_systemfields_without_columns',
  ],
  SystemFields\RecordWithUnionType::class => [
    'tableName' => 'tx_systemfields_without_columns',
  ],
  SystemFields\RecordWithIntersectionType::class => [
    'tableName' => 'tx_systemfields_without_columns',
  ],
];
