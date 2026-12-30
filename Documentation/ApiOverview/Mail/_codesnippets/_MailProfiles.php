<?php

$GLOBALS['TYPO3_CONF_VARS']['MAIL']['transport'] = 'smtp';
$GLOBALS['TYPO3_CONF_VARS']['MAIL']['transport_smtp_server']
  = 'smtp.example.org:587';
$GLOBALS['TYPO3_CONF_VARS']['MAIL']['transport_smtp_username'] = 'website';
$GLOBALS['TYPO3_CONF_VARS']['MAIL']['transport_smtp_password'] = 'cooLSecret';
$GLOBALS['TYPO3_CONF_VARS']['MAIL']['defaultMailFromAddress']
  = 'noreply@example.org';
$GLOBALS['TYPO3_CONF_VARS']['MAIL']['defaultMailFromName'] = 'Example';

$GLOBALS['TYPO3_CONF_VARS']['MAIL']['profiles']['newsletter'] = [
  'transport_smtp_server' => 'smtp.newsletter-provider.example:587',
  'transport_smtp_username' => 'newsletter',
  'transport_smtp_password' => 'anotherSecret',
  'defaultMailFromAddress' => 'news@example.org',
];
