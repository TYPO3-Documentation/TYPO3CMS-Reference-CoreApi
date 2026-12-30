<?php

return [
  'ctrl' => [
    'title' => 'Talk',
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
    'conference' => [
      'label' => 'Conference',
      'config' => [
        'type' => 'select',
        'renderType' => 'selectSingle',
        'foreign_table' => 'tx_myextensionrouting_domain_model_conference',
        'required' => true,
      ],
    ],
  ],
  'types' => [
    '0' => ['showitem' => 'title, slug, conference, hidden'],
  ],
];
