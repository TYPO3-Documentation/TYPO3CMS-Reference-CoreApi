<?php

declare(strict_types=1);

use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::registerPlugin(
  'MyExtensionLocalization',
  'ConferenceProposal',
  'my_extension_localization.messages:plugin.conferenceproposal.title',
  'content-plugin',
);
