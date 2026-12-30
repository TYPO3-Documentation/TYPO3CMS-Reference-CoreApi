<?php

return [
  'ctrl' => [
    'title' => 'Location',
    'label' => 'name',
    'tstamp' => 'tstamp',
    'crdate' => 'crdate',
    'delete' => 'deleted',
    'languageField' => 'sys_language_uid',
    'transOrigPointerField' => 'l10n_parent',
    'transOrigDiffSourceField' => 'l10n_diffsource',
    'enablecolumns' => [
      'disabled' => 'hidden',
    ],
  ],
  'columns' => [
    'name' => [
      'label' => 'Name',
      'config' => ['type' => 'input', 'required' => true],
    ],
  ],
  'types' => [
    '0' => [
      'showitem' => 'name, sys_language_uid, l10n_parent, hidden',
    ],
  ],
];
