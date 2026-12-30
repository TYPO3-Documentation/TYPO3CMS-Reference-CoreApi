<?php

declare(strict_types=1);

use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::registerPlugin(
  'MyExtensionCrossSite',
  'ConferenceList',
  'my_extension_cross_site.messages:plugin.conferencelist.title',
  'content-plugin',
);
