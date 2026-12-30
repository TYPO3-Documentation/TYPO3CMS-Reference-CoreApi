<?php

declare(strict_types=1);

use T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\MiddlewareProbe\Classes\AfterPreparation;
use T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\MiddlewareProbe\Classes\AfterSite;
use T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\MiddlewareProbe\Classes\BeforeSite;

return [
  'frontend' => [
    't3docs/middleware-probe/before-site' => [
      'target' => BeforeSite::class,
      'before' => ['typo3/cms-frontend/site'],
    ],
    't3docs/middleware-probe/after-site' => [
      'target' => AfterSite::class,
      'after' => ['typo3/cms-frontend/site'],
      'before' => ['typo3/cms-frontend/page-resolver'],
    ],
    't3docs/middleware-probe/after-preparation' => [
      'target' => AfterPreparation::class,
      'after' => ['typo3/cms-frontend/prepare-tsfe-rendering'],
    ],
  ],
];
