..  include:: /Includes.rst.txt
..  index:: Events; ModifyUrlForCanonicalTagEvent
..  _ModifyUrlForCanonicalTagEvent:


===============================
`ModifyUrlForCanonicalTagEvent`
===============================

With the PSR-14 event :php:`\TYPO3\CMS\Seo\Event\ModifyUrlForCanonicalTagEvent`
the URL for the :html:`href` attribute of the canonical tag can be altered or
emptied.

This event is being dispatched after the standard functionality has been
executed, such as fetching the URL from the page properties. Effectively,
this also means that :php:`getUrl()` might already return a non-empty
string.

..  note::
    The event is even dispatched in case the canonical tag generation is
    disabled via TypoScript
    (:ref:`disableCanonical <t3tsref:setup-config-disableCanonical>`) or via
    the page property :sql:`no_index`. If disabled, the
    :php:`\TYPO3\CMS\Seo\Exception\CanonicalGenerationDisabledException` is
    thrown. The exception is caught and transferred to the event, allowing
    listeners to determine whether the generation is disabled, using the
    :php:`getCanonicalGenerationDisabledException()` method, which either
    returns the exception with the corresponding reason or :php:`null`.

..  versionchanged:: 15.0
    :changelog: feature-101388-1795073742

    An uncached plugin can replace the URL that a listener has set, see
    `Setting the canonical URL in an uncached plugin <https://docs.typo3.org/permalink/t3coreapi:canonicalapi-uncached-plugin>`_.

TYPO3 dispatches the event while it generates the cached part of the page. If the
page comes from the page cache, the event is not dispatched.

..  _modify-url-for-canonical-tag-event-example:

Example: Change the host of the canonical URL
=============================================

Changing the host of the current request and setting it as canonical:

..  literalinclude:: _ModifyUrlForCanonicalTagEvent/_MyEventListener.php
    :caption: EXT:my_extension/Classes/Seo/EventListener/MyEventListener.php


..  _modify-url-for-canonical-tag-event-api:

API
===

..  typo3:api-class:: \TYPO3\CMS\Seo\Event\ModifyUrlForCanonicalTagEvent
