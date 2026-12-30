..  include:: /Includes.rst.txt

..  index::
    Request attribute; PageContext
..  _typo3-request-attribute-page-context:

============
Page context
============

..  versionadded:: 15.0
    :changelog: feature-93789-1794239825

    The request attribute is public API. In TYPO3 v14, it is internal.

The backend request attribute `pageContext` tells a backend module or route
which page the request is about. It holds a
:php:`\TYPO3\CMS\Backend\Context\PageContext` object with the page record,
the page TSconfig, the permissions of the backend user, and the languages of
the page.

..  _typo3-request-attribute-page-context-availability:

When the page context is available
==================================

TYPO3 adds the attribute to the request of:

*   Every backend module that shows the page tree. The module sets the
    `navigation component <https://docs.typo3.org/permalink/t3coreapi:confval-backend-module-navigationcomponent>`_
    `@typo3/backend/tree/page-tree-element` itself or inherits it from its
    parent module.
*   Every backend route that sets the option `requestPageContext`, see
    `Page context in a backend route <https://docs.typo3.org/permalink/t3coreapi:backend-routing-page-context>`_.

The attribute is missing if no backend user is logged in, or if TYPO3 cannot
create the page context. Check it before you use it.

..  _typo3-request-attribute-page-context-example:

Example: Read the current page in a backend module
==================================================

Call :php:`isAccessible()` before you work with the page. In a module, it
returns `false` if the page was deleted, or if no page is selected and the
user is not an administrator:

..  literalinclude:: _PageContext/_ConferenceController.php
    :caption: EXT:my_extension/Classes/Controller/ConferenceController.php
    :emphasize-lines: 22-29

If the user may not see the selected page, TYPO3 rejects the request before
it calls the module. TYPO3 does not do this for a route with the option
`requestPageContext`. The page context then exists, but
:php:`isAccessible()` returns `false`, so the controller has to check it.

..  _typo3-request-attribute-page-context-page:

How TYPO3 finds the page
========================

TYPO3 uses the first of these arguments that the request contains:

#.  `id`: the ID of the page.
#.  `edit`: the page of the edited record, or the page on which a new record
    is created.
#.  `cmd`: the page of the deleted record, or the target page if a record is
    copied or moved.

Without any of them, the page context is created for page `0`.

..  _typo3-request-attribute-page-context-properties:

Properties of the page context
==============================

`pageId`
    The ID of the requested page, even if the user has no access to it.

`pageRecord`
    The page record as an array, or `null` if the user has no access.

`site`
    The site from the request attribute
    `site <https://docs.typo3.org/permalink/t3coreapi:typo3-request-attribute-site>`_.
    TYPO3 currently finds it with the argument `id` only. Without `id`, this
    property holds a :php:`\TYPO3\CMS\Core\Site\Entity\NullSite` object, and
    the languages of the site are missing. If you need them, add `id` to the
    request, also if it contains `edit` or `cmd`.

`pageAncestry`
    The page and its parent pages in the workspace of the user, as a
    :php:`\TYPO3\CMS\Core\Domain\PageAncestry` object. It is `null` for page
    `0` and if the user has no access.

`pageTsConfig`
    The page TSconfig as an array without the trailing dots in the keys. If
    the user has no access, it is the page TSconfig of page `0`.

`pagePermissions`
    The permissions of the user on the page, as a
    :php:`\TYPO3\CMS\Core\Type\Bitmask\Permission` object.

`selectedLanguageIds`
    The IDs of the languages that the user selected and that exist on this
    page. If there are none, it contains only the default language `0`.

`languageInformation`
    The languages and translations of the page, see
    `Languages of the page <https://docs.typo3.org/permalink/t3coreapi:typo3-request-attribute-page-context-languages>`_.

..  _typo3-request-attribute-page-context-languages:

Languages of the page
=====================

The property `languageInformation` holds a
:php:`\TYPO3\CMS\Backend\Domain\Model\Language\PageLanguageInformation`
object. It tells you which translations of the page exist, and which ones the
user can create.

Its property `languageItems` contains one
:php:`\TYPO3\CMS\Backend\Domain\Model\Language\LanguageItem` object for each
language, with the title and the flag of the language. You can use it to
build a language menu. The status of a language is a case of the enum
:php:`\TYPO3\CMS\Backend\Domain\Model\Language\LanguageStatus`:

`Existing`
    The page has a translation in this language, or it is the default
    language.

`Creatable`
    The user can create a translation in this language.

`Unavailable`
    The user has no access to the language, or cannot create the missing
    translation.

..  _typo3-request-attribute-page-context-api:

API
===

TYPO3 creates these objects. Do not create them in your extension: their
constructors are internal.

..  typo3:api-class:: \TYPO3\CMS\Backend\Context\PageContext

..  typo3:api-class:: \TYPO3\CMS\Backend\Domain\Model\Language\PageLanguageInformation

..  typo3:api-class:: \TYPO3\CMS\Backend\Domain\Model\Language\LanguageItem
