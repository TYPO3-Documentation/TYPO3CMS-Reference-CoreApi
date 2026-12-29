<?php

declare(strict_types=1);

use MyVendor\MyExtensionValidation\Controller\ConferenceController;
use MyVendor\MyExtensionValidation\Controller\GroupRegistrationController;
use MyVendor\MyExtensionValidation\Controller\RegistrationController;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

defined('TYPO3') or die();

ExtensionUtility::configurePlugin(
  'MyExtensionValidation',
  'ConferenceRegistration',
  [
    ConferenceController::class => ['list', 'new', 'create'],
    RegistrationController::class => ['register'],
    GroupRegistrationController::class => ['register'],
  ],
  [
    ConferenceController::class => ['new', 'create'],
    RegistrationController::class => ['register'],
    GroupRegistrationController::class => ['register'],
  ],
);
