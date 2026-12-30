:navigation-title: Aspects

..  include:: /Includes.rst.txt
..  index:: pair: Extbase; Routing aspects
..  _extbase-routing-aspects:

===================================================
Routing aspects: mapping route placeholders to URLs
===================================================

A route placeholder like :samp:`{conference_slug}` is just a named capture group —
it matches any string segment in the URL. An aspect is what gives that
placeholder meaning: it translates between the raw internal value (typically a
UID) used by Extbase and the human-readable segment that appears in the URL.

Aspects are defined at enhancer level under the :yaml:`aspects` key, keyed by the
placeholder name they apply to.

..  seealso::

    *   `Routing aspects — full reference <https://docs.typo3.org/permalink/t3coreapi:routing-advanced-routing-configuration-aspects>`_ —
        all aspect types including `LocaleModifier` and custom mapper implementations.


..  _extbase-routing-aspects-persisted-alias:

`PersistedAliasMapper`
======================

The most common aspect for Extbase plugins, implemented by
:php:`\TYPO3\CMS\Core\Routing\Aspect\PersistedAliasMapper`. It looks up a
database record by its slug field to resolve a URL segment to a UID, and vice
versa when generating a URL.

..  literalinclude:: /_Examples/my_extension_routing/Configuration/Sets/Main/route-enhancers.yaml
    :caption: EXT:my_extension_routing/Configuration/Sets/Main/route-enhancers.yaml
    :emphasize-lines: 24-27

:yaml:`tableName`
    The database table that holds the records — typically the Extbase domain
    model table (:samp:`tx_{extension}_domain_model_{name}`).

:yaml:`routeFieldName`
    The field whose value is used as the URL segment. This should be a TCA
    :ref:`type slug <t3tca:columns-slug>` field with `eval` set to
    `uniqueInSite`, so that the values are unique and URL-safe. Using a plain
    title field is possible but risky: special characters are not sanitized
    automatically, and if two records have the same title, TYPO3 only ever
    finds one of them.

:yaml:`routeValuePrefix` (optional)
    Set :yaml:`routeValuePrefix: '/'` only if the values in the field start
    with a :samp:`/`. This is the case for a slug field with the option
    `prependSlash`. The mapper then removes the slash from the URL segment. By
    default, the values of a slug field have no leading slash. If you set the
    prefix for such a field, the mapper does not find any record, and every
    detail URL leads to a 404 error.

When TYPO3 receives :samp:`/conferences/typo3camp-2025`, the mapper looks up the
record with :samp:`slug = 'typo3camp-2025'` in the table and passes its UID to
the action as the :yaml:`conference` argument. When generating a URL for a
conference with UID 42, it reads the slug field and inserts the value into the
URL — no UID ever appears in the address bar.


..  _extbase-routing-aspects-persisted-pattern:

`PersistedPatternMapper`
========================

Implemented by :php:`\TYPO3\CMS\Core\Routing\Aspect\PersistedPatternMapper`,
this combines multiple database fields into one URL segment. Useful when no slug
field exists and adding one is not an option — for example when extending a
third-party table.

..  code-block:: yaml
    :caption: EXT:my_extension_routing/Configuration/Sets/Main/route-enhancers.yaml

    aspects:
      conference_slug:
        type: PersistedPatternMapper
        tableName: tx_myextensionrouting_domain_model_conference
        routeFieldPattern: '^(?P<title>.+)-(?P<uid>\d+)$'
        routeFieldResult: '{title}-{uid}'

:yaml:`routeFieldPattern`
    A regular expression that matches the URL segment. Each named capture group
    has the name of a database field and matches the value of this field.

:yaml:`routeFieldResult`
    The template for the URL segment, using the named groups from
    :yaml:`routeFieldPattern`. Appending the UID (:samp:`{title}-{uid}`) guarantees
    uniqueness even when titles are not unique.

The mapper does not change the field values. The conference *TYPO3 Camp* with
the UID 1 gets the URL segment :samp:`TYPO3%20Camp-1`. All fields have to match
when TYPO3 resolves the URL, so the URL leads to a 404 error after an editor
changes the title.

The :php-short:`\TYPO3\CMS\Core\Routing\Aspect\PersistedAliasMapper` is preferred
whenever a slug field is available — it is simpler and its output is cleaner.
Use :php-short:`\TYPO3\CMS\Core\Routing\Aspect\PersistedPatternMapper` when
you need to construct the URL segment from multiple fields or when upgrading
from a realurl-era configuration that used title-plus-UID URLs.

..  seealso::

    `PersistedPatternMapper reference <https://docs.typo3.org/permalink/t3coreapi:routing-aspect-PersistedPatternMapper>`_


..  _extbase-routing-aspects-static-value:

`StaticValueMapper`
===================

Implemented by :php:`\TYPO3\CMS\Core\Routing\Aspect\StaticValueMapper`, this maps
a fixed set of values between their internal representation and a human-readable
URL segment. Suitable for arguments that can only take a known list of values —
status flags, type identifiers, named steps in a wizard.

..  literalinclude:: /_Examples/my_extension_routing/Configuration/Sets/Status/route-enhancers.yaml
    :caption: EXT:my_extension_routing/Configuration/Sets/Status/route-enhancers.yaml

The :yaml:`map` keys are the URL segments; the values are what Extbase receives
as the argument. A request to :samp:`/conferences/status/upcoming` passes `1`
to the action. A URL generated for status `3` produces
:samp:`/conferences/status/past`.

