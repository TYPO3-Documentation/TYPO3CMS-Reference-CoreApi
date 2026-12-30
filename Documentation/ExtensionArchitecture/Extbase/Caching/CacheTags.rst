:navigation-title: Cache tags

..  include:: /Includes.rst.txt
..  index:: pair: Extbase; Cache tags
..  _extbase-caching-cachetags:

==========================================================
Cache tags for Extbase plugins and repository auto-tagging
==========================================================

A cached plugin is fast, but its output must be refreshed when the records it
shows change — otherwise visitors keep seeing stale data. The wrong fix is to
disable the cache (see
:ref:`Non-cacheable Extbase plugin actions <extbase-caching-noncacheable>`); the
right one is to let the cache stay, and *invalidate* the caches of affected
pages when a record changes.

Cache tags are how TYPO3 does that. Each page-cache entry can be tagged with the
records it depends on; clearing a tag flushes every page tagged with it. Extbase
can attach these tags for you automatically, so that saving a record through a
repository refreshes exactly the pages that display it.

..  contents:: On this page
    :local:
    :depth: 1

..  seealso::

    This page covers only how Extbase produces and uses cache tags. For the
    tagging mechanism itself — how the page cache stores tags and how flushing by
    tag works — see `Working with cache tags <https://docs.typo3.org/permalink/t3coreapi:caching-developer-cache-tags>`_.


..  _extbase-caching-cachetags-autotagging:

Automatic cache tagging of Extbase repository results
=====================================================

When a repository query reads records, Extbase can tag the current page cache
entry with each record it returned. The tag identifies the table and the record
by :abbr:`UID (unique identifier, the primary key of a TYPO3 database record)`,
in the form:

..  code-block:: none

    <tablename>_<uid>

For a conference with UID 42 in the table
:sql:`tx_myextensioncaching_domain_model_conference`, the tag is
:sql:`tx_myextensioncaching_domain_model_conference_42`. The page that rendered
the conference list is tagged with one such tag per conference it displayed. The
same happens for related records that Extbase loads, such as the location of a
conference, so you do not have to tag them yourself.

Each tag also carries a lifetime: a default lifetime is attached, and it is
shortened when the record has a :sql:`starttime` or :sql:`endtime`, so the page
cache expires no later than the record's own visibility window.

Because the tagging is driven by what the query actually returned, you do not
maintain any tag list yourself: change a record of the list, and clearing its tag
flushes the list page automatically.

A record that does not exist yet has no such tag. For the repository methods
:php:`findAll()`, :php:`findBy()`, :php:`findOneBy()`, :php:`count()`, and
:php:`countAll()`, Extbase therefore adds a second tag for each storage page:

..  code-block:: none

    <tablename>_pid_<pid>

Without a storage page, :php:`findAll()` and :php:`countAll()` add the name of
the table instead. A new conference flushes these tags, so it appears in a list
that uses one of these methods. A query of
your own that you build with :php:`createQuery()` gets **no** such tag, see
:ref:`Adding cache tags manually <extbase-caching-cachetags-manual>`.


..  _extbase-caching-cachetags-featureflag:

Enabling automatic cache tagging in Extbase
===========================================

Automatic tagging is controlled by the :php:`frontend.cache.autoTagging`
feature toggle. When it is enabled, repository reads tag the page cache as
described above; when it is disabled, no tags are added and you must invalidate
caches another way — for example with :ref:`automatic cache clearing
<extbase-caching-autoclearing>` or by tagging manually.

..  warning::

    The default of :php:`frontend.cache.autoTagging` depends on how the instance
    was created. A **fresh** TYPO3 v14 installation has it enabled; an instance
    **upgraded** from an earlier version keeps it disabled, because feature
    toggles retain their existing value across an upgrade. An upgraded site
    therefore does *not* get automatic cache tagging until you switch the toggle
    on explicitly.

    ..  versionchanged:: 14.0

        :php:`frontend.cache.autoTagging` defaults to enabled on fresh
        installations. Upgraded instances keep their previous value — verify the
        toggle after upgrading. See
        :ref:`Check relevant feature toggle defaults after upgrading (TYPO3 v14)
        <extbase-upgrading-feature-toggle-defaults>`.

