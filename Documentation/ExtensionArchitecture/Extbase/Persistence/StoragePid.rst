:navigation-title: storagePid

..  include:: /Includes.rst.txt
..  index:: pair: Extbase; storagePid
..  _extbase-persistence-storagepid:

=================================================
The `storagePid`: where Extbase looks for records
=================================================

Every Extbase repository query — except :php:`findByUid()` and
:php:`findByIdentifier()` — is restricted to records stored on specific TYPO3
pages, the *storage pages*, configured through the **storagePid**. This is not an
optional filter you opt into: it is a constraint Extbase adds to the query
automatically, alongside the language and visibility constraints.

Because it is applied silently, the storagePid is the setting that most often
makes a query behave unexpectly — too few records, too
many, or the wrong ones. This documentation covers how the value is
resolved, how to widen it to subpages, and how to override or ignore it in a
single query.

..  contents:: On this page
    :local:
    :depth: 1


..  _extbase-persistence-storagepid-constraint:

`storagePid` as a query constraint
==================================

When a repository builds a query, Extbase adds a :sql:`WHERE` condition. The
condition limits the result set to records with a :sql:`pid` that matches one of the
configured storage pages. The only methods that skip it are
the built-in methods :php:`findByUid()` and :php:`findByIdentifier()`, which
look up records regardless of page.

This has two consequences:

*   If there is no `storagePid` configured, the repository searches page `0`. Records
    are hardly ever stored there, so the query finds nothing. See
    `Why storagePid = 0 does not disable the restriction <https://docs.typo3.org/permalink/t3coreapi:extbase-persistence-storagepid-zero>`_.
*   The `storagePid` can be set in several different places, with each one
    overriding the one before. The page that a query searches can therefore
    be different from the one you set. See
    `the storagePid resolution chain <https://docs.typo3.org/permalink/t3coreapi:extbase-persistence-storagepid-resolution>`_.


..  _extbase-persistence-storagepid-resolution:

The `storagePid` resolution chain in the frontend
=================================================

Several options feed the storagePid, and later ones override earlier ones. In a
frontend request Extbase resolves them in this order, depending on the controller that
handles the request:

#.  **Framework TypoScript** —
    :typoscript:`config.tx_extbase.persistence.storagePid`. This is the
    framework-level default that applies to every Extbase plugin, and the same
    key a backend module reads (see below). When nothing sets it, the frontend
    default is `0`.
#.  **Extension plugin TypoScript** —
    :typoscript:`plugin.tx_myextension.persistence.storagePid` overrides the
    framework value for all plugins of one extension.
#.  **Plugin-specific TypoScript** —
    :typoscript:`plugin.tx_myextension_conferencelist.persistence.storagePid`
    overrides the extension-wide value for that one plugin.
#.  **The Startingpoint field** on a plugin's content element. When an editor
    fills in the **Starting point** field on the :guilabel:`Behaviour` tab,
    the chosen pages override the TypoScript value. The label hides the real
    database column, which is :sql:`pages` — useful to know when inspecting
    records or writing
    overrides, as the label is not guaranteed to read the same on every instance
    or in every language.
#.  **PHP, per query** — query settings override everything above. Where in your
    code you set them decides how wide the effect is: inside a single repository
    method only that one query changes; inside an overridden :php:`createQuery()`
    every query the repository builds is affected. See
    :ref:`Overriding the storagePid for a single query <extbase-persistence-storagepid-override>`.

The most specific option that supplies a value is applied; a specific query's
settings always have the final say.

Extbase ignores all :typoscript:`persistence` settings in FlexForms. A
:typoscript:`persistence.storagePid` FlexForm field will therefore
have no effect on the storage page. To let editors choose the storage page, use the
:guilabel:`Startingpoint` field in the content element. If you do need to use the
FlexForm value, use a
`BeforeFlexFormConfigurationOverrideEvent <https://docs.typo3.org/permalink/t3coreapi:beforeflexformconfigurationoverrideevent>`_
listener instead to get it from the FlexForm data. Accept only known values for
security reasons.


..  _extbase-persistence-storagepid-backend:

The `storagePid` resolution chain in a backend module
=====================================================

An Extbase repository behaves the same way inside a backend module as it does in
the frontend: every query is restricted to the configured storage pages. What
differs is *how* the storagePid is resolved. A backend module is not a content
element on a page, so there is no plugin record, no FlexForm and no
**Starting point** field to draw from. The chain is therefore much
shorter:

#.  **Framework TypoScript** —
    :typoscript:`config.tx_extbase.persistence.storagePid`. Note the
    :typoscript:`config` scope: a backend module reads the same framework-level
    key the frontend uses for its Extbase configuration, not a
    :typoscript:`plugin` scope.
#.  **The current page** — if nothing above sets a storagePid, Extbase falls back
    to the **page the module is currently showing**, taken from the `id`
    request parameter (the page selected in the page tree). When no page is
    selected — or the module has no page tree at all, as many backend modules do
    not — this falls back to `0`.
#.  **Module TypoScript** —
    :typoscript:`module.tx_myextension.persistence.storagePid`, overridden by the
    module-specific
    :typoscript:`module.tx_myextension_mymodule.persistence.storagePid`. This is
    the backend counterpart of the :typoscript:`plugin.tx_*` scope used in the
    frontend, and the usual place to set a storagePid for a module.
