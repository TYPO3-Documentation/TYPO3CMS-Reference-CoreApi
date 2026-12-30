<?php

declare(strict_types=1);

use T3docs\ReferenceCoreApi\Tests\Functional\Extbase\Fixtures\CachingVariants\Classes\VariantsController;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::configurePlugin(
  'CachingVariants',
  'Variants',
  [
    VariantsController::class => [
      'cached',
      'uncached',
      'forwarding',
      'redirecting',
      'failing',
      'latestWithoutTag',
      'withoutLocation',
      'withoutTagOfFirst',
    ],
  ],
  [VariantsController::class => ['uncached', 'notRegistered']],
);

$GLOBALS['TYPO3_CONF_VARS']['SYS']['caching']['cacheConfigurations']
  ['caching_variants_pages']['groups'] ??= ['pages'];
$GLOBALS['TYPO3_CONF_VARS']['SYS']['caching']['cacheConfigurations']
  ['caching_variants_default'] ??= [];
