<?php

declare(strict_types=1);

use MyVendor\MyExtensionCaching\Controller\ConferenceController;
use MyVendor\MyExtensionCaching\Controller\ConferenceSearchController;
use MyVendor\MyExtensionCaching\Controller\RecommendationController;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::configurePlugin(
  'MyExtensionCaching',
  'ConferenceList',
  [
    ConferenceController::class => [
      'list',
      'latest',
      'show',
      'new',
      'create',
    ],
  ],
  // The create action stores a new conference and must not be cached:
  [ConferenceController::class => ['create']],
);

// The search form uses POST, so the page cache cannot tell the results apart:
ExtensionUtility::configurePlugin(
  'MyExtensionCaching',
  'ConferenceSearch',
  [ConferenceSearchController::class => ['list']],
  [ConferenceSearchController::class => ['list']],
);

// Shows different conferences on every request:
ExtensionUtility::configurePlugin(
  'MyExtensionCaching',
  'Recommendations',
  [RecommendationController::class => ['list']],
  [RecommendationController::class => ['list']],
);

// Both caches of the conference search
foreach (['list', 'teaser'] as $name) {
  $GLOBALS['TYPO3_CONF_VARS']['SYS']['caching']['cacheConfigurations']
    ['my_extension_caching_' . $name]['groups'] ??= ['pages'];
}
