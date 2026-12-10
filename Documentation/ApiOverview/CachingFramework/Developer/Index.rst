..  include:: /Includes.rst.txt

..  _caching-developer:

=====================
Developer information
=====================

This chapter is aimed at extension authors who want to use the caching
framework for their needs. It is about how to use the framework properly. For
details about its inner working, please refer to the
:ref:`section about architecture <caching-architecture>`.

Example usages can be found throughout the TYPO3 Core, in particular in the
system extensions `core` and `extbase`.

..  _caching-developer-usage:
..  _caching-developer-registration:

Cache registration
==================

Registration of a new cache should be done in an extension's
:ref:`ext_localconf.php <ext-localconf-php>`. The example below defines an empty
sub-array in `cacheConfigurations`. Neither *frontend* nor *backend* are
defined: The cache manager will choose the default
:ref:`variable frontend <caching-frontend-variable>` and the
:ref:`database backend <caching-backend-db>` by default.

..  literalinclude:: _init.php
    :caption: EXT:my_extension/ext_localconf.php

..  tip::
    The null coalescing assignment operator (:php:`??=`) check is used to
    enable administrators to overwrite configuration of caches in
    :ref:`config/system/settings.php <configuration-files>`. During
    :ref:`bootstrap <bootstrapping>`, any :file:`ext_localconf.php` is loaded
    **after** :file:`config/system/settings.php` and
    :file:`config/system/additional.php` are loaded, so it is important to make
    sure that the administrator did not already set any configuration of the
    extension's cache.

If special settings are needed, for example, a specific backend (like the
:ref:`transient memory backend <caching-backend-transient>`), it can be defined
with an additional line below the cache array declaration. The extension
documentation should hint an integrator about specific caching needs or setups
in this case.

..  tip::
    Extensions should not force specific settings, therefore the null coalescing
    assignment operator (:php:`??=`) is used to allow administrators to
    overwrite those settings. It is recommended to set up a cache configuration
    with sane defaults, but administrators should always be able to overwrite
    them for whatever reason.

..  literalinclude:: _transient.php
    :caption: EXT:my_extension/ext_localconf.php

..  _caching-developer-example:
..  _caching-developer-access:

Using the cache
===============

Use the :file:`Services.yaml` file and the  `#[Autowire]` attribute to
use the caching framework in your own extensions.

First, define your new cache as a service inside your extension ( see
`dependency injection configuration in your extension
<https://docs.typo3.org/permalink/t3coreapi:configure-dependency-injection-in-extensions>`_):

..  literalinclude:: _Services.yaml
    :caption: EXT:my_extension/Configuration/Services.yaml
    :emphasize-lines: 4

The cache identifier in the example is `myext_mycache`, the key under which
:file:`ext_localconf.php` configures the cache. The service that returns the
cache has the ID `cache.myext_mycache`. TYPO3 Core names its cache services
the same way, `cache.` followed by the cache identifier, for example
`cache.rootline` for the cache `rootline`. Choose an identifier that is unique
and says what the cache is for.

Then inject your new cache service in your class using a constructor
argument. Every cache is a service of type
:php-short:`\TYPO3\CMS\Core\Cache\Frontend\FrontendInterface`, so using only
:php-short:`\TYPO3\CMS\Core\Cache\Frontend\FrontendInterface` as a constructor
argument means the autowiring process cannot identify our cache. Identify it by
adding an `autowire attribute
<https://docs.typo3.org/permalink/t3coreapi:dependency-injection-autowire>`_
with the ID of the cache service as an attribute argument:


..  literalinclude:: _MyClass.php
    :caption: EXT:my_extension/Classes/MyClass.php
    :emphasize-lines: 11

..  tip::
    It is not necessary to first call :php:`$this->cache->has()` before accessing cache
    entries because :php:`$this->cache->get()` returns :php:`false`
    if no entry exists.

It is also possible to identify our cache by adding the name of the cache
service to :file:`Configuration/Services.yaml`. You will then not need to use
the attribute in your class:

..  literalinclude:: _Services_autowiring.yaml
    :caption: EXT:my_extension/Configuration/Services.yaml
    :emphasize-lines: 5-7


:yaml:`@cache.myext_mycache` refers to the cache service defined above. Read
`how to configure dependency injection in extensions
<https://docs.typo3.org/permalink/t3coreapi:dependency-injection-in-extensions>`_.

..  note::
    If you change dependency injection configuration in
    :file:`Configuration/Services.yaml` or in an attribute, make sure you
    flush the cache afterwards via :guilabel:`System > Maintenance` or by using the
    `console command
    <https://docs.typo3.org/permalink/t3coreapi:symfony-console-commands>`_
    `cache:flush`:

    ..  include:: /_includes/CliCacheFlush.rst.txt


..  _caching-developer-cache-tags:

Working with cache tags
=======================

The frontend cache collector API is available as a PSR-7 request attribute to
collect cache tags and their corresponding lifetime. Find more information in
the chapter
:ref:`Frontend cache collector
<typo3-request-attribute-frontend-cache-collector>`.

..  _caching-developer-cache-tags-files:

Cache tags for files and folders
--------------------------------

..  versionadded:: 14.2
    :changelog: feature-102430-1700581800

Tag a cache entry that shows a file with `sys_file_<uid>`, and one that shows
the metadata of a file with `sys_file_metadata_<uid>`. TYPO3 Core flushes both
tags when an editor works on the file in the :guilabel:`File > Media` module.
A page that renders the file then leaves the cache on its own.

TYPO3 flushes `sys_file_<uid>` when the content of the file changes, and when
the file is deleted, moved, renamed, or replaced. A rename or a move of a
folder flushes the tag of every file in it, including the files of its
subfolders. A change of the metadata flushes `sys_file_metadata_<uid>` and the
`sys_file_<uid>` tag of the file it belongs to.

Adding a file flushes nothing, because no cache entry can refer to it yet.

This needs the `frontend.cache.autoTagging` feature toggle, the same one that
:ref:`automatic cache tagging
<extbase-caching-cachetags-featureflag>` needs. While the toggle is off, TYPO3
flushes none of these tags.
