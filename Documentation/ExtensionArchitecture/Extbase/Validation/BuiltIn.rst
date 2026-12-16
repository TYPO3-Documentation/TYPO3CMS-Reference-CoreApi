:navigation-title: Built-in validators

..  include:: /Includes.rst.txt
..  index:: pair: Extbase; Built-in validators
..  _extbase-validation-builtin:
..  _extbase-validator:
..  _extbase-validator-conjunction:
..  _extbase-validator-disjunction:

===================================================
Built-in validators and the `#[Validate]` attribute
===================================================

Extbase ships a set of validators that cover the most common input constraints.
They are attached to action parameters and model properties using the
:php:`#[Validate]` attribute. Multiple :php:`#[Validate]` attributes on the
same target are treated as a conjunction. All of them must pass.

..  contents:: On this page
    :local:
    :depth: 2


..  _extbase-validation-builtin-syntax:
..  _extbase-validation-arguments:
..  _extbase-validator-multiple-example:

Syntax of the `#[Validate]` attribute
=====================================

The attribute takes the validator name as its first argument and an optional
`options` array:

..  literalinclude:: _snippets/_ConferenceWithValidators.php
    :caption: EXT:my_extension/Classes/Domain/Model/Conference.php

The validator name can be either a short name (for built-in validators listed
below) or a fully qualified class name for :ref:`custom validators
<extbase-validation-custom>`:

..  code-block:: php
    :caption: Short name vs. fully qualified class name

    // Short name — built-in validators only
    #[Validate('NotEmpty')]

    // Fully qualified class name — required for custom validators
    #[Validate(\MyVendor\MyExtension\Validation\Validator\SlugValidator::class)]

..  _extbase-validation-builtin-empty:

Empty values and the `acceptsEmptyValues` flag
==============================================

Most built-in validators skip validation if the value is :php:`null` or an
empty string. This is intentional: a blank field is different
to a field being in the wrong format. Add `NotEmpty` to make sure
a field exists *and* that it is well-formed:

..  code-block:: php
    :caption: Requiring a non-empty, correctly formatted email address

    #[Validate('NotEmpty')]
    #[Validate('EmailAddress')]
    protected string $contactEmail = '';

Without `NotEmpty`, an empty string can silently pass `EmailAddress`
validation above.


..  _extbase-validation-builtin-reference:

Built-in validator reference
============================

The following validators are provided out of the box. This list covers the
validators available for general use. File upload validators are listed
separately in :ref:`File upload validators <extbase-validation-builtin-file>`.

..  _extbase-validation-builtin-notempty:
..  _extbase-validator-notempty:

`NotEmpty`
----------

Rejects :php:`null`, empty strings, empty arrays, and
`Countable <https://www.php.net/manual/en/class.countable.php>`_ objects with
a count of zero. This is the only built-in validator that does not accept
empty values. It is always executed.

Class: :php:`\TYPO3\CMS\Extbase\Validation\Validator\NotEmptyValidator`

..  list-table::
    :header-rows: 1
    :widths: 25 15 60

    * - Option
      - Default
      - Description
    * - `nullMessage`
      - built-in
      - Translation key or message shown when the value is :php:`null`.
    * - `emptyMessage`
      - built-in
      - Translation key or message shown when the value is empty.


..  _extbase-validation-builtin-stringlength:
..  _extbase-validator-stringlength:

`StringLength`
--------------

Checks that a string's character count (measured in UTF-8 characters) is
within the given bounds. Objects with a :php:`__toString()` method are
accepted and cast automatically.

Class: :php:`\TYPO3\CMS\Extbase\Validation\Validator\StringLengthValidator`

..  list-table::
    :header-rows: 1
    :widths: 25 15 60

    * - Option
      - Default
      - Description
    * - `minimum`
      - `0`
      - Minimum number of characters required.
    * - `maximum`
      - `PHP_INT_MAX`
      - Maximum number of characters allowed.


..  _extbase-validation-builtin-numberrange:
..  _extbase-validator-numberrange:
..  _extbase-validator-numberrange-example:
..  _extbase-validator-numberrange-options:

`NumberRange`
-------------

Checks that a numeric value falls within a given range (inclusive). If
`minimum` is greater than `maximum`, the values are swapped silently.

Class: :php:`\TYPO3\CMS\Extbase\Validation\Validator\NumberRangeValidator`

..  list-table::
    :header-rows: 1
    :widths: 25 15 60

    * - Option
      - Default
      - Description
    * - `minimum`
      - `0`
      - Minimum value accepted.
    * - `maximum`
      - `PHP_INT_MAX`
      - Maximum value accepted.


