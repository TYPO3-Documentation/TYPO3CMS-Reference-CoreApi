<?php

return [
  'ctrl' => [
    'title' => 'Conference',
    'label' => 'title',
    'tstamp' => 'tstamp',
    'crdate' => 'crdate',
    'delete' => 'deleted',
    'languageField' => 'sys_language_uid',
    'transOrigPointerField' => 'l10n_parent',
    'transOrigDiffSourceField' => 'l10n_diffsource',
    'enablecolumns' => [
      'disabled' => 'hidden',
      'starttime' => 'starttime',
      'endtime' => 'endtime',
      'fe_group' => 'fe_group',
    ],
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
    'seats' => [
      'label' => 'Seats',
      'config' => ['type' => 'number'],
    ],
    'location' => [
      'label' => 'Location',
      'config' => [
        'type' => 'select',
        'renderType' => 'selectSingle',
        'foreign_table' => 'tx_myextensionqueries_domain_model_location',
        'items' => [
          ['label' => '', 'value' => 0],
        ],
        'default' => 0,
      ],
    ],
    'comments' => [
      'label' => 'Comments',
      'config' => [
        'type' => 'inline',
        'foreign_table' => 'tx_myextensionqueries_domain_model_comment',
        'foreign_field' => 'conference',
        'foreign_sortby' => 'sorting',
      ],
    ],
    'speakers' => [
      'label' => 'Speakers',
      'config' => [
        'type' => 'select',
        'renderType' => 'selectMultipleSideBySide',
        'foreign_table' => 'tx_myextensionqueries_domain_model_speaker',
        'MM' => 'tx_myextensionqueries_conference_speaker_mm',
      ],
    ],
  ],
  'types' => [
    '0' => [
      'showitem' => 'title, published, conference_date, seats, location,
        comments, speakers, sys_language_uid, l10n_parent, hidden, starttime,
        endtime, fe_group',
    ],
  ],
];
