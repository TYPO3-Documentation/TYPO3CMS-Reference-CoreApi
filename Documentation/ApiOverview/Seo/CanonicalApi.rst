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

Parameters in the canonical URL
===============================

The canonical URL only contains parameters that are part of the route. TYPO3
leaves out all other query parameters, such as `?utm_source=newsletter`.

If a parameter changes the content of the page, configure a
`route enhancer <https://docs.typo3.org/permalink/t3coreapi:routing-advanced-routing-configuration-enhancers>`_
for it. For example, a detail page needs the parameter that selects the record.

TYPO3 also leaves out a route parameter if it is listed in
`excludedParameters <https://docs.typo3.org/permalink/t3coreapi:confval-typo3-conf-vars-fe-cachehash-excludedparameters>`_.
To keep such a parameter in the canonical URL, add it to
`additionalCanonicalizedUrlParameters <https://docs.typo3.org/permalink/t3coreapi:confval-typo3-conf-vars-fe-additionalcanonicalizedurlparameters>`_:

..  code-block:: php
    :caption: EXT:my_sitepackage/ext_localconf.php

    $GLOBALS['TYPO3_CONF_VARS']['FE']['additionalCanonicalizedUrlParameters'][]
      = 'tx_myextension_list[filter]';

..  _canonicalapi-event-define-url:

Using an event to define the URL
================================

The process will trigger the event
:ref:`ModifyUrlForCanonicalTagEvent <ModifyUrlForCanonicalTagEvent>` which can
be used to set the actual URL to use.