Because the full set of valid values is known, TYPO3 treats the parameter as
static and omits `cHash` from the generated URL.

For multi-language sites, the :yaml:`localeMap` varies the URL segments per
language without changing the internal values. On a page in German, the example
generates :samp:`/status/vergangen` for status `3`. The segment
:samp:`/status/past` then leads to a 404 error.

..  seealso::

    `StaticValueMapper reference <https://docs.typo3.org/permalink/t3coreapi:routing-aspect-StaticValueMapper>`_


..  _extbase-routing-aspects-static-range:

`StaticRangeMapper`
===================

Implemented by :php:`\TYPO3\CMS\Core\Routing\Aspect\StaticRangeMapper`, this
declares that a placeholder accepts a value within a fixed range, such as the
numbers from 1 to 100 or the letters from a to z. The primary use case is
pagination. Unlike a bare `\d+` requirement, a
:php-short:`\TYPO3\CMS\Core\Routing\Aspect\StaticRangeMapper` marks the parameter
as static, which eliminates `cHash` from paginated URLs.

..  code-block:: yaml
    :caption: EXT:my_extension_routing/Configuration/Sets/Main/route-enhancers.yaml

    aspects:
      page:
        type: StaticRangeMapper
        start: '1'
        end: '100'

Set :yaml:`end` to the maximum sensible value for your use case. The example uses
`100` pages. A single :php-short:`\TYPO3\CMS\Core\Routing\Aspect\StaticRangeMapper`
accepts at most 1000 values. In addition, the values of all
:php-short:`\TYPO3\CMS\Core\Routing\Aspect\StaticRangeMapper` and
:php-short:`\TYPO3\CMS\Core\Routing\Aspect\StaticValueMapper` aspects of one
route may result in at most 10000 combinations, see the
:ref:`date-based archive <extbase-routing-examples-date-filter>`.

A value outside the configured range does not fit the route. TYPO3 tries the
next route, and returns a 404 error if no route fits, rather than passing an
out-of-range value to the action.

..  seealso::

    `StaticRangeMapper reference <https://docs.typo3.org/permalink/t3coreapi:routing-aspect-StaticRangeMapper>`_


..  _extbase-routing-aspects-fallback:

Handling deleted or hidden records
==================================

When a :php-short:`\TYPO3\CMS\Core\Routing\Aspect\PersistedAliasMapper` cannot
resolve a slug — because the record has been deleted, hidden, or its slug
changed — TYPO3 returns a 404 by default. For most sites, this is the right
answer, because it tells search engines that the page no longer exists. The
:yaml:`fallbackValue` property changes this behavior.

..  literalinclude:: /_Examples/my_extension_routing/Configuration/Sets/Fallback/route-enhancers.yaml
    :caption: EXT:my_extension_routing/Configuration/Sets/Fallback/route-enhancers.yaml
    :emphasize-lines: 20-21

With :yaml:`fallbackValue: null`, the action receives :php:`null` for that
argument instead of a 404. Declare the action parameter as nullable and handle
it explicitly — for example by redirecting to the list:

..  literalinclude:: /_Examples/my_extension_routing/Classes/Controller/ConferenceController.php
    :caption: EXT:my_extension_routing/Classes/Controller/ConferenceController.php
    :visible-lines: 36-52
    :emphasize-lines: 38-40

A string :yaml:`fallbackValue` passes that string as the argument value instead,
such as the UID of a default record.

..  warning::

    With a :yaml:`fallbackValue`, the route accepts every path below the page:
    :samp:`/conferences/any/other/path` leads to the action as well. If your
    slugs contain no slashes, add the requirement
    :yaml:`conference_slug: '[^/]+'` to the enhancer. Deeper paths then lead to
    a 404 error again.

    The route still accepts every single segment, so list it last. Even then,
    a URL with a page number outside the configured range leads to the action
    instead of a 404 error.

    Always set :yaml:`limitToPages` for such an enhancer. Without it, the route
    also applies to the home page, and unknown URLs of the whole site no longer
    lead to a 404 error.

..  seealso::

    `Aspect fallback value handling <https://docs.typo3.org/permalink/t3coreapi:routing-aspect-fallback-handling>`_


..  _extbase-routing-aspects-precedence:

Aspects and requirements together
=================================

If a placeholder has both a
:ref:`requirements <extbase-routing-routes-requirements>` entry and an
:yaml:`aspects` entry, TYPO3 applies both: the value in the URL has to match the
regular expression, and the aspect has to resolve it. When a URL is generated,
the value the aspect produces has to match the regular expression as well.

Therefore, write the requirement for the value in the URL, not for the value
the action receives. For a
:php-short:`\TYPO3\CMS\Core\Routing\Aspect\PersistedAliasMapper` this is the
slug, for a :php-short:`\TYPO3\CMS\Core\Routing\Aspect\StaticValueMapper` the
keys of :yaml:`map`. A requirement :yaml:`'\d+'` on a placeholder whose
:php-short:`\TYPO3\CMS\Core\Routing\Aspect\StaticValueMapper` maps
:samp:`march` to `03` makes the route unusable: :samp:`march` is not a number,
so TYPO3 skips the route both for incoming and for generated URLs.

Without a requirement, TYPO3 accepts any value for a placeholder that has an
aspect, slashes included, and leaves the decision to the aspect. An additional
requirement is rarely needed.

With aspects configured, the next step is generating URLs from controller
actions and Fluid templates — see
:ref:`Generating URLs with the UriBuilder <extbase-routing-uri-builder>`.
