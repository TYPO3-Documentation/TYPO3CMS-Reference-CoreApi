<?php

declare(strict_types=1);

use MyVendor\MyExtensionQuickstart\Controller\ConferenceController;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::configurePlugin(
  'MyExtensionQuickstart',
  'ConferenceList',
  [
    ConferenceController::class => ['list', 'show'],
  ],
);
