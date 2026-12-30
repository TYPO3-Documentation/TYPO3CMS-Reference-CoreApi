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
    ],
  ],
  'columns' => [
    'title' => [
      'label' => 'Title',
      'config' => ['type' => 'input', 'required' => true],
    ],
    'location' => [
      'label' => 'Location',
      'config' => [
        'type' => 'select',
        'renderType' => 'selectSingle',
        'foreign_table' => 'tx_myextensioncaching_domain_model_location',
        'items' => [
          ['label' => '', 'value' => 0],
        ],
        'default' => 0,
      ],
    ],
  ],
  'types' => [
    '0' => [
      'showitem' => 'title, location, sys_language_uid, l10n_parent, hidden,
        starttime, endtime',
    ],
  ],
];
