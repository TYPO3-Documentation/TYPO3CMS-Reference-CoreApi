<?php

return [
  'ctrl' => [
    'title' => 'Location',
    'label' => 'name',
    'tstamp' => 'tstamp',
    'crdate' => 'crdate',
    'delete' => 'deleted',
  ],
  'columns' => [
    'name' => [
      'label' => 'Name',
      'config' => ['type' => 'input', 'required' => true],
    ],
  ],
  'types' => [
    '0' => ['showitem' => 'name'],
  ],
];
