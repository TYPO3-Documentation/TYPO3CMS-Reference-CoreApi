<?php

declare(strict_types=1);

use MyVendor\MyExtensionUpload\Controller\ConferenceController;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::configurePlugin(
  'MyExtensionUpload',
  'ConferenceUpload',
  [
    ConferenceController::class => [
      'list',
      'show',
      'new',
      'create',
      'edit',
      'update',
    ],
  ],
  [
    ConferenceController::class => ['new', 'create', 'edit', 'update'],
  ],
);
