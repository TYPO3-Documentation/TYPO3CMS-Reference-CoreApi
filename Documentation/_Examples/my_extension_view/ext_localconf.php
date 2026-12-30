<?php

declare(strict_types=1);

use MyVendor\MyExtensionView\Controller\ConferenceController;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::configurePlugin(
  'MyExtensionView',
  'ConferenceList',
  [ConferenceController::class => ['list', 'show', 'compact']],
);

ExtensionUtility::configurePlugin(
  'MyExtensionView',
  'ConferenceTeaser',
  [ConferenceController::class => ['list']],
);
