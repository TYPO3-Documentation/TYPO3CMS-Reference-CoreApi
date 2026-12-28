:navigation-title: Quick start

..  include:: /Includes.rst.txt
..  index:: pair: Extbase; Quick start
..  _extbase-quickstart:

==============================================
Extbase quick start for experienced developers
==============================================

You know TYPO3, you know PHP, you just want the steps. This page gets a minimal
but fully working Extbase extension in front of you as quickly as possible —
a list and detail view for a custom record type, registered as a frontend plugin.

For the reasoning behind each step, follow the links into the relevant chapters.

..  contents:: On this page
    :local:
    :depth: 1


..  _extbase-quickstart-scaffold:

Step 1: scaffold the extension
==============================

Use the `FriendsOfTYPO3 kickstarter package <https://github.com/FriendsOfTYPO3/kickstarter>`_ to generate the extension skeleton:

..  code-block:: bash
    :caption: In your project root

    composer require friendsoftypo3/kickstarter --dev
    vendor/bin/typo3 make:extension

Answer the prompts (vendor name, extension key, etc.). The kickstarter generates
the directory structure, :file:`composer.json` and the boilerplate files you need.
The extension does not need an :file:`ext_emconf.php` file. TYPO3 and the
`TYPO3 Extension Repository <https://extensions.typo3.org>`_ read the metadata
of the extension from :file:`composer.json`.

..  seealso::

    :ref:`Creating a new extension from scratch <extension-create-new>` covers
    the full scaffolding process, including manual setup without the
    kickstarter.


..  _extbase-quickstart-model:

Step 2: create the domain model
===============================

Add a class extending :php:`\TYPO3\CMS\Extbase\DomainObject\AbstractEntity` to
:file:`Classes/Domain/Model/`. Properties map to database columns by name.

..  literalinclude:: /_Examples/my_extension_quickstart/Classes/Domain/Model/Conference.php
    :caption: EXT:my_extension_quickstart/Classes/Domain/Model/Conference.php

Key points:

*   Declare properties :php:`protected`. Public properties also work and can
    keep the model shorter (no getters/setters), but :php:`protected` keeps
    the door open for getter/setter logic and makes lazy-loaded relations easier
    to reason about. A :php:`private` property makes loading the record fail
    with an error — use :php:`protected`, not :php:`private`.
*   Do not initialize properties in the constructor. Extbase populates them
    directly when loading objects from the database, bypassing the constructor.
*   Use typed properties. Extbase reads the type declarations to map values
    correctly.

..  seealso::

    :ref:`Extbase domain model <extbase-domain-model>`


..  _extbase-quickstart-repository:

Step 3: create the repository
=============================

For a basic repository, extending
:php:`\TYPO3\CMS\Extbase\Persistence\Repository` is all you need.
The naming convention is mandatory: a model named :php:`Conference` must have a
repository named :php:`ConferenceRepository` in the :php:`Domain\Repository`
namespace.

..  literalinclude:: /_Examples/my_extension_quickstart/Classes/Domain/Repository/ConferenceRepository.php
    :caption: EXT:my_extension_quickstart/Classes/Domain/Repository/ConferenceRepository.php

The base class provides :php:`findAll()`, :php:`findByUid()`,
:php:`findBy(array $criteria)`, and :php:`findOneBy(array $criteria)` out of the
box.

..  seealso::

    :ref:`Extbase repository <extbase-domain-repository>`


..  _extbase-quickstart-tca:

Step 4: define the database table (TCA)
=======================================

Create :file:`Configuration/TCA/tx_myextensionquickstart_domain_model_conference.php` with the
column definitions matching your model properties.

Since TYPO3 v13, database columns are
`auto-created from TCA definitions <https://docs.typo3.org/permalink/changelog:feature-101553-1691166389>`_
— you no longer need to define every field in :file:`ext_tables.sql`. Check the
database analyser after installation to confirm the generated schema matches your
expectations. If a column needs a non-default type or index, declare it explicitly
in :file:`ext_tables.sql` and it will take precedence.

The TCA column names must match the property names of your model
(camelCase properties map to snake_case columns by default — for example
:php:`$conferenceDate` maps to :sql:`conference_date`).

..  literalinclude:: /_Examples/my_extension_quickstart/Configuration/TCA/tx_myextensionquickstart_domain_model_conference.php
    :caption: EXT:my_extension_quickstart/Configuration/TCA/tx_myextensionquickstart_domain_model_conference.php

The :sql:`slug` column does not have a property in the model. The
:ref:`route enhancer <extbase-quickstart-routing>` reads it to build the URL of
the detail view.

..  tip::

    The kickstarter generates TCA and SQL for you if you define your model
    properties during scaffolding. Use :bash:`vendor/bin/typo3 make:model` to
    add a model to an existing extension.

..  seealso::

    :ref:`TCA Reference <t3tca:start>` for the full TCA reference.


..  _extbase-quickstart-controller:

Step 5: create the controller
=============================

Controllers live in :file:`Classes/Controller/` and extend
:php:`\TYPO3\CMS\Extbase\Mvc\Controller\ActionController`. Each public method
ending in :php:`Action` is automatically available as a plugin action. Use
:ref:`dependency injection <dependency-injection>` to receive dependencies via
the constructor. In Extbase, repositories and other services are injected this
way — see also
:ref:`Injecting repositories with dependency injection
<extbase-domain-repository-di>`.

..  literalinclude:: /_Examples/my_extension_quickstart/Classes/Controller/ConferenceController.php
    :caption: EXT:my_extension_quickstart/Classes/Controller/ConferenceController.php

