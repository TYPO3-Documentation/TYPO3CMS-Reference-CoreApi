..  include:: /Includes.rst.txt

..  index::
    Request attribute; Target
..  _typo3-request-attribute-target:

======
Target
======

The `target` request attribute is only set for eID requests.

An eID request calls a PHP method directly, without rendering a page. You
register the method under a name of your choice, the eID, in
`eID_include <https://docs.typo3.org/permalink/t3coreapi:typo3confvars-fe-eid-include>`_:

..  code-block:: php
    :caption: EXT:my_extension/ext_localconf.php

    $GLOBALS['TYPO3_CONF_VARS']['FE']['eID_include']['my_eid']
        = \MyVendor\MyExtension\Controller\MyEidController::class . '::handle';

A request to `https://example.org/?eID=my_eid` now calls this method. Inside
the method, the `target` attribute contains the value
`MyVendor\\MyExtension\\Controller\\MyEidController::handle`. TYPO3 uses this
attribute internally to find the method it calls. If you need it in the
method, read it like this:

..  code-block:: php
    :caption: EXT:my_extension/Classes/Controller/MyEidController.php (excerpt)

    $target = $request->getAttribute('target');

Backend requests have no `target` attribute. In the backend, every URL belongs
to a route, and the name of the controller method for the route is in the
`target` option. TYPO3 stores the route in the request attribute
`route <https://docs.typo3.org/permalink/t3coreapi:typo3-request-attribute-route>`_,
so you read the target from that:

..  code-block:: php
    :caption: EXT:my_extension/Classes/Controller/MyBackendController.php (excerpt)

    $target = $request->getAttribute('route')->getOption('target');
