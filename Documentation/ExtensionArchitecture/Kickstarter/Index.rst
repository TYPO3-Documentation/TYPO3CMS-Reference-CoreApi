:navigation-title: Kickstarters

..  include:: /Includes.rst.txt
..  _tutorial-extension-builder:
..  _extension-kickstart:

======================
Extension kickstarters
======================

There is no "official" tool to create a TYPO3 extension, however, there are a
number of community-managed tools that you can use.

..  card-grid::
    :columns: 1
    :columns-md: 2
    :gap: 4
    :class: pb-4
    :card-height: 100

    ..  card:: `Creating a new extension from scratch <https://docs.typo3.org/permalink/t3coreapi:extension-create-new>`_

        *   Create a directory with the extension name
        *   Create the :ref:`composer.json <files-composer-json>` file

    ..  card:: :ref:`Kickstart a TYPO3 extension with "Make" <extension-make>`

        "Make" can be used to quickly create an extension using only a few
        basic commands in the console. "Make" can also be used to
        kickstart functionality like console commands (CLI), backend
        controllers and event listeners. It cannot be used to kickstart
        site packages or Extbase extensions.

    ..  card:: :ref:`Extension Kickstarter <ext-kickstarter>`

        The `Site Package Builder <https://get.typo3.org/sitepackage>`__
        creates an extension containing a
        site package (theme) for a site. It can also be used to kickstart
        an arbitrary extension by removing unneeded files.

..  toctree::
    :titlesonly:
    :glob:

    */Index

..  _extension-kickstarters-matrix:
..  _extension-builder:

Extension kickstarter matrix
============================

..  list-table:: Comparison: Kickstarters
    :header-rows: 1

    * - Feature
      - :composer:`friendsoftypo3/kickstarter`
      - :composer:`b13/make`

    * - GUI available
      - (✅) Still experimental
      - ❌

    * - Command line support
      - ✅ CLI commands via `vendor/bin/typo3 make:*`
      - ✅ CLI commands via `vendor/bin/typo3 make:*`

    * - Creates extension
      - ✅ Creates new extension skeleton
      - ✅ Creates modern extension skeleton

    * - Controller
      - ✅ Extbase or native TYPO3 controller
      - ❌ Not supported

    * - Module
      - ❌ Not supported
      - ✅ Backend controller (Module)

    * - Repository
      - ✅ Extbase repository generation
      - ❌ Not supported

    * - Model
      - ✅ Domain model with property mapping
      - ❌ Not supported

    * - Plugin
      - ✅ Generates plugin + TypoScript
      - ❌ Not supported

    * - Table
      - ✅ Generates TCA
      - ❌ Not supported

    * - Event
      - ✅ Creates event class
      - ❌ Not supported

    * - Eventlistener
      - ✅ Supported
      - ✅ Supported

    * - Typeconverter
      - ✅ Generates Extbase TypeConverter
      - ❌ Not supported

    * - Upgrade Wizard
      - ✅ Generates Upgrade Wizard class
      - ❌ Not supported

    * - Testing
      - ✅ Adds testing environment
      - ❌ Not supported

    * - Command
      - ❌ Not supported
      - ✅ Generates Symfony Console command

    * - Middleware
      - ❌ Not supported
      - ✅ Creates PSR‑15 Middleware
