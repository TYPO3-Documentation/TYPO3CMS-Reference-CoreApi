<?php

return [
  'ctrl' => [
    'title' => 'Conference',
    'label' => 'title',
    'tstamp' => 'tstamp',
    'crdate' => 'crdate',
    'delete' => 'deleted',
    'typeicon_classes' => [
      'default' => 'my-extension-backend-module-conferences',
    ],
  ],
  'columns' => [
    'title' => [
      'label' => 'Title',
      'config' => ['type' => 'input', 'required' => true],
    ],
    'description' => [
      'label' => 'Description',
      'config' => ['type' => 'text'],
    ],
    'published' => [
      'label' => 'Published',
      'config' => ['type' => 'check'],
    ],
  ],
  'types' => [
    '0' => ['showitem' => 'title, description, published'],
  ],
];
