..  include:: /Includes.rst.txt
..  index:: Events; ModifyLoadedPageTsConfigEvent
..  _ModifyLoadedPageTsConfigEvent:

===============================
`ModifyLoadedPageTsConfigEvent`
===============================

Use the PSR-14 event
:php:`\TYPO3\CMS\Core\TypoScript\IncludeTree\Event\ModifyLoadedPageTsConfigEvent`
to add or change :ref:`page TSconfig <t3tsref:pagetoplevelobjects>`
after TYPO3 has loaded it for a page.

The event also provides the root line of the page, so that the changes can
depend on the position of the page in the page tree.

..  _modify-loaded-page-ts-config-event-example:

Example
=======

..  literalinclude:: _ModifyLoadedPageTsConfigEvent/_MyEventListener.php
    :caption: EXT:my_extension/Classes/Configuration/EventListener/MyEventListener.php

..  _modify-loaded-page-ts-config-event-api:

API
===

..  typo3:api-class:: \TYPO3\CMS\Core\TypoScript\IncludeTree\Event\ModifyLoadedPageTsConfigEvent
