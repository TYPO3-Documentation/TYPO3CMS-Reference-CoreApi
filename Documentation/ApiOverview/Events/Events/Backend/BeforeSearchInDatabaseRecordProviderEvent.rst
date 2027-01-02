..  include:: /Includes.rst.txt
..  index:: Events; BeforeSearchInDatabaseRecordProviderEvent
..  _BeforeSearchInDatabaseRecordProviderEvent:

===========================================
`BeforeSearchInDatabaseRecordProviderEvent`
===========================================

Use the PSR-14 event
:php:`\TYPO3\CMS\Backend\Search\Event\BeforeSearchInDatabaseRecordProviderEvent`
to change which database records the live search of the backend finds.

A listener can do the following:

*   Exclude tables from the search
*   Limit the search to certain page IDs
*   Change the search query


..  _before-search-in-database-record-provider-event-example:

Example: Exclude a table from the live search
=============================================

..  literalinclude:: _BeforeSearchInDatabaseRecordProviderEvent/_MyEventListener.php
    :caption: EXT:my_extension/Classes/Backend/EventListener/MyEventListener.php


..  _before-search-in-database-record-provider-event-api:

API
===

..  typo3:api-class:: \TYPO3\CMS\Backend\Search\Event\BeforeSearchInDatabaseRecordProviderEvent
