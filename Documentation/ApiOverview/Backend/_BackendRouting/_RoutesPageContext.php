<?php

use MyVendor\MyExtension\Controller\RecordActionController;

return [
  'my_record_action' => [
    'path' => '/my-extension/record-action',
    'target' => RecordActionController::class . '::handleRequest',
    'requestPageContext' => true,
  ],
];
