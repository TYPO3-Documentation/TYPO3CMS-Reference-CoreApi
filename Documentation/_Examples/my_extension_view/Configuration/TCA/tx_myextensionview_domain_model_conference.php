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
    'published' => [
      'label' => 'Published',
      'config' => ['type' => 'check'],
    ],
    'conference_date' => [
      'label' => 'Date',
      'config' => ['type' => 'datetime', 'format' => 'date'],
    ],
    'speakers' => [
      'label' => 'Speakers',
      'config' => [
        'type' => 'inline',
        'foreign_table' => 'tx_myextensionview_domain_model_speaker',
        'foreign_field' => 'conference',
      ],
    ],
  ],
  'types' => [
    '0' => ['showitem' => 'title, published, conference_date, speakers'],
  ],
];
