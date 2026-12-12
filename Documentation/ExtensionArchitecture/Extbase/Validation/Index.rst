:navigation-title: Validation

..  include:: /Includes.rst.txt
..  index:: pair: Extbase; Validation
..  _extbase-validation-overview:
..  _extbase-validation:
..  _extbase-validation-why:

=====================
Validation in Extbase
=====================

Extbase validates incoming request arguments automatically before your action
method is called. If validation fails, the framework calls
:php:`errorAction()` instead of the intended action. Use
:php:`#[IgnoreValidation]` on a parameter to let an action receive an object
even if it is invalid — for example to redisplay a form with its errors.

Validators can be Extbase built-ins, custom classes, or — since TYPO3 v14 —
:ref:`Symfony constraints <extbase-validation-symfony-constraints>`.

..  contents:: On this page
    :local:
    :depth: 1


..  _extbase-validation-lifecycle:
..  _extbase-validation-when:

Where validation fits into the Extbase request lifecycle
========================================================

The sequence for every request that carries arguments is:

1.  **Property mapping** — everything arriving from the request is a string or
    an array of strings. Property mapping converts these into typed PHP values
    and objects (see
    :ref:`Property mapping <extbase-controller-propertymapping>`).
2.  **Validation** — the mapped values are checked against any
    :php:`#[Validate]` attributes declared on the action parameter, on the
    domain model property, or both. Property validators run first; action
    parameter validators run afterwards. Either alone is sufficient — both
    can be combined on the same type.
3.  **Action dispatch** — if validation passes, the action method is called
    with the resolved arguments.
4.  **Error handling** — if validation fails, :php:`errorAction()` is called
    instead. The default implementation forwards the request internally to
    the referring action (typically the action that rendered the form). There
    is no browser redirect. The validation errors are passed on, so they can
    be displayed.

This means you declare *what* valid data looks like; Extbase decides *when*
to run the checks and *where* to route the request on failure.

..  note::

    Validation is not limited to form submissions. It runs on *every* action
    that receives typed arguments including detail, filter, and search actions
    that read their input from URL parameters. A record created in the TYPO3
    backend may satisfy TCA validation but still fail Extbase model validation
    when the same record is loaded as an action argument in the frontend. See
    :ref:`Extbase model validation and TCA validation are independent
    <extbase-appendix-pitfalls-validation-tca-gap>`
    for a full explanation.


..  _extbase-validation-where-to-declare:
..  _extbase-validation-controller:
..  _extbase-validation-model:

Where to declare validators
===========================

Validators can be declared on action parameters, on domain model properties,
or both.

**On an action parameter** — validates the value passed to an
action before the action runs:

..  literalinclude:: _snippets/_ConferenceControllerValidatedArgument.php
    :caption: EXT:my_extension/Classes/Controller/ConferenceController.php

**On a domain model property** — validates the property every time the model
is used as an action argument:

..  literalinclude:: _snippets/_ConferenceWithTitleValidation.php
    :caption: EXT:my_extension/Classes/Domain/Model/Conference.php

Placing validators on the model above means that every action that receives a
:php:`Conference` argument benefits from the same rules,
without having to repeat the attribute on every parameter.

..  tip::

    Validators do not have to live on the persisted domain model. A base model
    can carry no validators at all, while separate
    :abbr:`DTO (Data Transfer Object)` classes carry different validator sets
    for different use cases — for example a `ConferenceRegistrationForm` DTO
    with strict seat-count validation and a `ConferenceDraftForm` DTO with
    only a title requirement. Each DTO is mapped by property mapping just like
    a domain model and can have its own independent validation rules.

When a form submission fails validation, Extbase re-calls the originating action
(typically `newAction()` or `editAction()`). If that action has the model as a
typed parameter and declares :php:`#[IgnoreValidation]` on it, the
:ref:`f:form <t3viewhelper:typo3-fluid-form>` view helper can read the
submitted values from the object and
:ref:`f:form.validationResults
<t3viewhelper:typo3-fluid-form-validationresults>`
can display the errors inline — the object does not need to be valid for this to
work.


..  _extbase-validation-symfony-constraints:

Validating Extbase model properties with Symfony constraints
============================================================

..  versionadded:: 14.0
    :changelog: feature-106945-1750757664

Domain model properties also accept the constraint attributes of the
Symfony Validator component, for example `#[Assert\\NotBlank]` or
`#[Assert\\Iban]`. Extbase runs them like its own validators, so their errors
reach :php:`errorAction()` and the Fluid template in the same way. The package
:composer:`symfony/validator` is a dependency of Extbase, so there is nothing
to install:

..  literalinclude:: _snippets/_ConferenceWithSymfonyConstraints.php
    :caption: EXT:my_extension/Classes/Domain/Model/Conference.php

