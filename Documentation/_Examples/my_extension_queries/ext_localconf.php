<?php

declare(strict_types=1);

use MyVendor\MyExtensionQueries\Controller\ConferenceController;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::configurePlugin(
  'MyExtensionQueries',
  'ConferenceList',
  [
    ConferenceController::class => [
      'list',
      'show',
      'new',
      'create',
      'edit',
      'save',
    ],
  ],
  [
    ConferenceController::class => ['new', 'create', 'edit', 'save'],
  ],
);
