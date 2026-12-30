<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

ExtensionManagementUtility::addTCAcolumns('fe_users', [
  'tx_myextensionlocalization_language' => [
    'label' => 'Language ID of the site',
    'config' => ['type' => 'number', 'default' => 0],
  ],
]);
ExtensionManagementUtility::addToAllTCAtypes(
  'fe_users',
  'tx_myextensionlocalization_language',
);
