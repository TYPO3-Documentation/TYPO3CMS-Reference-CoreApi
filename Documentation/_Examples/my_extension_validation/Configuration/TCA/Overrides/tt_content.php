<?php

declare(strict_types=1);

use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::registerPlugin(
  'MyExtensionValidation',
  'ConferenceRegistration',
  'my_extension_validation.messages:plugin.conferenceregistration.title',
  'content-plugin',
);
