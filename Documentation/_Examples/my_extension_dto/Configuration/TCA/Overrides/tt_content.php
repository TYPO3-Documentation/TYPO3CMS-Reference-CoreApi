<?php

declare(strict_types=1);

use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::registerPlugin(
  'MyExtensionDto',
  'BmiCalculator',
  'my_extension_dto.messages:plugin.bmicalculator.title',
  'content-plugin',
);