#.  **PHP, per query** — query settings override everything above, exactly as in
    the frontend. See :ref:`overriding the storagePid for a single query
    <extbase-persistence-storagepid-override>`.

..  literalinclude:: ../BackendModule/_snippets/_ext_localconf_module_typoscript.php
    :caption: EXT:my_extension/ext_localconf.php

Register module TypoScript globally with
:php:`\TYPO3\CMS\Core\Utility\ExtensionManagementUtility::addTypoScriptSetup()`,
as shown above. The configuration then does not depend on which page the module
happens to be viewing, and a module without a page tree sees it at all. See
:ref:`Which TypoScript an Extbase backend module sees
<extbase-backend-module-basics-typoscript>`.

..  note::

    Because the current-page fallback depends on the `id` request parameter, a
    module without a page tree (or with no page selected) resolves its storagePid
    to `0`. If your module is not meant to be scoped to the current page or the root,
    set an explicit storagePid in :typoscript:`module.tx_*` TypoScript, or drop
    the restriction per query with :php:`setRespectStoragePage(false)` — see
    :ref:`Overriding the storagePid for a single query <extbase-persistence-storagepid-override>`.

The :typoscript:`recursive` setting works the same in a backend module as in the
frontend, as described next.


..  _extbase-persistence-storagepid-recursive:

Searching subpages with the recursive setting
=============================================

By default, Extbase searches only the storage pages you configured — not their
subpages. To include records stored in subfolders below the storage page, set a
recursion depth.

In TypoScript, :typoscript:`persistence.recursive` applies to the
TypoScript-configured storagePids:

..  literalinclude:: _snippets/_recursive.typoscript
    :caption: EXT:my_extension/Configuration/Sets/Main/setup.typoscript

The **Starting point** field has its own :guilabel:`Recursive` selector
next to it that does the same for the editor-chosen pages.

..  warning::

    Recursion is a frequent source of *too many* results, not too few. A
    recursive depth set too high pulls in records from unrelated subpages that
    happen to sit below the storage page. Set the depth to the smallest value
    that covers your folder structure.


..  _extbase-persistence-storagepid-override:

Overriding the `storagePid` for a single query
==============================================

The configured storagePid is the default for every query a repository builds. To
change it for one query, use the query settings object inside a custom repository
method:

..  literalinclude:: _snippets/_QuerySettings.php
    :caption: EXT:my_extension/Classes/Domain/Repository/ConferenceRepository.php

Two settings control the page restriction:

..  confval-menu::
    :name: extbase-storagepid-querysettings
    :display: table
    :type:
    :default:

    ..  confval:: setRespectStoragePage(bool)
        :name: storagepid-respectStoragePage
        :type: `bool`
        :default: `true`

        When :php:`false`, the storagePid restriction is dropped entirely and the
        query searches the whole table regardless of page. This is how you
        disable the page restriction.

    ..  confval:: setStoragePageIds(array)
        :name: storagepid-storagePageIds
        :type: `int[]`

        Sets the storage pages explicitly for this query, overriding the
        configured storagePid. Expects an array of integer page UIDs. Has no
        effect once :php:`setRespectStoragePage(false)` is set.

The query settings object also controls language, enable fields and deleted
records, which are independent of the storagePid:

..  seealso::

    `Overriding query behaviour with query settings <https://docs.typo3.org/permalink/t3coreapi:extbase-persistence-queries-querysettings>`_ — the language, enable-field and deleted-record settings on the same query settings object.


..  _extbase-persistence-storagepid-zero:

Why `storagePid = 0` does not disable the restriction
=====================================================

A common misconception is that setting the storagePid to `0` switches
off the page restriction. It does not. `0` is the UID of the page tree
root, and the query looks for records stored on page 0 and nowhere else. The
effect is a query restricted to that page, not an unrestricted query.

To search the whole table irrespective of page, drop the restriction in PHP
instead:

..  literalinclude:: _snippets/_DisableStoragePid.php
    :caption: EXT:my_extension/Classes/Domain/Repository/ConferenceRepository.php


..  _extbase-persistence-storagepid-build:

Building the `storagePid` array from editor input
=================================================

When for any reason the storagePid array can't be built by Extbase but you want
to do it manually, use Core API rather than constructing the recursive page list
yourself. The core
:php:`\TYPO3\CMS\Core\Domain\Repository\PageRepository` resolves the recursive
list of page UIDs for you, honouring access rights and the enable-field rules:

..  literalinclude:: _snippets/_RecursivePids.php
    :caption: EXT:my_extension/Classes/Domain/Repository/ConferenceRepository.php

The resulting integer array is exactly what :php:`setStoragePageIds()` expects.
Letting the core API build it keeps the recursion logic identical to what Extbase
applies internally.

..  seealso::

    *   `The Extbase repository <https://docs.typo3.org/permalink/t3coreapi:extbase-domain-repository>`_ — where the storagePid constraint applies to the built-in find methods.

    *   `Querying the database with Extbase <https://docs.typo3.org/permalink/t3coreapi:extbase-persistence-queries>`_ — building queries, constraints, ordering and the other query settings.

    *   `Reading records across site boundaries
        <https://docs.typo3.org/permalink/t3coreapi:extbase-cross-site>`_ —
        pointing the storagePid at another site's storage folder, and the
        language handling that has to accompany it.
