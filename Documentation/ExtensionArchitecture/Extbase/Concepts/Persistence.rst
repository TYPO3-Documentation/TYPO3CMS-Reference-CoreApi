:navigation-title: Persistence and ORM

..  include:: /Includes.rst.txt
..  index:: pair: Extbase; Persistence
..  _extbase-concepts-persistence:

===============================
Persistence and the Extbase ORM
===============================

Extbase includes an :abbr:`ORM (Object-Relational Mapper)`. The ORM's job is to
translate between the relational world of database tables and the
object-oriented world of PHP classes — so you work with :php:`Conference` objects
rather than raw database rows. `SQL <https://en.wikipedia.org/wiki/SQL>`_
(:abbr:`SQL (Structured Query Language)`) is the language used to read from and
write to relational databases. Extbase's persistence layer generates and
executes it for you. It loads records from the database and tracks the changes
that you make to objects. After the action, it writes inserts, updates, and
deletes back to the database.

..  contents:: On this page
    :local:
    :depth: 1


..  _extbase-concepts-persistence-orm:

What the ORM does for you
=========================

Without an ORM, reading a record means writing a query, iterating over result
rows, and manually constructing PHP objects. Writing a record means constructing
an :sql:`INSERT` or :sql:`UPDATE` statement yourself. With the Extbase ORM:

*   Reading: you call :php:`$this->conferenceRepository->findAll()` and receive a
    collection of fully populated :php:`Conference` objects.
*   Writing: you call :php:`$this->conferenceRepository->add($conference)` and the ORM
    generates the INSERT statement.
*   Updating: you modify properties or relations on the object and call
    :php:`$this->conferenceRepository->update($conference)`.
*   Deleting: you call :php:`$this->conferenceRepository->remove($conference)`.

A controller action that creates and stores a new conference looks like this:

..  literalinclude:: _snippets/_ConferenceControllerCreate.php
    :caption: EXT:my_extension/Classes/Controller/ConferenceController.php

No SQL, no :sql:`INSERT`, no result-set iteration. The ORM handles the mapping.

The ORM also handles relations. If a :php:`Conference` has many :php:`Speaker`
objects stored in an :php:`\TYPO3\CMS\Extbase\Persistence\ObjectStorage`,
Extbase loads those related objects automatically when you access the property
— without you writing any :sql:`JOIN`.

This convenience comes with a trade-off: the ORM is optimized for working with
individual domain objects, not for bulk operations or complex aggregate queries.
When you need those, dropping down to raw queries and result sets directly is
the right choice. That is not a failure — it is the intended design. See
:ref:`When to drop out of ORM <extbase-domain-repository-dbal>` for how to do
this from within a repository.


..  _extbase-concepts-persistence-mapping:

How models map to the database
==============================

Extbase derives the database table name from the model class name by convention:

..  code-block:: text

    MyVendor\MyExtension\Domain\Model\Conference
    → tx_myextension_domain_model_conference

Property names map to column names by converting camelCase to snake_case:

..  code-block:: text

    $conferenceDate  →  conference_date
    $speakerCount    →  speaker_count

These conventions work automatically. When the defaults do not fit — for example
when mapping to an existing table with its own naming — you can override them in
:file:`Configuration/Extbase/Persistence/Classes.php`. See
:ref:`Table and field mapping <extbase-domain-model-mapping>` for the full
syntax and examples.


..  _extbase-concepts-persistence-repository:

The repository as the only door to the database
===============================================

Controllers should not query the database directly, but refer everything related
to persistence to a repository. This is a deliberate constraint: it keeps persistence
logic in one place and keeps controllers thin.

A repository class extends :php:`\TYPO3\CMS\Extbase\Persistence\Repository` and
is named after its model — :php:`ConferenceRepository` for :php:`Conference`. The base
class provides :php:`findAll()`, :php:`findByUid()`,
:php:`findBy(array $criteria)`, and :php:`findOneBy(array $criteria)` without
any additional code. Custom queries are added as methods on the repository.



..  _extbase-concepts-persistence-storagepid:

The `storagePid`: where Extbase looks for records
=================================================

This is the single most common source of confusion in Extbase: a repository
returns no results even though the records exist in the database.

The cause is almost always the **storagePid**.

