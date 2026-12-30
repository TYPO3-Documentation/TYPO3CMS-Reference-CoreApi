<?php

declare(strict_types=1);

use MyVendor\MyExtensionSecurityVoters\Controller\ProjectModuleController;

return [
  'my_extension_security_voters_projects' => [
    'parent' => 'content',
    'position' => ['after' => 'records'],
    'access' => 'projectLead',
    'path' => '/module/my-extension-security-voters/projects',
    'iconIdentifier' => 'module-generic',
    'labels' => 'my_extension_security_voters.modules.projects',
    'inheritNavigationComponentFromMainModule' => false,
    'routes' => [
      '_default' => [
        'target' => ProjectModuleController::class . '::handleRequest',
      ],
    ],
  ],
];