*   Assign variables to the view with :php:`$this->view->assign()`.
*   Return :php:`$this->htmlResponse()` to render the Fluid template.
*   Typed action arguments are automatically resolved from the request —
    passing a UID in the URL results in a fully populated :php:`Conference`
    object in the action. Extbase loads it from the repository for you.

..  seealso::

    :ref:`ActionController: actions, arguments and responses
    <extbase-controller-action>`


..  _extbase-quickstart-templates:

Step 6: add Fluid templates
===========================

Create the template files Extbase expects by convention:

..  directory-tree::
    :show-file-icons: true

    *   EXT:my_extension_quickstart/Resources/Private/

        *   Templates/

            *   Conference/

                *   List.fluid.html
                *   Show.fluid.html

        *   Layouts/

            *   Default.fluid.html

        *   Partials/

The template name matches the action name — for example :php:`listAction()` maps
to :file:`List.fluid.html`. Variables assigned in the controller are available
directly in the template.

..  literalinclude:: /_Examples/my_extension_quickstart/Resources/Private/Templates/Conference/List.fluid.html
    :caption: EXT:my_extension_quickstart/Resources/Private/Templates/Conference/List.fluid.html

..  literalinclude:: /_Examples/my_extension_quickstart/Resources/Private/Templates/Conference/Show.fluid.html
    :caption: EXT:my_extension_quickstart/Resources/Private/Templates/Conference/Show.fluid.html

..  seealso::

    :ref:`View layer in Extbase <extbase-view-overview>`

    :ref:`Fluid <fluid>` — the full Fluid templating reference, including all
    built-in ViewHelpers.


..  _extbase-quickstart-plugin:

Step 7: register the plugin
===========================

Two calls are required — one in :file:`ext_localconf.php`, one in
:file:`Configuration/TCA/Overrides/tt_content.php`.

Since TYPO3 v14, plugins are registered as dedicated content types (:sql:`CType`).

:file:`ext_localconf.php` tells Extbase which controller actions the plugin
may call:

..  literalinclude:: /_Examples/my_extension_quickstart/ext_localconf.php
    :caption: EXT:my_extension_quickstart/ext_localconf.php

:file:`Configuration/TCA/Overrides/tt_content.php` registers the plugin as a
content element in the backend:

..  literalinclude:: /_Examples/my_extension_quickstart/Configuration/TCA/Overrides/tt_content.php
    :caption: EXT:my_extension_quickstart/Configuration/TCA/Overrides/tt_content.php

The icon argument passed to :php:`registerPlugin()` must be a
:ref:`registered icon identifier <icon-registration>`, not a raw
`EXT:` path — the example above uses TYPO3's built-in default
plugin icon (`content-plugin`).

Registering a custom icon is optional. If you want one, register it in
:file:`Configuration/Icons.php`:

..  literalinclude:: _snippets/_Icons.php
    :caption: EXT:my_extension_quickstart/Configuration/Icons.php

and reference its identifier (`my-extension-quickstart-conference-list`)
instead of `content-plugin` in the :php:`registerPlugin()` call above.

..  seealso::

    :ref:`Registering an Extbase frontend plugin
    <extbase-registration-frontend-plugin>`


..  _extbase-quickstart-routing:

Step 8: configure routing (optional but recommended)
====================================================

Without a route enhancer, URLs contain the raw plugin namespace parameters
(for example: :samp:`?tx_myextensionquickstart_conferencelist[action]=show&tx_myextensionquickstart_conferencelist[conference]=5`).
Add an Extbase route enhancer to your site configuration to get
clean URLs like :samp:`/conferences/my-conference`.

..  literalinclude:: _snippets/_routing.yaml
    :caption: config/sites/my-site/config.yaml (excerpt)

..  seealso::

    :ref:`Routing for Extbase plugins <extbase-routing>` — the full routing
    chapter with detailed examples and common mistakes.


..  _extbase-quickstart-install:

Step 9: install and try it
==========================

Install your extension if it is not already active. In a Composer-based project,
require it first:

..  code-block:: bash
    :caption: In your project root

    composer require myvendor/my-extension-quickstart

In non-composer-based projects, the extension is already in place, as you develop it within the code base.
In both cases, you need to activate it:

..  code-block:: bash
    :caption: In your project root

    vendor/bin/typo3 extension:activate my_extension_quickstart

Then in the TYPO3 backend:

1.  Create a sysfolder page and add your conference records there.
2.  Create or edit a regular page, add a content element, and select your
    plugin from the content element type list.
3.  Set the **Record Storage Page** on the plugin content element to
    the sysfolder from step 1 (or configure
    :typoscript:`plugin.tx_myextensionquickstart.persistence.storagePid` in TypoScript).
4.  Open the page in the frontend — you should see your list view.

If the list is empty, check the storagePid first. See
:ref:`The storagePid constraint on repository queries
<extbase-domain-repository-storagepid>`.


..  _extbase-quickstart-next:

What next?
==========

You have a working extension. From here:

*   :ref:`Core concepts of Extbase <extbase-concepts>` — understand the MVC and
    ORM patterns
    underlying everything above.
*   :ref:`Querying the database with Extbase <extbase-persistence-queries>` —
    write custom repository
    queries with ordering, filtering, and limits.
*   :ref:`Validation in Extbase <extbase-validation-overview>` — validate model
    properties and action
    arguments automatically.
*   :ref:`Caching for Extbase plugins <extbase-caching-overview>` — understand
    how caching works for your
    plugin and what your responsibilities are.