You set the toggle in :file:`settings.php` under
:php:`SYS/features`, or through :guilabel:`Admin Tools > Settings > Feature
Toggles` in the backend.


..  _extbase-caching-cachetags-manual:

Adding cache tags manually in an Extbase controller
===================================================

Automatic tagging covers the records that Extbase reads. Add a tag yourself when
the output of a plugin depends on something else, for example:

*   on **new records**, in a query you build with :php:`createQuery()`,
*   on records you read without Extbase, for example a number you count with the
    :php-short:`\TYPO3\CMS\Core\Database\Query\QueryBuilder`.

A list of the latest conferences is such a case. Its repository method uses
:php:`createQuery()`, so the page only has the tags of the conferences it shows,
and a new conference would not appear. The
:ref:`frontend cache collector
<typo3-request-attribute-frontend-cache-collector>`
request attribute adds the missing tag:

..  literalinclude:: /_Examples/my_extension_caching/Classes/Controller/ConferenceController.php
    :caption: EXT:my_extension_caching/Classes/Controller/ConferenceController.php
    :visible-lines: 28-41
    :emphasize-lines: 32-34

The table name alone, without a UID, tags the page against *every* record of that
table, so any change in the table flushes the page. Use a record-specific tag
where you can; use the table-wide tag only when the output depends on the whole
table.


..  _extbase-caching-cachetags-managetags:

Adjusting an Extbase plugin's page cache tags while it renders
==============================================================

Inside a plugin action you are building content for one page, and the
:ref:`frontend cache collector
<typo3-request-attribute-frontend-cache-collector>`
request attribute controls the cache tags of *that* page — the one currently
being rendered. Adding or removing a tag changes what the page's cache entry
depends on and its lifetime; it does not touch any other page.

..  list-table::
    :header-rows: 1

    *   -   Operation
        -   Effect
    *   -   Add tags
        -   Tag the page being rendered with a record it depends on, so a change
            to that record flushes the page.
    *   -   Remove tags
        -   Drop a tag from the page being rendered that it should not carry.
            Extbase adds its tags when it runs a query, so read the records
            before you remove a tag.

Use it to tag the page being built — as in
:ref:`Adding cache tags manually <extbase-caching-cachetags-manual>` above — or
to remove a tag it should not carry:

..  literalinclude:: _snippets/_RemoveCacheTag.php
    :caption: EXT:my_extension/Classes/Controller/ConferenceController.php

..  _extbase-caching-cachetags-clearing:

Flushing cached pages from Extbase code after data changes
==========================================================

Most of the time you do not flush caches by hand — :ref:`automatic cache clearing
<extbase-caching-autoclearing>` flushes the affected pages when you save records
through Extbase, also in a console command. You need to act yourself only when
your code writes records without Extbase and without the
:ref:`DataHandler <data-handler>`, for example in an import that uses database
queries. The pages that display those records were cached earlier and must now be
flushed. Use the
:php-short:`\TYPO3\CMS\Core\Cache\Flush\CacheFlusher`:

..  literalinclude:: /_Examples/my_extension_caching/Classes/Service/ConferenceImportService.php
    :caption: EXT:my_extension_caching/Classes/Service/ConferenceImportService.php
    :emphasize-lines: 30,34

:php:`withRecord()` flushes the same cache tags as a write through Extbase. To
flush only the cache tags of certain pages, or tags of your own, see `Describe
what to flush <https://docs.typo3.org/permalink/t3coreapi:caching-flush-caches-demand>`_.

..  versionchanged:: 15.0
    :changelog: important-111305-1793474510

    The internal class :php:`\TYPO3\CMS\Extbase\Service\CacheService` has been
    removed. Use the
    :php-short:`\TYPO3\CMS\Core\Cache\Flush\CacheFlusher` instead.


How records trigger cache clearing when they change is the subject of the next
page.

..  seealso::

    *   `Automatic cache clearing on record changes <https://docs.typo3.org/permalink/t3coreapi:extbase-caching-autoclearing>`_ — how repository writes flush the tagged pages.

    *   `Non-cacheable actions <https://docs.typo3.org/permalink/t3coreapi:extbase-caching-noncacheable>`_ — the alternative you usually do not want; cache tags let you keep the cache instead.
