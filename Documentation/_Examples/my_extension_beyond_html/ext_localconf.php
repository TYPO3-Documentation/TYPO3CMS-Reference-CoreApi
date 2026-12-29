<?php

declare(strict_types=1);

use MyVendor\MyExtensionBeyondHtml\Controller\ConferenceController;
use MyVendor\MyExtensionBeyondHtml\Controller\ConferenceFeedController;
use MyVendor\MyExtensionBeyondHtml\Controller\ConferenceSeatsController;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::configurePlugin(
  'MyExtensionBeyondHtml',
  'ConferenceList',
  [ConferenceController::class => ['list', 'show']],
);

ExtensionUtility::configurePlugin(
  'MyExtensionBeyondHtml',
  'ConferenceFeed',
  [ConferenceFeedController::class => ['feed']],
);

ExtensionUtility::configurePlugin(
  'MyExtensionBeyondHtml',
  'ConferenceSeats',
  [ConferenceSeatsController::class => ['seats', 'conference']],
  [ConferenceSeatsController::class => ['seats']],
);

ExtensionUtility::configurePlugin(
  'MyExtensionBeyondHtml',
  'ConferenceJson',
  [ConferenceController::class => ['upcoming', 'count']],
);