..  _extbase-validation-builtin-regularexpression:
..  _extbase-validator-regularexpression:
..  _extbase-validator-regularexpression-example-basic:
..  _extbase-validator-regularexpression-example-zip:
..  _extbase-validator-regularexpression-important:
..  _extbase-validator-regularexpression-use-cases:

`RegularExpression`
-------------------

Validates a value against a
`PCRE regular expression <https://www.php.net/manual/en/book.pcre.php>`_.
The expression is passed to :php:`preg_match()`. Include the
delimiters.

Class: :php:`\TYPO3\CMS\Extbase\Validation\Validator\RegularExpressionValidator`

..  list-table::
    :header-rows: 1
    :widths: 25 15 60

    * - Option
      - Default
      - Description
    * - `regularExpression`
      - *(required)*
      - The full PCRE pattern including delimiters, for example, `'/^[a-z]+$/i'`.

..  code-block:: php
    :caption: Restricting a slug to lowercase letters and hyphens

    #[Validate('RegularExpression', options: ['regularExpression' => '/^[a-z0-9\-]+$/'])]
    protected string $slug = '';

..  tip::

    The default error message for `RegularExpression` is the generic "The
    given subject did not match the pattern". Consider overriding it with a
    `message` option that tells the visitor what the field actually expects:

    ..  code-block:: php
        :caption: RegularExpression with a descriptive error message

        #[Validate('RegularExpression', options: [
            'regularExpression' => '/^[a-z0-9\-]+$/',
            'message' => 'LLL:my_extension.messages:error.slug.invalidCharacters',
        ])]
        protected string $slug = '';


..  _extbase-validation-builtin-emailaddress:
..  _extbase-validator-emailaddress:

`EmailAddress`
--------------

Checks that the value is a syntactically valid email address using
:php:`GeneralUtility::validEmail()`.

Class: :php:`\TYPO3\CMS\Extbase\Validation\Validator\EmailAddressValidator`

No options beyond the optional `message` override (see
:ref:`Customising error messages <extbase-validation-builtin-custom-messages>`).


..  _extbase-validation-builtin-url:
..  _extbase-validator-url:
..  _extbase-validator-url-behavior:
..  _extbase-validator-url-example-basic:
..  _extbase-validator-url-use-cases:

Url
---

Checks that the value is a valid URL using :php:`GeneralUtility::isValidUrl()`.

Class: :php:`\TYPO3\CMS\Extbase\Validation\Validator\UrlValidator`

No options beyond the optional `message` override.


..  _extbase-validation-builtin-text:
..  _extbase-validator-string:
..  _extbase-validator-text:

Text
----

Checks that the value does not contain HTML or XML tags (that is, the value equals
:php:`strip_tags($value)`). Useful for plain-text fields that should not accept
markup.

Class: :php:`\TYPO3\CMS\Extbase\Validation\Validator\TextValidator`

No options beyond the optional `message` override.


..  _extbase-validation-builtin-alphanumeric:
..  _extbase-validator-alphanumeric:

Alphanumeric
------------

Checks that a value contains alphanumeric characters only (letters and
digits). The exact character set depends on the locale.

Class: :php:`\TYPO3\CMS\Extbase\Validation\Validator\AlphanumericValidator`

No options beyond the optional `message` override.


..  _extbase-validation-builtin-integer:
..  _extbase-validator-integer:

Integer
-------

Checks that a value is a valid integer (or a string that represents one).

Class: :php:`\TYPO3\CMS\Extbase\Validation\Validator\IntegerValidator`

No options beyond the optional `message` override.


..  _extbase-validation-builtin-float:
..  _extbase-validator-float:

Float
-----

Checks that a value is a valid floating-point number (or a string that
represents one).

Class: :php:`\TYPO3\CMS\Extbase\Validation\Validator\FloatValidator`

No options beyond the optional `message` override.


..  _extbase-validation-builtin-number:

Number
------

Checks that a value is numeric. It accepts both integers and floats.

Class: :php:`\TYPO3\CMS\Extbase\Validation\Validator\NumberValidator`

No options beyond the optional `message` override.


..  _extbase-validation-builtin-boolean:
..  _extbase-validator-boolean:

Boolean
-------

Checks that a value is a boolean. Useful for checkboxes where the mapping
must produce exactly :php:`true` or :php:`false`.

Class: :php:`\TYPO3\CMS\Extbase\Validation\Validator\BooleanValidator`

No options beyond the optional `message` override.


..  _extbase-validation-builtin-datetime:
..  _extbase-validator-datetime:

`DateTime`
----------

Checks that a value is a :php:`\DateTime` or :php:`\DateTimeImmutable`
instance. Typically used after property mapping has converted a string
to a date object.

