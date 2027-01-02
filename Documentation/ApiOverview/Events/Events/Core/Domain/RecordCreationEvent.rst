..  include:: /Includes.rst.txt
..  index:: Events; RecordCreationEvent
..  _RecordCreationEvent:

=====================
`RecordCreationEvent`
=====================

Use the PSR-14 event :php:`\TYPO3\CMS\Core\Domain\Event\RecordCreationEvent`
to change the properties of a
`record object <https://docs.typo3.org/permalink/t3coreapi:database-records>`_
before TYPO3 creates it.

A record object represents a database record based on its TCA. It is usually
used in the frontend, in Fluid templates. TYPO3 converts the raw database values
to objects, for example:

*   Related records, which implement
    :php-short:`\TYPO3\CMS\Core\Domain\RecordInterface`
*   :php-short:`\TYPO3\CMS\Core\Resource\FileReference`
*   :php:`\TYPO3\CMS\Core\Resource\Folder`
*   :php:`\DateTimeImmutable`

TYPO3 does not know the meaning of custom fields. Examples are an input field
with a latitude and longitude, or user settings in a field of the TCA type
`json <https://docs.typo3.org/permalink/t3tca:columns-json>`_. In a listener,
you can convert such values yourself. You can also change the properties that
TYPO3 has already converted.

A listener can also create the complete record object and pass it to
:php:`setRecord()`. The object must implement
:php:`\TYPO3\CMS\Core\Domain\RecordInterface`. TYPO3 then does not call any
further listeners, because the event is stoppable.

..  _RecordCreationEvent-example:

Example: Create a coordinates object from a field value
=======================================================

The event listener class, using the PHP attribute :php:`#[AsEventListener]` for
registration, creates a :php:`Coordinates` object based on the field value of
the :php:`coordinates` field for the custom :php:`maps` content type.

..  literalinclude:: _RecordCreationEvent/_MyEventListener.php
    :caption: EXT:my_extension/Classes/Domain/EventListener/MyEventListener.php

The model could for example look like this:

..  literalinclude:: _RecordCreationEvent/_Coordinates.php
    :caption: EXT:my_extension/Classes/Domain/Model/Coordinates.php

..  _RecordCreationEvent-api:

API
===

..  typo3:api-class:: \TYPO3\CMS\Core\Domain\Event\RecordCreationEvent

..  important::

    The event operates on the :php-short:`\TYPO3\CMS\Core\Domain\RecordInterface`
    instead of an actual implementation. This way, extension authors are able
    to set custom records, implementing the interface.
