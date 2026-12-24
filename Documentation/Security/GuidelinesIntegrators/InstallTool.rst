:navigation-title: Install tool

..  include:: /Includes.rst.txt
..  index::
    Security guidelines; Install tool
    File; typo3conf/ENABLE_INSTALL_TOOL
..  _security-install-tool:

=========================
Securing the Install Tool
=========================

The Install Tool allows you to configure the TYPO3 system on a very
low level, which means, not only the basic settings but also the most
essential settings can be changed.

..  _security-install-tool-access:

Enabling and accessing the Install Tool
=======================================

..  _security-install-tool-access-intro:

How Install Tool access is protected
------------------------------------

A TYPO3 backend account is not required in order to access the Install
Tool, so it is clear that the Install Tool requires some special attention
(and protection).

TYPO3 comes with a two-step mechanism out-of-the-box to protect the
Install Tool against unauthorized access:

1.  The :file:`ENABLE_INSTALL_TOOL` file must exist in order for the Install
    Tool to be accessible.
2.  An Install Tool password is required. This password is independent of
    all backend user passwords.

The Install Tool can be found as a stand-alone application via
:samp:`https://example.org/typo3/install`. The path follows the
:ref:`backend entry point <backend-entry-point>`, for example
:samp:`https://example.org/admin/install`. It is also
:ref:`accessible in the backend <security-install-tool-backend-access>`, but
only for logged-in users with administrator and maintainer privileges.

..  _security-install-tool-access-enable-file:

The :file:`ENABLE_INSTALL_TOOL` file
------------------------------------

The :file:`ENABLE_INSTALL_TOOL` flag file can be created by placing an empty
file in one of the following file paths:

..  include:: /_includes/_EnableInstallTool.rst.txt
    :show-buttons:

To create this file, you need write access to the directory on the server, for
example using SSH or SFTP. The file cannot be created in the backend.

Backend users with system maintainer rights do not need this file because they
can open the :guilabel:`System` modules in the backend, see
`Accessing the Install Tool in the backend <https://docs.typo3.org/permalink/t3coreapi:security-install-tool-backend-access>`_.

..  tip::
    Add the :file:`ENABLE_INSTALL_TOOL` file to your project's :php:`.gitignore`
    file to avoid accidentally committing and deploying it to production
    environments.

..  figure:: /Images/AutomaticScreenshots/AdminTools/EnableInstallTool.png
    :zoom: lightbox

    Screen to enable the Install Tool

..  include:: /_includes/_EnableInstallToolWarning.rst.txt
    :show-buttons:

..  _security-install-tool-password:

The Install Tool password
-------------------------

..  versionadded:: 14.0

    You can also use command `vendor/bin/typo3 install:password:set
    <https://docs.typo3.org/permalink/t3coreapi:console-command-install-password-set>`_

The password for accessing the Install Tool is stored using the
:ref:`configured password hash mechanism <password-hashing>` set for the backend
in the global configuration file :file:`config/system/settings.php`:

..  literalinclude:: _settings_installToolPassword.php
    :caption: config/system/settings.php (excerpt)

The Install Tool password is initially set during the
installation process. This means that if a system administrator
hands over a TYPO3 instance to you, they should also provide you
with the password.

The first thing you should do, after taking over a new TYPO3 system from
a system administrator, is to change the password, making sure that the new
password is secure:

..  _security-install-tool-password-change-command:

Change the install tool password by console command
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

You can use the command `vendor/bin/typo3 install:password:set
<https://docs.typo3.org/permalink/t3coreapi:console-command-install-password-set>`_
to change the install tool password:

..  tabs::

    ..  group-tab:: Composer-mode

        ..  code-block:: bash

            vendor/bin/typo3 install:password:set

    ..  group-tab:: Classic mode

        ..  code-block:: bash

            typo3/sysext/core/bin/typo3 install:password:set

    ..  group-tab:: DDEV

        ..  code-block:: bash

            ddev typo3 install:password:set

This only works if `$GLOBALS['TYPO3_CONF_VARS']['BE']['installToolPassword'] <https://docs.typo3.org/permalink/t3coreapi:confval-globals-typo3-conf-vars-be-installtoolpassword>`_
has not been overridden in file :file:`config/system/additional.php`.

..  warning::
    This password gives an attacker full control over your instance if cracked.
    It should be strong (include lower and upper case characters, special
    characters and numbers) and be at least eight characters long.

..  _security-install-tool-password-change-gui:

Change the install tool password via GUI
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

This can only be done if you know the current install tool password and can log
into the Install Tool:

