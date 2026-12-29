<?php

declare(strict_types=1);

use MyVendor\MyExtensionBackendModule\Controller\CommentModerationController;
use MyVendor\MyExtensionBackendModule\Controller\ConferenceModuleController;

return [
  'my_extension_backend_module_conferences' => [
    'parent' => 'content',
    'position' => ['after' => 'records'],
    'access' => 'user',
    'path' => '/module/my-extension-backend-module/conferences',
    'iconIdentifier' => 'my-extension-backend-module-conferences',
    'labels' => 'my_extension_backend_module.modules.conferences',
    // Content modules show the page tree by default. This one does not.
    'inheritNavigationComponentFromMainModule' => false,
    'extensionName' => 'MyExtensionBackendModule',
    'controllerActions' => [
      ConferenceModuleController::class => [
        'list',
      ],
    ],
  ],
  'my_extension_backend_module_moderation' => [
    // Content modules inherit the page tree of the main module.
    'parent' => 'content',
    'position' => ['after' => 'my_extension_backend_module_conferences'],
    'access' => 'user',
    'path' => '/module/my-extension-backend-module/moderation',
    'iconIdentifier' => 'my-extension-backend-module-moderation',
    'labels' => 'my_extension_backend_module.modules.moderation',
    'extensionName' => 'MyExtensionBackendModule',
    'controllerActions' => [
      CommentModerationController::class => [
        'list',
        'answer',
        'createAnswer',
      ],
    ],
  ],
];
