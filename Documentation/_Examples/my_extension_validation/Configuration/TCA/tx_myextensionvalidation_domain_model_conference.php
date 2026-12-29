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
      'config' => ['type' => 'input', 'required' => true],
    ],
    'start_date' => [
      'label' => 'Start date',
      'config' => [
        'type' => 'datetime',
        'format' => 'date',
        'required' => true,
      ],
    ],
    'end_date' => [
      'label' => 'End date',
      'config' => [
        'type' => 'datetime',
        'format' => 'date',
        'required' => true,
      ],
    ],
    'speaker' => [
      'label' => 'Speaker',
      'config' => ['type' => 'input'],
    ],
    'available_seats' => [
      'label' => 'Available seats',
      'config' => ['type' => 'number'],
    ],
  ],
  'types' => [
    '0' => [
      'showitem' => 'title, start_date, end_date, speaker, available_seats',
    ],
  ],
];
