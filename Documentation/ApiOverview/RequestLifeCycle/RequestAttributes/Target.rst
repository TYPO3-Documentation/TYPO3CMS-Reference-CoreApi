..  include:: /Includes.rst.txt

..  index::
    Request attribute; Target
..  _typo3-request-attribute-target:

======
Target
======

The `target` frontend request attribute provides the target of an eID
request: the value that is registered for the eID in
`eID_include <https://docs.typo3.org/permalink/t3coreapi:typo3confvars-fe-eid-include>`_.
The eID middleware sets this attribute and calls the target with this
request. The rest of the middleware chain does not run, so only the target
itself gets the attribute.

Example:

..  code-block:: php
    :caption: EXT:my_extension/Classes/Controller/MyEidController.php (excerpt)

    $target = $request->getAttribute('target');

In the backend, the target of a route is not a request attribute. It is the
option `target` of the
`route <https://docs.typo3.org/permalink/t3coreapi:typo3-request-attribute-route>`_:

..  code-block:: php
    :caption: EXT:my_extension/Classes/Controller/MyBackendController.php (excerpt)

    $target = $request->getAttribute('route')->getOption('target');
