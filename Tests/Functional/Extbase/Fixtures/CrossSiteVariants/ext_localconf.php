<?php

declare(strict_types=1);

use T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\CrossSiteVariants\Classes\VariantsController;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::configurePlugin(
  'CrossSiteVariants',
  'Variants',
  [
    VariantsController::class => [
      'configuredPages',
      'allPages',
      'ownFallback',
      'createInFirstPage',
      'createInNamedPage',
    ],
  ],
);
