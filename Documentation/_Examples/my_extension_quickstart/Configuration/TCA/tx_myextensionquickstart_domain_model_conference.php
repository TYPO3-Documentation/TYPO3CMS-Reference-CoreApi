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
      'config' => [
        'type' => 'input',
        'required' => true,
      ],
    ],
    'slug' => [
      'label' => 'URL segment',
      'config' => [
        'type' => 'slug',
        'generatorOptions' => [
          'fields' => ['title'],
        ],
        'fallbackCharacter' => '-',
        'eval' => 'uniqueInPid',
      ],
    ],
    'description' => [
      'label' => 'Description',
      'config' => [
        'type' => 'text',
        'enableRichtext' => true,
      ],
    ],
    'conference_date' => [
      'label' => 'Date',
      'config' => [
        'type' => 'datetime',
        'format' => 'date',
      ],
    ],
  ],
  'types' => [
    '0' => ['showitem' => 'title, slug, description, conference_date'],
  ],
];
