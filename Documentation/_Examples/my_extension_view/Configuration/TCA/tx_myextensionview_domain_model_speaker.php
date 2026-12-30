<?php

return [
  'ctrl' => [
    'title' => 'Speaker',
    'label' => 'name',
    'tstamp' => 'tstamp',
    'crdate' => 'crdate',
  ],
  'columns' => [
    'name' => [
      'label' => 'Name',
      'config' => ['type' => 'input', 'required' => true],
    ],
    'conference' => [
      'config' => ['type' => 'passthrough'],
    ],
  ],
  'types' => [
    '0' => ['showitem' => 'name'],
  ],
];