Extbase does not query all records in a table by default. It restricts queries
to records stored on a specific TYPO3 page — the *storage page* (or
*storagePid*). This mirrors how TYPO3 editors organize records: they create a
sysfolder, store domain records there, and point the plugin at that folder.

If the storagePid is not configured, the repository searches page `0`.
If the records are stored on a different page than the one searched, the
repository returns an empty result — silently.

The storagePid is configured in TypoScript:

..  code-block:: typoscript
    :caption: EXT:my_extension/Configuration/Sets/Main/setup.typoscript

    plugin.tx_myextension.persistence.storagePid = 42

Or per plugin instance:

..  code-block:: typoscript
    :caption: EXT:my_extension/Configuration/Sets/Main/setup.typoscript

    plugin.tx_myextension_eventlist.persistence.storagePid = 42

Editors can also set it per plugin content element via the
**Record Storage Page** field in the plugin's properties.

..  tip::

    If your repository returns nothing and the records exist in the database,
    check the storagePid first. Enable TYPO3's query logging or use the Extbase
    query debugger to see the exact SQL being executed and which page restriction
    is applied. If records are stored in subfolders below the storagePid page,
    also check the :typoscript:`persistence.recursive` setting — without it,
    Extbase only looks at the configured page itself, not its children.

:typoscript:`storagePid = 0` does not disable the restriction: Extbase then
looks for records on page 0 only, and most queries return nothing. To query
across all pages — for example in a backend context — switch the restriction
off in PHP inside a repository method:

..  code-block:: php
    :caption: EXT:my_extension/Classes/Domain/Repository/ConferenceRepository.php

    $query = $this->createQuery();
    $query->getQuerySettings()->setRespectStoragePage(false);

The full storagePid resolution order and how to override it in PHP are covered
in :ref:`Querying the database with Extbase <extbase-persistence-queries>`.


..  _extbase-concepts-persistence-lifecycle:
..  _extbase-persistence-events:

Extbase object lifecycle
========================

Extbase writes the pending changes to the database after the action of a plugin
or a backend module has returned its response. It starts with the objects that
you passed to a repository method:

*   :php-short:`\TYPO3\CMS\Extbase\Persistence\Repository::add()`
    for a new object
*   :php-short:`\TYPO3\CMS\Extbase\Persistence\Repository::update()`
    for a changed object
*   :php-short:`\TYPO3\CMS\Extbase\Persistence\Repository::remove()`
    for an object to delete

Extbase also writes the changes of their related objects. If you change a loaded
object, pass it to
:php-short:`\TYPO3\CMS\Extbase\Persistence\Repository::update()`.
This is not necessary if the object is related to an object that you pass to
this method. Otherwise, the change is lost. Extbase writes only the properties
that changed.

In most actions, this automatic write is sufficient. This is also true for a
redirect.
:php-short:`\TYPO3\CMS\Extbase\Mvc\Controller\ActionController::redirect()`
returns a response with status 303. Extbase writes the changes before this
response goes to the browser.

If an exception leaves the action, Extbase skips this write. See
:ref:`When an exception prevents the write
<extbase-persistence-queries-exception>`.

Some situations require an earlier write, for example:

*   **When you need the new UID** — a freshly created object has no UID until
    it is persisted. Call
    :php-short:`\TYPO3\CMS\Extbase\Persistence\PersistenceManagerInterface::persistAll()`
    and then read the UID with
    :php-short:`\TYPO3\CMS\Extbase\DomainObject\DomainObjectInterface::getUid()`.
*   **When a query must include the changes** — a query does not see pending
    changes. Call
    :php-short:`\TYPO3\CMS\Extbase\Persistence\PersistenceManagerInterface::persistAll()`
    and then run the query. This applies to repository queries and to DBAL
    queries, such as a sum or an average.

..  literalinclude:: _snippets/_ConferenceControllerPersistAll.php
    :caption: EXT:my_extension/Classes/Controller/ConferenceController.php

..  seealso::

    `Extbase domain model <https://docs.typo3.org/permalink/t3coreapi:extbase-domain-model>`_ — defining models and their properties.

    `Extbase repository <https://docs.typo3.org/permalink/t3coreapi:extbase-domain-repository>`_ — writing custom repository queries.

    `Persistence queries <https://docs.typo3.org/permalink/t3coreapi:extbase-persistence-queries>`_ — the full query API, storagePid
    deep-dive, and when to use DBAL instead.
