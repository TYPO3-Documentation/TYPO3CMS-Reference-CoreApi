<?php

declare(strict_types=1);

use MyVendor\MyExtensionLocalization\Domain\Model\FrontendUser;

return [
  FrontendUser::class => [
    'tableName' => 'fe_users',
    'properties' => [
      'languageId' => [
        'fieldName' => 'tx_myextensionlocalization_language',
      ],
    ],
  ],
];
