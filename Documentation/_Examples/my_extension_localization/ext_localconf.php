<?php

declare(strict_types=1);

use MyVendor\MyExtensionLocalization\Controller\ConferenceController;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::configurePlugin(
  'MyExtensionLocalization',
  'ConferenceProposal',
  [ConferenceController::class => ['list', 'new', 'create']],
  [ConferenceController::class => ['create']],
);
