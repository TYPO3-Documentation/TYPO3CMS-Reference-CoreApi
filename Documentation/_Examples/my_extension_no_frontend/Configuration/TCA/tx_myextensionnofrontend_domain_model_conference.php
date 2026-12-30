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
  ],
  'types' => [
    '0' => [
      'showitem' => 'title, published, conference_date, sys_language_uid,
        l10n_parent, hidden, starttime, endtime, fe_group',
    ],
  ],
];
