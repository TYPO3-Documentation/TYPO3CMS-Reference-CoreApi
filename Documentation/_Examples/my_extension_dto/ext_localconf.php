<?php

declare(strict_types=1);

use MyVendor\MyExtensionDto\Controller\CalculatorController;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::configurePlugin(
  'MyExtensionDto',
  'BmiCalculator',
  [
    CalculatorController::class => ['form', 'result'],
  ],
  // Both actions use the session of the visitor and must not be cached
  [
    CalculatorController::class => ['form', 'result'],
  ],
);
