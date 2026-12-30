:navigation-title: Access Gates

..  include:: /Includes.rst.txt

..  _backend-module-access-gates:

===========================
Backend module access gates
===========================

..  versionadded:: 14.2
    Existing backend module registrations using the built-in access values continue
    to work without modification:

    * :php:`user`
    * :php:`admin`
    * :php:`systemMaintainer`

..  deprecated:: 15.0
    :changelog: deprecation-111236-1794990000

    Module access gates are deprecated and will be removed in TYPO3 v16. Use a
    `security voter <https://docs.typo3.org/permalink/t3coreapi:security-voters>`_
    instead, see
    `Migrate an access gate to a security voter <https://docs.typo3.org/permalink/t3coreapi:backend-module-access-gates-migration>`_.

The TYPO3 backend module system supports configurable access control through
**module access gates**. Gates determine whether a backend user may access a
specific backend module.

TYPO3 provides built-in gates for common access strategies and allows extension
authors to register custom gates for project-specific requirements.

..  contents:: Table of contents

..  _backend-module-access-gates-built-in-gates:

Built-in access gates
=====================

TYPO3 ships the following built-in access gates:

*   :php:`\TYPO3\CMS\Backend\Module\AccessGate\UserGate`
    (`'access' => 'user'`)
*   :php:`\TYPO3\CMS\Backend\Module\AccessGate\AdminGate`
    (`'access' => 'admin'`)
*   :php:`\TYPO3\CMS\Backend\Module\AccessGate\SystemMaintainerGate`
    (`'access' => 'systemMaintainer'`)

These gates preserve the traditional backend module access behavior.

..  _backend-module-access-gates-user-gate:

`UserGate`
----------

The :php-short:`UserGate` grants access to:

* Backend administrators
* Backend users or groups with explicit module permissions configured in:

  * :sql:`be_users.userMods`
  * :sql:`be_groups.groupMods`

This corresponds to the module access value:

..  code-block:: php

    'access' => 'user',

..  _backend-module-access-gates-admin-gate:

`AdminGate`
-----------

The :php-short:`AdminGate` grants access only to backend administrator users.

This corresponds to:

..  code-block:: php

    'access' => 'admin',

..  _backend-module-access-gates-system-maintainer-gate:

`SystemMaintainerGate`
----------------------

The :php-short:`SystemMaintainerGate` grants access only to system maintainers.

This corresponds to:

..  code-block:: php

    'access' => 'systemMaintainer',

..  _backend-module-access-gates-register-custom-gates:

Register a custom access gate
=============================

Extension authors can implement custom access strategies by creating a class
that implements
:php:`TYPO3\CMS\Backend\Module\ModuleAccessGateInterface`.

Custom gates are registered using the
:php:`#[AsModuleAccessGate]` PHP attribute.

The gate must return a
:php:`TYPO3\CMS\Backend\Module\ModuleAccessResult` value.

Possible results are:

* :php:`ModuleAccessResult::Granted`
* :php:`ModuleAccessResult::Denied`
* :php:`ModuleAccessResult::Abstain`

..  _backend-module-access-gates-example-editor-gate:

Example: custom editor gate
---------------------------

..  literalinclude:: /ApiOverview/Backend/BackendModules/_AccessGate/_ExampleGate.php
    :caption: EXT:examples/Classes/Module/AccessGate/ExampleGate.php

The example above defines a custom access type called :php:`exampleUser`.

The gate only handles modules whose `access` option is set to
:php:`exampleUser`. For all other modules, it returns
:php:`ModuleAccessResult::Abstain`.

The gate accesses information about the currently authenticated backend user
through the
:php-short:`TYPO3\CMS\Core\Authentication\BackendUserAuthentication`
object passed to the :php:`decide()` method.

This allows custom gates to implement project-specific permission logic based
on user groups, user TSconfig settings, workspace access, user preferences, or other
backend user properties.

After registering the gate, use its identifier in the module configuration.

..  literalinclude:: _AccessGate/_Modules.php
    :caption: EXT:my_extension/Configuration/Backend/Modules.php (excerpt)

..  _backend-module-access-gates-evaluation-order:

Gate evaluation order
=====================

Multiple gates can be registered simultaneously.

The `before` and `after` options of the
:php:`#[AsModuleAccessGate]` attribute define the evaluation order.

..  code-block:: php
    :caption: EXT:examples/Classes/Module/AccessGate/ExampleGate.php (excerpt)

    use TYPO3\CMS\Backend\Module\ModuleAccessGateInterface;
    use TYPO3\CMS\Core\Attribute\AsModuleAccessGate;

    #[AsModuleAccessGate(
        identifier: 'exampleUser',
        after: ['user'],
    )]
    final readonly class ExampleGate implements ModuleAccessGateInterface
    {
        // ...
    }

..  _backend-module-access-gates-migration:

Migrate an access gate to a security voter
==========================================

Replace the gate with a security voter that supports the same access value.
This voter decides on all modules with the access value `projectLead`. It
grants them to administrators and to the members of one backend group:

..  literalinclude:: /_Examples/my_extension_security_voters/Classes/Security/ProjectLeadModuleVoter.php
    :caption: EXT:my_extension_security_voters/Classes/Security/ProjectLeadModuleVoter.php

Use the access value in the module configuration, as before:

..  literalinclude:: /_Examples/my_extension_security_voters/Configuration/Backend/Modules.php
    :caption: EXT:my_extension_security_voters/Configuration/Backend/Modules.php
    :emphasize-lines: 11

If your gate replaced a gate of the TYPO3 Core, for example `user`, write a
voter that supports modules with this access value. The voter can only restrict
the access. It cannot grant a module that the TYPO3 Core denies.