Class: :php:`\TYPO3\CMS\Extbase\Validation\Validator\DateTimeValidator`

No options beyond the optional `message` override.

..  _extbase-validation-builtin-collection:
..  _extbase-validator-collection:

`Collection` for the objects of an `ObjectStorage` or array
-----------------------------------------------------------

Validates each element of an array or an
:php-short:`\TYPO3\CMS\Extbase\Persistence\ObjectStorage`. Extbase adds this
validator itself to each property of a model that holds a collection with a
declared element type, such as `ObjectStorage<Session>`. It then applies the
validators of the element class to each element. A lazy loaded
`ObjectStorage` that is not loaded yet is not validated.

To apply one validator to each element, set it as `elementValidator`:

..  literalinclude:: _snippets/_ConferenceWithCollectionValidator.php
    :caption: EXT:my_extension/Classes/Domain/Model/Conference.php

Class: :php:`\TYPO3\CMS\Extbase\Validation\Validator\CollectionValidator`

..  list-table::
    :header-rows: 1
    :widths: 25 15 60

    * - Option
      - Default
      - Description
    * - `elementValidator`
      - –
      - Name of the validator for each element, for example `'EmailAddress'`.
    * - `elementType`
      - –
      - Class name of the elements. Each element is validated with the
        validators of this class.

If neither option is set, the validator does not check the elements.

..  _extbase-validation-builtin-collection-errors:

Validation errors of the elements of a collection
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

The validation result of an element is stored below the property path of
the collection, followed by the key of the element. For an array, this is the
array key. For an `ObjectStorage`, it is the position of the element, starting
at `0`. Form fields name an element the same way, such as `sessions.0.title`.
In a loop, use the index of the iteration for both:

..  literalinclude:: _snippets/_SessionErrors.fluid.html
    :caption: EXT:my_extension/Resources/Private/Templates/Conference/Edit.fluid.html

The `errorClass` of the form field finds the validation result of the element
as well. In PHP, :php:`$result->forProperty('sessions.0.title')` returns the
validation result of the title of the first session.

..  versionchanged:: 15.0
    :changelog: breaking-73717-1789516800

    Before, the key of an element of an `ObjectStorage` was an internal hash
    of the object, which `f:for` returns as its `key`. A lookup with this key
    now finds nothing. In the `for` argument of `f:form.validationResults`,
    replace the `key` of `f:for` by the index of the iteration.

..  _extbase-validation-builtin-file:

File upload validators
======================

..  versionadded:: 13.3
    :changelog: feature-104526-1722603089

The following validators are specifically designed for
:php:`\TYPO3\CMS\Core\Http\UploadedFile` instances or
:php-short:`\TYPO3\CMS\Extbase\Persistence\ObjectStorage` collections of uploaded
files. They are used in conjunction with the :php:`#[FileUpload]` attribute on
action parameters.

..  _extbase-validation-builtin-fileextension:

`FileExtension`
---------------

Checks that the uploaded file has an allowed file extension.

Class: :php:`\TYPO3\CMS\Extbase\Validation\Validator\FileExtensionValidator`

..  list-table::
    :header-rows: 1
    :widths: 25 75

    * - Option
      - Description
    * - `allowedExtensions`
      - Comma-separated list of allowed file extensions without the leading dot,
        for example `'jpg,jpeg,png'`.
    * - `useStorageDefaults`
      - If set to `true`, also allows the file extensions configured in
        `$GLOBALS['TYPO3_CONF_VARS']['SYS']['textfile_ext']`,
        `['mediafile_ext']` and `['miscfile_ext']`.

At least one of ``allowedFileExtensions`` or ``useStorageDefaults`` must be
set.


..  _extbase-validation-builtin-filesize:
..  _extbase-validator-file-size:

`FileSize`
----------

Checks that the uploaded file size falls within a given range.

Class: :php:`\TYPO3\CMS\Extbase\Validation\Validator\FileSizeValidator`

..  list-table::
    :header-rows: 1
    :widths: 25 75

    * - Option
      - Description
    * - `minimum`
      - Minimum file size as a string with unit, for example `'0B'`.
    * - `maximum`
      - Maximum file size as a string with unit, for example `'5M'`.


..  _extbase-validation-builtin-mimetype:
..  _extbase-validator-mime-type:

`MimeType`
----------

Checks that the uploaded file's :abbr:`MIME (Multipurpose Internet Mail Extensions)` type is in the allowed list.

Class: :php:`\TYPO3\CMS\Extbase\Validation\Validator\MimeTypeValidator`

