..  include:: /Includes.rst.txt
..  index:: Events; BeforeCacheBustingVersionIsAddedEvent
..  _BeforeCacheBustingVersionIsAddedEvent:

=======================================
`BeforeCacheBustingVersionIsAddedEvent`
=======================================

..  versionadded:: 15.0
    :changelog: feature-103356-1794596531

Use the PSR-14 event
:php:`\TYPO3\CMS\Core\SystemResource\Event\BeforeCacheBustingVersionIsAddedEvent`
to change the version that TYPO3 adds to the URL of a public file, for example
a CSS file of an extension. To leave out the version, set an empty string.

When the version in the URL changes, browsers download the file again. This is
called cache busting. By default, the version is the modification time of the
file.

The event is not dispatched in these cases:

*   The URL is generated without cache busting. See
    `Generating the URL of a public resource in PHP <https://docs.typo3.org/permalink/t3coreapi:resources-public-php>`_.
*   The file belongs to a file storage, such as :folder:`fileadmin`. The
    version of such a file is already a hash of its content.
*   The URL is generated in the Install Tool. The Install Tool always uses the
    modification time.

..  _BeforeCacheBustingVersionIsAddedEvent-example:

Example: Use a hash of the file content as version
==================================================

Some deployments create all files again, for example in a new container. Every
file then has a new modification time, and browsers download all files again.

The following listener creates the version from the content of the file. The
version only changes when the content changes:

..  literalinclude:: /_Examples/my_extension/Classes/EventListener/ContentHashCacheBustingVersion.php
    :caption: EXT:my_extension/Classes/EventListener/ContentHashCacheBustingVersion.php

The listener converts the hash to a number, so that it also works when the
version is part of the file name. The rewrite rules that TYPO3 ships for
Apache and IIS only accept digits there. These options add the version to the
file name:

*   `versionNumberInFilename for the frontend <https://docs.typo3.org/permalink/t3coreapi:typo3confvars-fe-versionnumberinfilename>`_
*   `versionNumberInFilename for the backend <https://docs.typo3.org/permalink/t3coreapi:typo3confvars-be-versionnumberinfilename>`_

..  _BeforeCacheBustingVersionIsAddedEvent-api:

`BeforeCacheBustingVersionIsAddedEvent` API
===========================================

The event has two read-only properties:

*   :php:`$resource`: the public file. Its method :php:`getHash()` returns a
    hash of the file content.
*   :php:`$request`: the current request, or `null` if there is none, for
    example in a console command.

..  typo3:api-class:: \TYPO3\CMS\Core\SystemResource\Event\BeforeCacheBustingVersionIsAddedEvent
