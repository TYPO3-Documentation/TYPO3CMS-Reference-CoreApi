:navigation-title: Security voters

..  include:: /Includes.rst.txt
..  index:: Authorization; Security voters
..  _security-voters:

==========================================
Security voters: decide what a user may do
==========================================

..  versionadded:: 15.0
    :changelog: feature-111236-1794934515

**Security voters** decide whether a user may do something, for example open a
backend module. With a voter, an extension can restrict decisions of the TYPO3
Core, or decide on its own rules. TYPO3 uses the authorization checker of the
Symfony package `symfony/security-core` for this.

..  contents:: Table of contents

..  _security-voters-decision:

How voters make a decision
==========================

A decision has three parts:

Principal
    The user for whom the decision is made: a backend user or a frontend user.
    A request without a login has no principal.

Attribute
    What the user wants to do, for example :php:`Scope::ACCESS`, or the role
    that the user needs.

Subject
    The object that the user wants to use, for example a backend module.

Each voter grants the access, denies it, or abstains. The access is granted if
at least one voter grants it and no voter denies it. If all voters abstain, the
access is denied.

A voter of an extension can therefore restrict each decision, but it can never
grant what another voter denies.

..  _security-voters-ask:

Ask for a decision
==================

Inject the :php:`AuthorizationCheckerInterface` and call :php:`isGranted()`. It
decides for the user of the current request:

..  literalinclude:: /_Examples/my_extension_security_voters/Classes/Service/ModuleLinkService.php
    :caption: EXT:my_extension_security_voters/Classes/Service/ModuleLinkService.php
    :emphasize-lines: 21-24,29-31

To ask for another user, you need the
:php:`\TYPO3\CMS\Core\Authentication\Principal` object of that user. Wrap it in
a :php:`\TYPO3\CMS\Core\Security\Authorization\PrincipalUser` object, and pass
it to the method :php:`isGrantedForUser()` of the
:php:`\Symfony\Component\Security\Core\Authorization\UserAuthorizationCheckerInterface`.
TYPO3 has no public API yet to create a :php:`Principal` object.

..  _security-voters-write:

Write a voter
=============

A voter is a class with the attribute
:php:`#[\TYPO3\CMS\Core\Attribute\AsSecurityVoter]`. Extend
:php:`\TYPO3\CMS\Core\Security\Authorization\Voter\PrincipalVoter` and
implement two methods:

:php:`supports()`
    Returns `true` if the voter decides on this attribute and subject.
    Otherwise, the voter abstains.

:php:`voteOnPrincipal()`
    Returns `true` to grant the access, and `false` to deny it. TYPO3 does not
    call it for a request without a login. It denies the access instead.

The following voter allows only administrators to open the page information
overview, also if a backend group grants the module:

..  literalinclude:: /_Examples/my_extension_security_voters/Classes/Security/InfoModuleVoter.php
    :caption: EXT:my_extension_security_voters/Classes/Security/InfoModuleVoter.php

You can read these properties and methods of the principal. All others are
internal:

:php:`$principal->context->role`
    The role as a case of the enum
    :php:`\TYPO3\CMS\Core\Security\PermissionSet\PrincipalRole`. To check it,
    use the method :php:`hasRole()` of the voter.

:php:`$principal->context->id`
    The ID of the user.

:php:`$principal->context->groupIds`
    The IDs of the groups of the user, including their subgroups.

:php:`$principal->isBackendUser()`
    Whether the principal is a backend user.

..  warning::
    A frontend user and a backend user can have the same ID, and so can their
    groups. Call :php:`$principal->isBackendUser()` before you compare an ID.
    Otherwise, a frontend user can get access that is meant for a backend user.

..  _security-voters-roles:

Roles
=====

The enum :php:`\TYPO3\CMS\Core\Security\Authorization\SecurityRole` contains
the roles that you can pass to :php:`isGranted()`:

`USER`
    Each user who is logged in, in the backend or in the frontend.

`BACKEND_USER`
    Each backend user.

`FRONTEND_USER`
    Each frontend user who is logged in.

`ADMIN`
    Administrators and system maintainers.

`MAINTAINER`
    System maintainers.

`SYSTEM`
    Reserved for the system itself. TYPO3 does not give this role to a user yet.

A user also has one role for each group, for example `ROLE_BACKEND_GROUP_3` or
`ROLE_FRONTEND_GROUP_5`.

There is no role for visitors who are not logged in. To find out whether a user
is logged in, pass the constant :php:`IS_AUTHENTICATED` of
:php:`\Symfony\Component\Security\Core\Authorization\Voter\AuthenticatedVoter`
to :php:`isGranted()`.

..  _security-voters-core:

Decisions of the TYPO3 Core
===========================

TYPO3 asks the voters whether a user may open a backend module, see
`Access to a backend module <https://docs.typo3.org/permalink/t3coreapi:confval-backend-module-access>`_.

..  versionadded:: 15.0
    :changelog: feature-111237-1795017600

TYPO3 also asks them for the permissions that a backend group grants: tables,
exclude fields, values of a field with
`authMode <https://docs.typo3.org/permalink/t3tca:confval-select-single-authmode>`_,
languages, page types, dashboard widgets, MFA providers, and custom options.
Administrators and system maintainers have all these permissions without a
grant.

The attributes and subjects for these permissions are not public API yet. Only
:php:`Scope::ACCESS` for backend modules is public.

..  note::
    Some parts of the TYPO3 Core read the permissions directly from the backend
    user and do not ask the voters yet. If you restrict a permission with a
    voter, test each place where it matters.
