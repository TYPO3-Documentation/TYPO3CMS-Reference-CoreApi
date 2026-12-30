:navigation-title: UriBuilder

..  include:: /Includes.rst.txt
..  index:: pair: Extbase; UriBuilder
..  _extbase-routing-uri-builder:
..  _extbase-uri-builder:
..  _uri-builder-api:

=====================================
Generating URLs with the `UriBuilder`
=====================================

The :php-short:`\TYPO3\CMS\Extbase\Mvc\Web\Routing\UriBuilder` generates URLs
for Extbase actions. When routing configuration is in place, it produces the
clean URL defined by the matching route variant. Without routing configuration
it produces the raw namespaced query string.

The `UriBuilder` is available in two contexts: inside a controller action via
:php:`$this->uriBuilder`, and inside Fluid templates via :html:`<f:link.action>`
and :html:`<f:uri.action>`.


..  _extbase-routing-uri-builder-controller:
..  _extbase-uri-builder-controller:
..  _extbase-uri-builder-other:

Generating URLs in a controller action
======================================

Use :php:`uriFor()` to generate a URL for any action. It is available as
:php:`$this->uriBuilder->uriFor()` in any controller action. The following
action passes the URL of the conference to the template, so that visitors can
share it:

..  literalinclude:: /_Examples/my_extension_routing/Classes/Controller/ConferenceController.php
    :caption: EXT:my_extension_routing/Classes/Controller/ConferenceController.php
    :visible-lines: 36-52
    :emphasize-lines: 42-45

:php:`uriFor()` signature:

..  code-block:: php
    :caption: Signature of UriBuilder::uriFor()

    uriFor(
        ?string $actionName = null,
        ?array $controllerArguments = null,
        ?string $controllerName = null,
        ?string $extensionName = null,
        ?string $pluginName = null,
    ): string

All parameters are optional. When omitted, the current controller and extension
are used. Without :php:`$pluginName`, Extbase uses the current plugin if it has
the action, or else the plugin of the extension that has it. If several other
plugins have the action, Extbase throws an exception. Pass :php:`$pluginName`
in that case, and :php:`$extensionName` as well when linking to another
extension.


..  _extbase-routing-uri-builder-target-page:

Linking to a plugin on a different page
=======================================

The most common routing mistake: list and detail are on separate pages, but
the list template generates detail links without telling the UriBuilder which
page to target. The result is a link back to the list page instead of the
detail page.

Use :php:`setTargetPageUid()` before calling :php:`uriFor()`. :php:`reset()`
clears all previously set options — call it before you generate another URL.
The following action redirects to the next conference:

..  literalinclude:: /_Examples/my_extension_routing/Classes/Controller/ConferenceController.php
    :caption: EXT:my_extension_routing/Classes/Controller/ConferenceController.php
    :visible-lines: 54-70
    :emphasize-lines: 61-65

The UID of the detail page comes from the settings of the plugin, so it does
not need to be hardcoded. The site set in :ref:`List and detail on separate
pages <extbase-routing-examples-separate-pages>` defines it. If the setting is
missing, the action links to the current page.


..  _extbase-routing-uri-builder-absolute:

Absolute URLs
=============

For use in emails, JSON responses, or links that visitors share, generate an
absolute URL with :php:`setCreateAbsoluteUri(true)`, as in the example in
:ref:`Generating URLs in a controller action
<extbase-routing-uri-builder-controller>`. A redirect does not need it, because
:php:`redirectToUri()` completes a relative URL itself.


..  _extbase-routing-uri-builder-fluid:
..  _extbase-uri-builder-viewhelper:

Generating URLs in Fluid templates
==================================

:html:`<f:link.action>` and :html:`<f:uri.action>` are the Fluid equivalents of
:php:`uriFor()`. When routing configuration is in place, they produce the
same clean URLs automatically. To link to a plugin on a different page, use
:html:`pageUid`. Without a value, the link leads to the current page:

..  literalinclude:: /_Examples/my_extension_routing/Resources/Private/Templates/Conference/List.fluid.html
    :caption: EXT:my_extension_routing/Resources/Private/Templates/Conference/List.fluid.html
    :visible-lines: 1-16
    :emphasize-lines: 6-13

For a plain URL string without an :html:`<a>` tag, use :html:`<f:uri.action>`
with the same attributes — useful when you need to construct the link yourself:

..  code-block:: html
    :caption: EXT:my_extension_routing/Resources/Private/Templates/Conference/List.fluid.html

    <a href="{f:uri.action(action: 'show', controller: 'Conference', arguments: '{conference: conference}', pageUid: settings.detailPageUid)}"
       title="{conference.title}"
       class="conference-link">{conference.title}</a>

..  seealso::

    *   `f:link.action ViewHelper reference <https://docs.typo3.org/permalink/t3viewhelper:typo3-fluid-link-action>`_
    *   `f:uri.action ViewHelper reference <https://docs.typo3.org/permalink/t3viewhelper:typo3-fluid-uri-action>`_


..  _extbase-routing-uri-builder-checklist:

Why is my URL not clean?
========================

If a URL comes out as a raw query string with `cHash` instead of the
expected clean URL, work through this list:

*   **No enhancer configured** — the plugin has no entry under
    :yaml:`routeEnhancers` in
    :file:`EXT:my_extension_routing/Configuration/Sets/Main/route-enhancers.yaml`
    or :file:`config/sites/<site-identifier>/config.yaml`.
*   **Wrong page** — :php:`setTargetPageUid()` (or :html:`pageUid` in Fluid)
    is missing or points to the wrong page. The enhancer's :yaml:`limitToPages`
    must include the target page UID or match the page via an expression.
*   **No matching route variant** — the controller/action combination passed to
    :php:`uriFor()` does not match any :yaml:`_controller` entry in the
    :yaml:`routes` list in
    :file:`EXT:my_extension_routing/Configuration/Sets/Main/route-enhancers.yaml`.
*   **Argument is null** — a placeholder with an aspect receives :php:`null`.
    TYPO3 also skips a route without this placeholder if the link passes the
    argument as :php:`null`. Leave out the argument instead.
*   **Missing aspect** — a placeholder has a `\d+` requirement but no
    :ref:`StaticRangeMapper <extbase-routing-aspects-static-range>` or
    :ref:`StaticValueMapper <extbase-routing-aspects-static-value>` aspect,
    so TYPO3 cannot treat the parameter as static and appends `cHash`.
*   **Stale cache** — after changing the site configuration, clear all caches
    via :guilabel:`Admin Tools > Maintenance`.

With URLs generating correctly, see
:ref:`Routing examples and common mistakes <extbase-routing-examples>` for
complete worked examples covering the most common plugin configurations.
