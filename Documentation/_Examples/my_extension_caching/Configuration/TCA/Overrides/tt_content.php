<?php

declare(strict_types=1);

use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::registerPlugin(
  'MyExtensionCaching',
  'ConferenceList',
  'my_extension_caching.messages:plugin.conferencelist.title',
  'content-plugin',
);

ExtensionUtility::registerPlugin(
  'MyExtensionCaching',
  'ConferenceSearch',
  'my_extension_caching.messages:plugin.conferencesearch.title',
  'content-plugin',
);