A message that starts with `LLL:` is translated. Placeholders of the Symfony
messages, such as `{{ value }}`, are passed to the translation as `%1$s`,
`%2$s` and so on.

Symfony constraints only work on model properties, not on action parameters.
Constraints that depend on the Symfony framework, such as `#[Assert\\File]`
and `#[Assert\\Image]`, are not supported yet.

..  _extbase-validation-ignore:

Ignoring the validation result with `#[IgnoreValidation]`
=========================================================

Sometimes you need to receive an object without running its validators, for
example when an action intentionally accepts a partially filled model.

Place :php:`#[IgnoreValidation]` on the parameter to tell Extbase to ignore
the validation result for that argument and dispatch the action regardless:

..  literalinclude:: _snippets/_ConferenceControllerIgnoreValidation.php
    :caption: EXT:my_extension/Classes/Controller/ConferenceController.php

Extbase does not validate this argument, so the action is called even
when the object is invalid.

When the validation of :php:`createAction()` fails, :php:`errorAction()`
forwards the request to :php:`newAction()`. The forward does not carry the
invalid :php:`Conference`. :php:`newAction()` receives the arguments of the
request that rendered the form. For a "new" form, these are usually no
arguments, so :php:`$conference` is :php:`null`. The form still shows the
submitted values and the validation errors: `f:form` and its fields read
them from the failed request, which Extbase passes on with the forward.


..  _extbase-validation-error-action:
..  _extbase-error-action-howto:

Customizing `errorAction()`
===========================

The built-in :php:`errorAction()` adds a generic :ref:`flash message
<flash-messages>` and forwards the request internally to the referring
action. There is no browser redirect. Without a referring request, it returns
a message with the validation errors and the HTTP status 400. For most contact
or registration forms this is sufficient.

To show a custom error flash message, override :php:`getErrorFlashMessage()`:

..  code-block:: php
    :caption: EXT:my_extension/Classes/Controller/ConferenceController.php

    protected function getErrorFlashMessage(): bool|string
    {
        return 'Please correct the errors in the form before saving.';
    }

Return :php:`false` to suppress the flash message.

To completely change how validation errors are handled — for example to return
a :abbr:`JSON (JavaScript Object Notation)` response — override
:php:`errorAction()` itself:

..  literalinclude:: _snippets/_ConferenceControllerErrorAction.php
    :caption: EXT:my_extension/Classes/Controller/ConferenceController.php


..  _extbase-validation-fluid:

Displaying validation errors in Fluid templates
===============================================

Extbase makes validation errors available in Fluid via the
`f:form.validationResults` view helper. Wrap form fields with it to show
per-field error messages:

..  code-block:: html
    :caption: EXT:my_extension/Resources/Private/Templates/Conference/New.fluid.html

    <f:form action="create" name="conference" object="{conference}">
        <f:form.validationResults for="conference.title">
            <f:for each="{validationResults.errors}" as="error">
                <p class="error">{error.message}</p>
            </f:for>
        </f:form.validationResults>
        <f:form.textfield property="title" />
        <f:form.submit value="Save" />
    </f:form>

The `for` attribute is the dot-notation path to the validated object or
property. Leave it empty to access all errors in the current request.
For the errors of the elements of a collection, see
`Validation errors of the elements of a collection <https://docs.typo3.org/permalink/t3coreapi:extbase-validation-builtin-collection-errors>`_.

..  _extbase-validation-fluid-has-errors:

Mark a form field with errors using `f:form.hasErrors`
------------------------------------------------------

..  versionadded:: 15.0
    :changelog: feature-85070-1789587437

The condition ViewHelper
`f:form.hasErrors <https://docs.typo3.org/permalink/t3viewhelper:typo3-fluid-form-haserrors>`_
tells whether a property has validation errors. Use it inline to set a CSS
class on the element that wraps a form field:

..  code-block:: html
    :caption: EXT:my_extension/Resources/Private/Templates/Conference/New.fluid.html

    <div class="{f:form.hasErrors(for: 'conference.title', then: 'error')}">
        <f:form.textfield property="title" />
    </div>

The ViewHelper also reports the errors of sub-properties. For example,
`for: 'conference.organizer'` is true when only
`conference.organizer.email` has an error. The `for` argument needs a
property path. An empty value throws an exception.


..  _extbase-validation-next:

What to read next
=================

*   :ref:`Built-in validators and the #[Validate] attribute
    <extbase-validation-builtin>`
    — the full list of validators that ship
    with Extbase and their configuration options.
*   :ref:`Writing a custom Extbase validator <extbase-validation-custom>` — how
    to write a validator for domain
    rules that the built-in validators cannot express.
*   :ref:`Property mapping <extbase-controller-propertymapping>` — how request
    data is mapped to objects
    before validation runs.

..  toctree::
    :titlesonly:
    :hidden:

    BuiltIn
    Custom
