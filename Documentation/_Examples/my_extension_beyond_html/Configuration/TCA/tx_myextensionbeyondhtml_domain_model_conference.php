<?php

return [
  'ctrl' => [
    'title' => 'Conference',
    'label' => 'title',
    'tstamp' => 'tstamp',
    'crdate' => 'crdate',
    'default_sortby' => 'conference_date',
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
    'region' => [
      'label' => 'Region',
      'config' => ['type' => 'input'],
    ],
    'conference_date' => [
      'label' => 'Date',
      'config' => ['type' => 'datetime'],
    ],
    'seats' => [
      'label' => 'Seats',
      'config' => ['type' => 'number'],
    ],
    'registrations' => [
      'label' => 'Registrations',
      'config' => ['type' => 'number'],
    ],
  ],
  'types' => [
    '0' => [
      'showitem' => 'title, description, region, conference_date, seats,'
        . ' registrations',
    ],
  ],
];
