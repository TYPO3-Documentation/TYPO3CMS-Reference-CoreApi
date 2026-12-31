<?php

declare(strict_types=1);

use MyVendor\MyExtensionHeadless\Controller\ConferenceController;
use MyVendor\MyExtensionHeadless\Controller\ConferenceSeatsController;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::configurePlugin(
  'MyExtensionHeadless',
  'ConferenceList',
  [ConferenceController::class => ['list', 'show']],
);

ExtensionUtility::configurePlugin(
  'MyExtensionHeadless',
  'ConferenceSeats',
  [ConferenceSeatsController::class => ['seats']],
  [ConferenceSeatsController::class => ['seats']],
);
