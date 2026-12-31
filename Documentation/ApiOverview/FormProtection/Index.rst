..  include:: /Includes.rst.txt
..  index::
    Form protection tool
    Cross-site request forgery
    CSRF
..  _csrf:
..  _csrf-backend:

====================
Form protection tool
====================

The TYPO3 Core provides a generic way of protecting forms against cross-site
request forgery (CSRF).

..  attention::
    This **requires a logged-in user** in the frontend or the backend. CSRF
    protection is not supported for anonymous users: if there are no logged-in users,
    the token generated is just a :php:`dummyToken`. See :issue:`77403` for details.

For each form in the backend/frontend (or link that changes some data), create a
token and insert it as a hidden form element. You can choose any name for the
hidden field. TYPO3 does not read it: your code reads the token from this field
and passes it to :php:`validateToken()`.

..  _csrf-examples:

Examples: Generate and validate a form token
============================================

..  literalinclude:: _FormProtectionExample.php
    :caption: EXT:my_extension/Classes/Controller/FormProtectionExample.php
    :emphasize-lines: 19

The three parameters of the :php:`generateToken()` method:

-   :php:`$formName`
-   :php:`$action` (optional)
-   :php:`$formInstanceName` (optional)

can be arbitrary strings, but they should make the form token as specific as
possible. For different forms (for example, BE user setup and editing a
:sql:`tt_content` record) or different records (with different UIDs) from the
same table, those values should be different.

For editing a :sql:`tt_content` record, the call could look like this:

..  code-block:: php
    :caption: EXT:my_extension/Classes/Controller/FormProtectionExample.php (Excerpt)

    $formToken = $formProtection->generateToken('tt_content', 'edit', (string)$uid);

When processing the data that has been submitted by the form, you can check that
the form token is valid like this:

..  code-block:: php
    :caption: EXT:my_extension/Classes/Controller/FormProtectionExample.php (Excerpt)
    :emphasize-lines: 2

    if ($dataHasBeenSubmitted &&
        $formProtection->validateToken(
            $request->getParsedBody()['formToken'] ?? '',
            'BE user setup',
            'edit'
        ) ) {
        // process the data
    } else {
        // No need to do anything here, as the backend form protection will
        // create a flash message for an invalid token
    }

To get the form protection, use
:php-short:`\TYPO3\CMS\Core\FormProtection\FormProtectionFactory::createFromRequest()`.
See :ref:`FormProtectionExample class <csrf-examples>` at the top of this page.
The :php:`createFromRequest()` method checks the request and the logged-in users,
and picks the first type that matches:

#.  Install Tool, if the request is an Install Tool request.
#.  Frontend, if it is a frontend request and a frontend user is logged in.
#.  Backend, if a backend user is logged in.

A frontend user and a backend user can be logged in at the same time. In this
case, frontend requests use the frontend type and backend requests use the
backend type. If only a backend user is logged in, frontend requests use the
backend type too. If none of the types match, form protection is disabled and
the token is just a :php:`dummyToken`.

If you know which type you need, you can name it yourself by using
:php-short:`\TYPO3\CMS\Core\FormProtection\FormProtectionFactory::createForType()`
instead:

..  code-block:: php
    :caption: EXT:my_extension/Classes/Controller/FormProtectionExample.php (Excerpt)

    // For backend
    $formProtection = $this->formProtectionFactory->createForType('backend');

    // For frontend
    $formProtection = $this->formProtectionFactory->createForType('frontend');
