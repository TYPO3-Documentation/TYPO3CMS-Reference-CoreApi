..  include:: /Includes.rst.txt
..  index:: Canonical
..  _canonicalapi:

=============
Canonical API
=============

A brief explanation happens in :ref:`Search engine optimization (SEO) <seo>`.

In general the system will generate the canonical using the same logic as for
cHash.

..  note::
    The canonical API is provided by the optional system extension
    EXT:seo. You can find information about how to install and use it in the
    :doc:`EXT:seo manual <ext_seo:Index>`.

..  _canonicalapi-additionalparameters:

Including specific arguments for the URL generation
===================================================

TYPO3 will building a URI of the current page and append query strings
which are needed for the cHash calculation (vital arguments to uniquely identify
the given content URI). This is especially important with for example detail pages of records. The query parameters are crucial to show the right content.

It is possible to additionally include specific arguments.
This is achieved by adding those arguments to the configuration:

..  code-block:: php
    :caption: EXT:my_sitepackage/ext_localconf.php

    $GLOBALS['TYPO3_CONF_VARS']['FE']['additionalCanonicalizedUrlParameters'][] = 'example_argument_name';

It is possible to include nested arguments:

..  code-block:: php
    :caption: EXT:my_sitepackage/ext_localconf.php

    $GLOBALS['TYPO3_CONF_VARS']['FE']['additionalCanonicalizedUrlParameters'][] = 'example_argument_name[second_level]';

Non-vital arguments in general should be excluded from cHash and not be listed
as `additionalCanonicalizedUrlParameters`. See the possible options in
:ref:`Caching <caching>` regarding excluding arguments from cHash.

The idea behind that is:

   If a URL is worth caching (because it has different content) it is worth having a canonical as well.

   — https://github.com/TYPO3-Documentation/TYPO3CMS-Reference-CoreApi/pull/1326#issuecomment-788741312

..  _canonicalapi-uncached-plugin:

Setting the canonical URL in an uncached plugin
===============================================

..  versionadded:: 15.0
    :changelog: feature-101388-1795073742

An uncached plugin can replace the canonical URL with the
`MetaTag API <https://docs.typo3.org/permalink/t3coreapi:metatagapi>`_ and the
property `canonical`. In this example, the page shows a list of products. If the
URL contains a category, the plugin adds this category to the canonical URL:

..  literalinclude:: /_Examples/my_extension/Classes/UserFunctions/ProductList.php
    :caption: EXT:my_extension/Classes/UserFunctions/ProductList.php
    :emphasize-lines: 31-33

The plugin must be uncached, for example a `USER_INT` object or an Extbase
action that is not cached:

..  code-block:: typoscript
    :caption: EXT:my_extension/Configuration/Sets/Main/setup.typoscript

    page.10 = USER_INT
    page.10.userFunc = MyVendor\MyExtension\UserFunctions\ProductList->render

A page has only one canonical URL. The method :php:`addProperty()` therefore
always replaces the previous one. To output no canonical tag, remove the
property:

..  code-block:: php

    $this->metaTagManagerRegistry
      ->getManagerForProperty('canonical')
      ->removeProperty('canonical');

..  note::
    This does not work in a cached plugin. :composer:`typo3/cms-seo` generates
    the canonical URL after the cached plugins and overwrites their value. Use
    the
    `event <https://docs.typo3.org/permalink/t3coreapi:canonicalapi-event-define-url>`_
    instead.

..  _canonicalapi-event-define-url:

Using an event to define the URL
================================

The process will trigger the event
:ref:`ModifyUrlForCanonicalTagEvent <ModifyUrlForCanonicalTagEvent>` which can
be used to set the actual URL to use.
