<?php

declare(strict_types=1);

use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::registerPlugin(
  'MyExtensionRouting',
  'Conferences',
  'my_extension_routing.messages:plugin.conferences.title',
  'content-plugin',
);

ExtensionUtility::registerPlugin(
  'MyExtensionRouting',
  'Archive',
  'my_extension_routing.messages:plugin.archive.title',
  'content-plugin',
);
