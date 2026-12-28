<?php

declare(strict_types=1);

use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::registerPlugin(
  'MyExtensionUpload',
  'ConferenceUpload',
  'my_extension_upload.messages:plugin.conferenceupload.title',
  'content-plugin',
);
