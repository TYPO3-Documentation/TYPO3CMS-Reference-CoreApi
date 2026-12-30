<?php

return [
  'ctrl' => [
    'title' => 'Speaker',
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
