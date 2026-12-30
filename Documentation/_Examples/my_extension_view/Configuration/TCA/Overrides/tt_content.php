<?php

declare(strict_types=1);

use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

foreach (['ConferenceList', 'ConferenceTeaser'] as $pluginName) {
  ExtensionUtility::registerPlugin(
    'MyExtensionView',
    $pluginName,
    'my_extension_view.messages:plugin.' . strtolower($pluginName) . '.title',
    'content-plugin',
  );
}
