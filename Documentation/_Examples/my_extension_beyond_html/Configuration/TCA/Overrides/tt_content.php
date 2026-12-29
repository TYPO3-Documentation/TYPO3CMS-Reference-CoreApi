<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

$contentType = ExtensionUtility::registerPlugin(
  'MyExtensionBeyondHtml',
  'ConferenceList',
  'my_extension_beyond_html.messages:plugin.conferencelist.title',
  'content-plugin',
  flexForm: 'FILE:EXT:my_extension_beyond_html/Configuration/FlexForms/ConferenceList.xml',
);

ExtensionManagementUtility::addToAllTCAtypes(
  'tt_content',
  'pages, recursive',
  $contentType,
  'after:pi_flexform',
);
