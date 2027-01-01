<?php

declare(strict_types=1);

use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::registerPlugin(
  'MyExtensionQueries',
  'ConferenceList',
  'my_extension_queries.messages:plugin.conferencelist.title',
  'content-plugin',
);

ExtensionUtility::registerPlugin(
  'MyExtensionQueries',
  'Registration',
  'my_extension_queries.messages:plugin.registration.title',
  'content-plugin',
);
