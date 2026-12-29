<?php

return [
  'ctrl' => [
    'title' => 'Measurements',
    'label' => 'height',
    'tstamp' => 'tstamp',
    'crdate' => 'crdate',
  ],
  'columns' => [
    'height' => [
      'label' => 'Height in centimeters',
      'config' => ['type' => 'number'],
    ],
    'weight' => [
      'label' => 'Weight in kilograms',
      'config' => ['type' => 'number'],
    ],
  ],
  'types' => [
    '0' => ['showitem' => 'height, weight'],
  ],
];
