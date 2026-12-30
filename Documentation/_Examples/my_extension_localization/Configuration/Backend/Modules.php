<?php

declare(strict_types=1);

use MyVendor\MyExtensionLocalization\Controller\ConferenceModuleController;

return [
  'my_extension_localization_conferences' => [
    // Content modules inherit the page tree of the main module.
    'parent' => 'content',
    'access' => 'user',
    'path' => '/module/my-extension-localization/conferences',
    'iconIdentifier' => 'content-plugin',
    'labels' => 'my_extension_localization.modules.conferences',
    'extensionName' => 'MyExtensionLocalization',
    'controllerActions' => [
      ConferenceModuleController::class => ['list'],
    ],
  ],
];
