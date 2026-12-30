<?php

return [
  'ctrl' => [
    'title' => 'Record with definitions of the system fields',
    'label' => 'title',
    'tstamp' => 'tstamp',
    'crdate' => 'crdate',
    'delete' => 'deleted',
    'sortby' => 'sorting',
    'enablecolumns' => [
      'disabled' => 'hidden',
      'starttime' => 'starttime',
      'endtime' => 'endtime',
      'fe_group' => 'fe_group',
    ],
    'editlock' => 'editlock',
    'descriptionColumn' => 'description',
  ],
  'columns' => [
    'title' => [
      'label' => 'Title',
      'config' => ['type' => 'input'],
    ],
    'tstamp' => ['config' => ['type' => 'passthrough']],
    'crdate' => ['config' => ['type' => 'passthrough']],
    'deleted' => ['config' => ['type' => 'passthrough']],
    'sorting' => ['config' => ['type' => 'passthrough']],
  ],
  'types' => [
    '0' => ['showitem' => 'title'],
  ],
];
