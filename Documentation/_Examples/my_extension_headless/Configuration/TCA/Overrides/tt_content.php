<?php

declare(strict_types=1);

use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

foreach (['ConferenceList', 'ConferenceSeats'] as $pluginName) {
  ExtensionUtility::registerPlugin(
    'MyExtensionHeadless',
    $pluginName,
    'my_extension_headless.messages:plugin.' . strtolower($pluginName) . '.title',
    'content-plugin',
  );
}
