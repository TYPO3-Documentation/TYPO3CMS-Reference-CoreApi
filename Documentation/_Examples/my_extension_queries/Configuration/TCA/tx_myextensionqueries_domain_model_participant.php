<?php

return [
  'ctrl' => [
    'title' => 'Participant',
    'label' => 'email',
    'tstamp' => 'tstamp',
    'crdate' => 'crdate',
    'delete' => 'deleted',
  ],
  'columns' => [
    'email' => [
      'label' => 'Email',
      'config' => ['type' => 'email', 'required' => true],
    ],
  ],
  'types' => [
    '0' => ['showitem' => 'email'],
  ],
];
