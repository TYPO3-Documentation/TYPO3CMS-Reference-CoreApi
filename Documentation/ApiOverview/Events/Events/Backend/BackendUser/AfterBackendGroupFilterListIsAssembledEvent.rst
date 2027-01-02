..  include:: /Includes.rst.txt
..  index:: Events; AfterBackendGroupFilterListIsAssembledEvent
..  _AfterBackendGroupFilterListIsAssembledEvent:

=============================================
`AfterBackendGroupFilterListIsAssembledEvent`
=============================================

..  versionadded:: 14.0

Use the PSR-14 event
:php:`\TYPO3\CMS\Beuser\Event\AfterBackendGroupFilterListIsAssembledEvent`
to change the list of user groups that the backend module for users offers as a
filter.

The event is dispatched after TYPO3 has created this list. In the module,
the list is used to show only the users of one group.

..  note::
    This is a sensitive area in terms of security. Please ensure that you
    are not introducing any breach of security when using this event, for example,
    by revealing restricted information.

..  _after-backend-group-filter-list-is-assembled-event-example:

Example: Remove the last group from the group filter
====================================================

..  literalinclude:: _AfterBackendGroupFilterListIsAssembledEvent/_MyEventListener.php
    :caption: EXT:my_extension/Classes/Backend/EventListener/MyEventListener.php

..  _after-backend-group-filter-list-is-assembled-event-api:

API
===

..  typo3:api-class:: \TYPO3\CMS\Beuser\Event\AfterBackendGroupFilterListIsAssembledEvent
