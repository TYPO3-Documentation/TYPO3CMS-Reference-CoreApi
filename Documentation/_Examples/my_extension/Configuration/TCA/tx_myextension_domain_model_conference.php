<?php

return [
  'ctrl' => [
    'title' => 'Conference',
    'label' => 'title',
    'tstamp' => 'tstamp',
    'crdate' => 'crdate',
  ],
  'columns' => [
    'title' => [
      'label' => 'Title',
      'config' => ['type' => 'input'],
    ],
    'tstamp' => [
      'config' => ['type' => 'passthrough'],
    ],
    'crdate' => [
      'config' => ['type' => 'passthrough'],
    ],
  ],
  'types' => [
    '0' => ['showitem' => 'title'],
  ],
];
