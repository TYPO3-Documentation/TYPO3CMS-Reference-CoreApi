<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

ExtensionManagementUtility::addTcaSelectItem(
  'pages',
  'module',
  [
    'label' => 'my_extension_routing.messages:pages.module.conferences',
    'value' => 'conferences',
  ],
);

ExtensionManagementUtility::addTcaSelectItem(
  'pages',
  'module',
  [
    'label' => 'my_extension_routing.messages:pages.module.conference_detail',
    'value' => 'conference_detail',
  ],
);
