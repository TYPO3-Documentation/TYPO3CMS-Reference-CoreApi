<?php

return [
  'ctrl' => [
    'title' => 'Conference',
    'label' => 'title',
    'tstamp' => 'tstamp',
    'crdate' => 'crdate',
  ],
  'columns' => [
    'title' => [
      'label' => 'Title',
      'config' => [
        'type' => 'input',
        'required' => true,
      ],
    ],
    'logo' => [
      'label' => 'Logo',
      'config' => [
        'type' => 'file',
        'maxitems' => 1,
        'allowed' => ['jpg', 'jpeg', 'png'],
      ],
    ],
    'impressions' => [
      'label' => 'Impressions',
      'config' => [
        'type' => 'file',
        'allowed' => ['jpg', 'jpeg', 'png'],
      ],
    ],
  ],
  'types' => [
    '0' => ['showitem' => 'title, logo, impressions'],
  ],
];
