<?php

declare(strict_types=1);

use MyVendor\MyExtensionRouting\Controller\ArchiveController;
use MyVendor\MyExtensionRouting\Controller\ConferenceController;
use MyVendor\MyExtensionRouting\Controller\TalkController;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::configurePlugin(
  'MyExtensionRouting',
  'Conferences',
  [
    ConferenceController::class => ['list', 'show', 'next'],
    TalkController::class => ['list', 'show'],
  ],
);

ExtensionUtility::configurePlugin(
  'MyExtensionRouting',
  'Archive',
  [
    ArchiveController::class => ['list'],
  ],
);
