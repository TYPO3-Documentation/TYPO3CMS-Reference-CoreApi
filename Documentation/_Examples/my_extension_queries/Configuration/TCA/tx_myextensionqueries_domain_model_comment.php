<?php

return [
  'ctrl' => [
    'title' => 'Comment',
    'label' => 'text',
    'tstamp' => 'tstamp',
    'crdate' => 'crdate',
    'delete' => 'deleted',
  ],
  'columns' => [
    'text' => [
      'label' => 'Text',
      'config' => ['type' => 'input', 'required' => true],
    ],
  ],
  'types' => [
    '0' => ['showitem' => 'text'],
  ],
];
