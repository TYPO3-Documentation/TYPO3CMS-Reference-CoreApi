..  include:: /Includes.rst.txt
..  index:: Extension development; File name conventions
..  _extension-files-locations:
..  _extension-reserved-folders-legacy:

==============
File structure
==============

This chapter lists the reserved file and directory names in an extension and
file naming conventions.

It should also help you find your way around
automatically-generated or example extensions and site packages.

The following folder and file structure is typical for a TYPO3 extension:

..  directory-tree::
    :level: 1
    :show-file-icons: true

    *   :ref:`Classes <extension-classes>`

        *   ...

    *   :ref:`Configuration <extension-configuration-files>`

        *   :ref:`Backend <extension-configuration-backend>`

            *   :ref:`AjaxRoutes.php <extension-configuration-backend-ajaxroutes>`
            *   :ref:`Modules.php <extension-configuration-backend-modules>`
            *   :ref:`Routes.php <extension-configuration-backend-routes>`

        *   :ref:`Extbase <extension-configuration-extbase>`

            *   :ref:`Persistence <extension-configuration-extbase-persistence>`

                *   :ref:`Classes.php <extension-configuration-extbase-persistence-classes>`

        *   :ref:`Fluid <extension-configuration-fluid>`

            *   :ref:`Namespaces.php <extension-configuration-fluid-namespaces>`
            *   :ref:`ComponentCollections.php <extension-configuration-backend-component-collections>`

        *   :ref:`TCA <extension-configuration-tca>`

            *   :ref:`Overrides <extension-configuration-tca-overrides>`

                *   <tablename>.php
                *   ...

            *   <tablename>.php
            *   ...

        *   :ref:`Sets <extension-configuration-sets>`

            *   <SetIdentifier>

                *   `config.yaml (mandatory) <https://docs.typo3.org/permalink/t3coreapi:extension-configuration-sets-config-yaml>`_
                *   `settings.definitions.yaml <https://docs.typo3.org/permalink/t3coreapi:extension-configuration-sets-settings-definitions-yaml>`_
                *   `setup.typoscript <https://docs.typo3.org/permalink/t3coreapi:extension-configuration-sets-setup-typoscript>`_
                *   ...

        *   :ref:`TsConfig <extension-configuration-tsconfig>`

            *   ...

        *   :ref:`TypoScript <extension-configuration-typoscript>`

            *   ...

            *   constants.typoscript
            *   setup.typoscript

        *   :ref:`Icons.php <extension-configuration-icons-php>`
        *   :ref:`page.tsconfig <extension-configuration-page-tsconfig>`
        *   :ref:`Services.yaml <extension-configuration-services-yaml>`
        *   :ref:`user.tsconfig <extension-configuration-user-tsconfig>`

    *   :ref:`Documentation <extension-files-documentation>`

        *   ...

    *   :ref:`Resources <extension-files-resources>`

        *   :ref:`Private <extension-resources-private>`

            *   :ref:`Language <extension-resources-private-language>`

                *   ...

            *   Layouts

                *   ...

            *   Partials

                *   ...

            *   Templates

                *   ...

            *   ...

        *   :ref:`Public <extension-resources-public>`

            *   ...

    *   :ref:`Tests <extension-files-tests>`

        *   Functional

            *   ...

        *   Unit

            *   ...

        *   ...

    *   :ref:`composer.json <files-composer-json>`
    *   :ref:`ext_localconf.php <ext-localconf-php>`
    *   :ref:`ext_tables.sql <ext-tables-sql>`


..  _extension-files:

Files
=====

An extension consists of:

1. A directory named *extension key* (a worldwide unique
   identification string for the extension), located in :file:`typo3conf/ext`
   for local extensions or :file:`typo3/sysext` for system extensions.

2. Standard files with reserved names for configuration related to TYPO3
   (most are optional, see list below)

3. Additional files for the main extension functionality.

..  index:: Extension development; Reserved file names
..  _extension-reserved-filenames:

Reserved file names
===================

Most of these files are not required, except :file:`composer.json <extension-composer-json>`.

Do not use the prefix :file:`ext_` in the names of your extension files, as this
is a reserved name.

..  _extension-reserved-folders:

Reserved folders
================

In the early days, extension authors "baked their own bread" when it came to
PHP class file locations, public web resources and templates.

Since the rise of :ref:`Extbase <extbase>`, a general structure for file
locations inside extensions has become established. If extension authors
stick to this and the :ref:`Coding Guidelines <cgl>`, many things become easier.
For instance, if you put your PHP classes into a :file:`Classes/` folder and use
appropriate namespaces for the classes, the system will autoload the files.

Extension kickstarters like :composer:`stefanfroemken/ext-kickstarter` and
:composer:`b13/make` will create the correct structure for you.

..  toctree::
    :titlesonly:
    :glob:
    :hidden:

    */Index
    *
