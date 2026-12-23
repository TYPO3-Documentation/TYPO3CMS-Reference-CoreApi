:navigation-title: Session Data

..  include:: /Includes.rst.txt
..  index:: Sessions; Data
..  _session-data:

============
Session data
============

A session lets TYPO3 remember data about a website visitor from one request to
the next, for example the contents of a shopping basket. This also works for
visitors who are not logged in.

Where TYPO3 stores this data depends on the
`Session storage configuration <https://docs.typo3.org/permalink/t3coreapi:session-storage>`_.

To read and save session data in your own PHP code, use the following methods in
the :php-short:`\TYPO3\CMS\Frontend\Authentication\FrontendUserAuthentication` class:

:php:`FrontendUserAuthentication::getKey($type, $key)`
    Returns the data that was saved under the name :php:`$key`, or :php:`null` if
    there is none.
:php:`FrontendUserAuthentication::setKey($type, $key, $data)`
    Adds data to the session under the name :php:`$key`, or replaces the data that
    is already there.
:php:`FrontendUserAuthentication::storeSessionData()`
    Saves all changes now, instead of at the end of the request.

Setting :php:`$type` to `ses` saves the data until the session ends and setting
it to `user` saves it permanently for a particular logged-in user.

The middleware
:php-short:`\TYPO3\CMS\Frontend\Middleware\FrontendUserAuthenticator`
automatically calls :php:`storeSessionData()` at the end of each frontend
request, so data set with :php:`setKey()` will then be available in the next
request. Only call :php:`storeSessionData()` yourself if the data needs to be
saved before the request ends.

..  _session-data-example-multi-step:

Example: save shopping basket into user session
===============================================

Let us assume we have an Extbase Controller for a shopping basket. We want to
preserve the data the user enters before closing the browser
window. This should also work for non logged-in users.

We can use :php:`$this->request->getAttribute('frontend.user')`
to create a frontend user on the fly if none exists.

If no `Frontend user <https://docs.typo3.org/permalink/t3coreapi:frontend-user-api>`_
is currently logged in, an anonymous frontend user will be created on the fly.

In the browser of the current user a session cookie will be set linking
them to the anonymous frontend user.

..  literalinclude:: _codesnippets/_ShoppingCartController.php
    :caption: packages/my_extension/Classes/Controller/ShoppingCartController.php
