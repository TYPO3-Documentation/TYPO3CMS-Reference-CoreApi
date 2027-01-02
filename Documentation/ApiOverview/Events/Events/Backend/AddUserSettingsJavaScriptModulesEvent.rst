..  include:: /Includes.rst.txt
..  index:: Events; AddUserSettingsJavaScriptModulesEvent
..  _AddUserSettingsJavaScriptModulesEvent:

=======================================
`AddUserSettingsJavaScriptModulesEvent`
=======================================

Use the PSR-14 event
:php:`\TYPO3\CMS\Backend\Event\AddUserSettingsJavaScriptModulesEvent` to load
your own JavaScript modules in the user settings of the backend.

If you add a custom field to the user settings, use such a module to handle its
JavaScript events. Do not use inline JavaScript.

..  _AddUserSettingsJavaScriptModulesEvent-example:

Example: Load a JavaScript module in the user settings
======================================================

..  literalinclude:: _AddUserSettingsJavaScriptModulesEvent/_MyEventListener.php
    :caption: EXT:my_extension/Classes/UserSettings/EventListener/MyEventListener.php


..  _AddUserSettingsJavaScriptModulesEvent-api:

API
===

..  typo3:api-class:: \TYPO3\CMS\Backend\Event\AddUserSettingsJavaScriptModulesEvent
