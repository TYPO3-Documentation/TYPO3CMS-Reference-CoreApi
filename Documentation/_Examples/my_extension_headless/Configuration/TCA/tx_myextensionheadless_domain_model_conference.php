<?php

return [
  'ctrl' => [
    'title' => 'Conference',
    'label' => 'title',
    'tstamp' => 'tstamp',
    'crdate' => 'crdate',
    'default_sortby' => 'title',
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
    'seats_left' => [
      'label' => 'Seats left',
      'config' => ['type' => 'number'],
    ],
  ],
  'types' => [
    '0' => ['showitem' => 'title, description, seats_left'],
  ],
];