Log-in to the Install Tool and change it in :guilabel:`System > Settings > Change
install tool password`.

..  figure:: /Images/AutomaticScreenshots/AdminTools/ChangeInstallToolPassword.png
    :zoom: lightbox

    Screen to change the Install Tool password

..  _security-install-tool-backend-access:

Accessing the Install Tool in the backend
-----------------------------------------

The `System Maintainer <https://docs.typo3.org/permalink/t3coreapi:confval-globals-typo3-conf-vars-sys-systemmaintainers>`_
role allows for selected backend users to access the
:guilabel:`System` components from within the backend.

The behavior depends on the current `Application Context <https://docs.typo3.org/permalink/t3coreapi:application-context>`_:

* **Development context:**
  All backend users with administrator privileges can access the
  :guilabel:`System` modules directly without further security measures.

* **Testing context:**
  As in the Production context, only users listed as
  `System Maintainers <https://docs.typo3.org/permalink/t3coreapi:confval-globals-typo3-conf-vars-sys-systemmaintainers>`_
  can access the :guilabel:`System` modules. An additional
  authentication step ("sudo mode") is required. The user must re-enter
  either their own backend password or the Install Tool password.

* **Production context:**
  Only users listed as `System Maintainers <https://docs.typo3.org/permalink/t3coreapi:confval-globals-typo3-conf-vars-sys-systemmaintainers>`_
  can access the :guilabel:`System` modules. In addition, an extra authentication
  step ("sudo mode") is required. The user must re-enter either their own
  backend password or the Install Tool password before being granted access.

The number of system maintainers should be as low as possible to mitigate
the risks of corrupted accounts.

Users can be assigned the role in the :guilabel:`System > Settings` section of
:guilabel:`Install Tool` -> :guilabel:`Manage System Maintainers`.
It is also possible to manually modify the list by adding or removing the
user's UID (:sql:`be_users.uid`) in :file:`config/system/settings.php`:

..  literalinclude:: _settings_backendAccess.php
    :caption: config/system/settings.php (excerpt)


If TYPO3 is not set up or does not work properly, the Install Tool can also
be reached via :samp:`https://example.org/?__typo3_install`. Use this address
for recovery only. The parameter might be removed in a future TYPO3 version.

For additional security, you can deny requests that have the `__typo3_install`
parameter at the web server level, or protect them by user authentication of
the web server. If the Install Tool is not needed on a live server, you can
remove :composer:`typo3/cms-install`: in Classic mode this is the folder
:path:`typo3/sysext/install`. Please keep in mind that this will have an
impact on the usability of the system. If you are not the only person who
will use the Install Tool, discuss the best approach with your team.

..  _security-install-tool-core-updates:

TYPO3 Core updates
==================

In Classic mode installations the Install Tool allows integrators to update the
TYPO3 Core with a click on a button. This feature can be found under
:guilabel:`Important actions`, and it checks/installs revision updates only
(that is, bug fixes and security updates).

..  figure:: /Images/ManualScreenshots/Security/CoreUpdates.png
    :class: with-border with-shadow
    :alt: Install Tool function to update the TYPO3 Core

This feature can be disabled by an environment variable:

..  code-block:: none

    TYPO3_DISABLE_CORE_UPDATER=1


..  index:: Security guidelines; Encryption key
..  _security-encryption-key:

Encryption key
==============

The `encryptionKey <https://docs.typo3.org/permalink/t3coreapi:typo3confvars-sys-encryptionkey>`_
is stored in the `SYS` section of :file:`config/system/settings.php`. It is not
displayed in the Install Tool. To change the key, edit the file.

The key, usually a hexadecimal hash value of 96 characters, is used
as the salt for various kinds of encryptions, checksums and validations
(for example for the :ref:`cHash <t3coreapi:chash>`). Therefore, a change
of this value invalidates temporary information, cache content, etc.
and you should clear all caches after you changed this value in order
to force the rebuild of this data with the new encryption key.

..  attention::
    Keep in mind that this string is security-related and you should keep
    it in a safe place.

..  _security-encryption-key-generate:

Generating the encryption key
-----------------------------

The encryption key should be a random 96 characters long hexadecimal string.
You can for example create it with OpenSSL:

..  code-block:: bash

    openssl rand -hex 48

It is possible to generate the encryption key via an API within TYPO3:

..  code-block:: php

    use \TYPO3\CMS\Core\Crypto\Random;
    use \TYPO3\CMS\Core\Utility\GeneralUtility;

    $encryptionKey = GeneralUtility::makeInstance(Random::class)->generateRandomHexString(96);
