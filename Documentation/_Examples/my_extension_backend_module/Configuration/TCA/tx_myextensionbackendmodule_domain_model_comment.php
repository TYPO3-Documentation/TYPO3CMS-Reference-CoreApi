<?php

return [
  'ctrl' => [
    'title' => 'Comment',
    'label' => 'text',
    'tstamp' => 'tstamp',
    'crdate' => 'crdate',
    'delete' => 'deleted',
    'typeicon_classes' => [
      'default' => 'my-extension-backend-module-moderation',
    ],
    'enablecolumns' => [
      'disabled' => 'hidden',
    ],
    'languageField' => 'sys_language_uid',
    'transOrigPointerField' => 'l10n_parent',
  ],
  'columns' => [
    'author' => [
      'label' => 'Author',
      'config' => ['type' => 'input'],
    ],
    'text' => [
      'label' => 'Text',
      'config' => ['type' => 'text', 'required' => true],
    ],
    'reply_to' => [
      'label' => 'Answer to',
      'config' => [
        'type' => 'group',
        'allowed' => 'tx_myextensionbackendmodule_domain_model_comment',
        'relationship' => 'manyToOne',
      ],
    ],
  ],
  'types' => [
    '0' => ['showitem' => 'author, text, reply_to, hidden'],
  ],
];
