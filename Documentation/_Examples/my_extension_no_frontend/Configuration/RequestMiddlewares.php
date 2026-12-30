<?php

declare(strict_types=1);

use MyVendor\MyExtensionNoFrontend\Middleware\ConferenceApiMiddleware;

return [
  'frontend' => [
    'myvendor/my-extension-no-frontend/conference-api' => [
      'target' => ConferenceApiMiddleware::class,
      'after' => [
        'typo3/cms-frontend/site',
      ],
      'before' => [
        'typo3/cms-frontend/page-resolver',
      ],
    ],
  ],
];
