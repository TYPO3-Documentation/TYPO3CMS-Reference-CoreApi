<?php

return [
  'ctrl' => [
    'title' => 'Record at the root level',
    'label' => 'title',
    'rootLevel' => 1,
  ],
  'columns' => [
    'title' => [
      'label' => 'Title',
      'config' => ['type' => 'input'],
    ],
  ],
  'types' => [
    '0' => ['showitem' => 'title'],
  ],
];
