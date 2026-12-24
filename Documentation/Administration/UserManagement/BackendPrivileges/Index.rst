:navigation-title: Administrators

..  include:: /Includes.rst.txt

..  _privileges:

=========================================================
Backend privileges: administrators and System Maintainers
=========================================================

The following chapters cover modules that will only be available for backend
users with specific access privileges.

In addition to configuring access rights for backend users or groups as
described in :ref:`Setting up user group permissions <permissions>`, there are
"superuser" rights which can be activated for each user.

If a backend user has been created for editing in the backend, he or she should
usually not get access to admin or system modules.

You should only give a backend user
as much access as is needed. This makes the job easier by automatically deactivating
modules and GUI elements that the user does not have access to. It also makes it
impossible for a user to damage the system by accidentally doing things he or she
should not have been able to do in the first place.

..  _admin-user:

Administrators
==============

..  figure:: /Images/AutomaticScreenshots/UserManagement/Administrator.png
    :alt: Screenshot of the TYPO3 backend as seen by an Administrator. The Backend user module menu is opened.

    Administrators have access to the System modules, including Permissions, Backend User, Log etc.)

..  seealso::
    *   `Using the backend module "Backend Users" to create admins (Getting Started Tutorial) <https://docs.typo3.org/permalink/t3start:backend-users-admin-backend-module>`_
    *   `Create an administrator / System Maintainer using a console command (Getting Started Tutorial) <https://docs.typo3.org/permalink/t3start:backend-users-admin-cli>`_

..  _user-management-system-maintainers:
..  _system-maintainer:

System maintainers
==================

The first backend admin created during installation will automatically be a system
maintainer as well. To give other users system privileges, you
can add them in the :guilabel:`System > Settings > Manage System Maintainers`
configuration.
Alternatively, set the
`application context <https://docs.typo3.org/permalink/t3coreapi:application-context>`_
to `Development` using the `TYPO3_CONTEXT` environment variable. All admin users
will then have system maintainer access. The application context cannot be set in
the Install Tool.

..  figure:: /Images/AutomaticScreenshots/UserManagement/SystemMaintainer.png
    :alt: Screenshot of the TYPO3 backend as seen by a System Maintainer.

    System Maintainers are the only users who are able to see and access
    :guilabel:`System` modules, including the :guilabel:`System > Extensions` module.

..  seealso::
    *   `Granting System Maintainer rights (Getting Started Tutorial) <https://docs.typo3.org/permalink/t3start:backend-users-system-maintainer>`_
    *   `Create an administrator / System Maintainer using a console command (Getting Started Tutorial) <https://docs.typo3.org/permalink/t3start:backend-users-admin-cli>`_

System Maintainers are
persisted within the :file:`config/system/settings.php` as
:php:`$GLOBALS['TYPO3_CONF_VARS']['SYS']['systemMaintainers']`.