..  list-table::
    :header-rows: 1
    :widths: 25 75

    * - Option
      - Description
    * - `allowedMimeTypes`
      - Array of allowed MIME type strings, for example
        `['image/jpeg', 'image/png']`.
    * - `ignoreFileExtensionCheck`
      - If set to `true`, disables the check that the file extension
        matches the detected MIME type. Defaults to `false`. Be aware of
        the security implications of setting this to `true`.


..  _extbase-validation-builtin-imagedimensions:
..  _extbase-validator-image-dimensions:

`ImageDimensions`
-----------------

Checks that an uploaded image's width and height fall within the given bounds.

Class: :php:`\TYPO3\CMS\Extbase\Validation\Validator\ImageDimensionsValidator`

..  list-table::
    :header-rows: 1
    :widths: 25 75

    * - Option
      - Description
    * - `width`
      - Exact required image width in pixels. Unset by default.
    * - `height`
      - Exact required image height in pixels. Unset by default.
    * - `minWidth`
      - Minimum image width in pixels.
    * - `maxWidth`
      - Maximum image width in pixels.
    * - `minHeight`
      - Minimum image height in pixels.
    * - `maxHeight`
      - Maximum image height in pixels.


..  _extbase-validation-builtin-fileextensionmimetypeconsistency:

`FileExtensionMimeTypeConsistency`
----------------------------------

Cross-checks that the file's extension and its detected MIME type are
consistent with each other, guarding against disguised file uploads (for
example, a PHP file renamed to `image.jpg`).

Class: :php:`\TYPO3\CMS\Extbase\Validation\Validator\FileExtensionMimeTypeConsistencyValidator`

No configurable options.

..  important::

    This validator is enforced automatically for every `#[FileUpload]`
    parameter. You do not need to declare it — and declaring it manually has
    no effect since Extbase only adds it once.


..  _extbase-validation-builtin-filename:
..  _extbase-validator-file-name:

`FileName`
----------

Rejects uploaded files whose name matches dangerous executable extensions
(such as `.php` and `.phar`). It delegates to Core's
:php:`\TYPO3\CMS\Core\Resource\Security\FileNameValidator`, which is
driven by the global `fileDenyPattern` configuration and is not
configurable per validator instance.

Class: :php:`\TYPO3\CMS\Extbase\Validation\Validator\FileNameValidator`

..  list-table::
    :header-rows: 1
    :widths: 25 75

    * - Option
      - Description
    * - `regularExpression`
      - A PCRE pattern the file name must match.
    * - `message`
      - Error message to be shown if the validation fails.

..  important::

    `FileName` is enforced automatically for every `#[FileUpload]` parameter —
    you do not need to declare it manually. If you want to restrict uploads to
    specific extensions, use
    :ref:`FileExtension validator <extbase-validation-builtin-fileextension>`
    (`FileExtension`) instead, which is designed for that purpose.

..  seealso::

    :ref:`File uploads in Extbase domain models <extbase-domain-fileupload>` —
    how to wire up upload handling with :php:`#[FileUpload]`, configure
    validators, and handle deletion.


..  _extbase-validation-builtin-custom-messages:

Customizing error messages
==========================

Every built-in validator accepts one or more message options that replace the
default error text. Pass a plain string or a translation key. A translation key
needs the `LLL:` prefix, also in the translation domain syntax:
`LLL:my_extension.messages:key`. Without the prefix, the key is not translated:
the visitor sees the key.

The option key for each message is the name of the corresponding
:php:`protected string $…Message` property in the validator class — for
example :php:`$exceedMessage` becomes the `exceedMessage` option,
:php:`$nullMessage` becomes `nullMessage`. Validators with only one error
condition use the generic `message` key. To find all available keys for a
given validator, check its :php:`$supportedOptions` array in the source at
:file:`EXT:extbase/Classes/Validation/Validator/`.

..  code-block:: php
    :caption: Custom message via translation key

    #[Validate('NotEmpty', options: [
        'emptyMessage' => 'LLL:my_extension.messages:error.title.required',
    ])]
    protected string $title = '';

An empty string triggers `emptyMessage`. `nullMessage` is used only when the
value is :php:`null`.

..  code-block:: php
    :caption: Custom inline message (useful during development)

    #[Validate('StringLength', options: [
        'maximum' => 255,
        'exceedMessage' => 'The title must not exceed 255 characters.',
    ])]
    protected string $title = '';

Using translation keys is strongly recommended for anything visible to site
visitors.


..  _extbase-validation-builtin-next:

What to read next
=================

*   :ref:`Writing a custom Extbase validator <extbase-validation-custom>` —
    write a validator for domain rules that
    the built-in validators cannot express.
*   :ref:`Validation in Extbase <extbase-validation-overview>` — how validation
    fits into the request
    lifecycle and how :php:`errorAction()` is triggered.
