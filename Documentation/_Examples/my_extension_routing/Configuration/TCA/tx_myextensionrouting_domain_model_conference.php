<?php

return [
  'ctrl' => [
    'title' => 'Conference',
    'label' => 'title',
    'tstamp' => 'tstamp',
    'crdate' => 'crdate',
    'delete' => 'deleted',
    'enablecolumns' => [
      'disabled' => 'hidden',
    ],
  ],
  'columns' => [
    'title' => [
      'label' => 'Title',
      'config' => ['type' => 'input', 'required' => true],
    ],
    'slug' => [
      'label' => 'URL segment',
      'config' => [
        'type' => 'slug',
        'generatorOptions' => [
          'fields' => ['title'],
        ],
        'eval' => 'uniqueInSite',
      ],
    ],
    'conference_date' => [
      'label' => 'Date',
      'config' => ['type' => 'datetime', 'format' => 'date'],
    ],
    'status' => [
      'label' => 'Status',
      'config' => [
        'type' => 'select',
        'renderType' => 'selectSingle',
        'items' => [
          ['label' => 'Upcoming', 'value' => 1],
          ['label' => 'Running', 'value' => 2],
          ['label' => 'Past', 'value' => 3],
        ],
        'default' => 1,
      ],
    ],
  ],
  'types' => [
    '0' => ['showitem' => 'title, slug, conference_date, status, hidden'],
  ],
];
