:navigation-title: File upload

..  include:: /Includes.rst.txt
..  index:: pair: Extbase; File upload
..  _extbase-domain-fileupload:
..  _extbase-fileupload:

=====================================
File uploads in Extbase domain models
=====================================

Extbase can handle file uploads as part of its normal property
mapping and persistence flow by using the
:ref:`FAL (File Abstraction Layer) <t3coreapi:using-fal>` for storage.
Two distinct topics are covered here: reading existing
:php-short:`\TYPO3\CMS\Core\Resource\FileReference` properties from a domain
model, and writing newly uploaded files using the :php:`#[FileUpload]`
attribute.

..  contents:: On this page
    :local:
    :depth: 1


..  _extbase-domain-fileupload-reading:
..  _extbase-fileupload-accessing:

Reading a file reference from a domain model
============================================

Reading an existing file reference requires two components: the model property
and the corresponding TCA column definition.

The domain model:

..  literalinclude:: _FileUpload/_Conference.php
    :caption: EXT:my_extension_upload/Classes/Domain/Model/Conference.php

The TCA definition:

..  literalinclude:: /_Examples/my_extension_upload/Configuration/TCA/tx_myextensionupload_domain_model_conference.php
    :caption: EXT:my_extension_upload/Configuration/TCA/tx_myextensionupload_domain_model_conference.php

Once a record has files attached via the TYPO3 backend, the controller
retrieves them through the standard Extbase getters and the Fluid template
renders them:

..  literalinclude:: /_Examples/my_extension_upload/Resources/Private/Templates/Conference/Show.fluid.html
    :caption: EXT:my_extension_upload/Resources/Private/Templates/Conference/Show.fluid.html


..  _extbase-domain-fileupload-writing:
..  _extbase-fileupload-writing:

Writing uploaded files with `#[FileUpload]`
===========================================

The :php:`\TYPO3\CMS\Extbase\Attribute\FileUpload` attribute on a model
property is all that is needed for upload processing. Extbase validates
the upload, moves the file into the configured
:abbr:`FAL (File Abstraction Layer)` storage folder, and creates a
:php-short:`\TYPO3\CMS\Core\Resource\FileReference` record. This is all
carried out automatically after property mapping succeeds.

Here is a domain model with :php:`#[FileUpload]` on both properties:

..  literalinclude:: /_Examples/my_extension_upload/Classes/Domain/Model/Conference.php
    :caption: EXT:my_extension_upload/Classes/Domain/Model/Conference.php

Use the same TCA definition as in
`Reading a file reference from a domain model <https://docs.typo3.org/permalink/t3coreapi:extbase-domain-fileupload-reading>`_.
Uploads do not need any special TCA configuration.

The upload form must declare :html:`enctype="multipart/form-data"` and use
:ref:`f:form.upload <t3viewhelper:typo3-fluid-form-upload>` for each file
property:

..  literalinclude:: /_Examples/my_extension_upload/Resources/Private/Templates/Conference/New.fluid.html
    :caption: EXT:my_extension_upload/Resources/Private/Templates/Conference/New.fluid.html

The controller actions do not require any special upload code. Extbase handles
everything that happens between property mapping and persistence. The only requirement is
that the model is persisted within the same request:

..  literalinclude:: /_Examples/my_extension_upload/Classes/Controller/ConferenceController.php
    :caption: EXT:my_extension_upload/Classes/Controller/ConferenceController.php

..  warning::
    In this example, every visitor can create and edit every conference. In
    your own extension, restrict these actions, for example by using
    `the #[Authorize] attribute <https://docs.typo3.org/permalink/t3coreapi:extbase-controller-action-authorize>`_.

The actions that show and process the forms are
:ref:`non-cacheable <extbase-caching-noncacheable>`. Otherwise TYPO3 could answer
a request from the page cache without calling the action:

..  literalinclude:: /_Examples/my_extension_upload/ext_localconf.php
    :caption: EXT:my_extension_upload/ext_localconf.php

..  important::

    The model must be persisted in the same request that processes
    the upload (via :php:`$conferenceRepository->add()` or
    :php:`$conferenceRepository->update()`). Without persistence, dangling :sql:`sys_file` records are
    created without a corresponding :php:`FileReference`, leaving stale
    temporary files that require manual cleanup.

Upload processing runs after property mapping completes. If a model property
fails validation, the file is not uploaded and the user must re-upload on the
next attempt. This avoids stale temporary files.

..  note::

    File upload handling for nested domain models — for example
    :php:`conference.speaker.photo` — is not supported. The
    :php:`#[FileUpload]` attribute must be placed on model properties
    of the direct argument of the action.


..  _extbase-domain-fileupload-attribute:
..  _extbase-fileupload-attribute:
..  _extbase-fileupload-attribute-configuration-change:
..  _extbase-fileupload-attribute-duplication-behavior:
..  _extbase-fileupload-attribute-options:
..  _extbase-fileupload-attribute-property-name:
..  _extbase-fileupload-attribute-random-suffix:
..  _extbase-fileupload-attribute-typoscript:
..  _extbase-fileupload-attribute-upload-folder:
..  _extbase-fileupload-attribute-upload-folder-creation:
..  _extbase-fileupload-attribute-configuration:
..  _extbase-fileupload-writing-attributes:

Configuring the `#[FileUpload]` attribute
=========================================

The :php:`#[FileUpload]` attribute accepts named arguments as follows:

:php:`validation`
    Array configuring built-in file upload validators. See
    :ref:`File upload validation <extbase-domain-fileupload-validation>` below.

:php:`uploadFolder`
    Destination as a FAL storage path, for example
    `'1:/user_upload/conference_logos/'`. The folder is created
    automatically unless :php:`createUploadFolderIfNotExist` is set to
    :php:`false`.

:php:`createUploadFolderIfNotExist`
    :php:`bool`, default :php:`true`.

:php:`addRandomSuffix`
    :php:`bool`, default :php:`true`. Appends a random 16-character hash to
    the persisted filename to prevent enumeration. Recommended to keep enabled.

:php:`duplicationBehavior`
    FAL behavior when a file with the same name already exists in the target
    folder:
    :php-short:`\TYPO3\CMS\Core\Resource\Enum\DuplicationBehavior::REPLACE`
    (default),
    :php-short:`\TYPO3\CMS\Core\Resource\Enum\DuplicationBehavior::RENAME`,
    or
    :php-short:`\TYPO3\CMS\Core\Resource\Enum\DuplicationBehavior::CANCEL`.
    Set `RENAME` or `CANCEL` if you disable `addRandomSuffix`.
    Otherwise an upload replaces an existing file with the same name.


..  _extbase-domain-fileupload-validation:
..  _extbase-fileupload-attribute-maximum-files:
..  _extbase-fileupload-attribute-minimum-files:
..  _extbase-fileupload-attribute-required:
..  _extbase-fileupload-attribute-validation:
..  _extbase-fileupload-attribute-validationkeys:
..  _extbase-fileupload-attribute-validationkeys-shorthand-allowedmimetypes:

File upload validation
======================

Two validators are enforced automatically for every :php:`#[FileUpload]`
property and cannot be removed:

*   :ref:`FileName validator <extbase-validation-builtin-filename>` — rejects
    files with names
    matching dangerous executable extensions such as :file:`.php` or
    :file:`.phar`. This is a hard security boundary. There is no legitimate
    reason to bypass it.
*   :ref:`FileExtensionMimeTypeConsistency validator
    <extbase-validation-builtin-fileextensionmimetypeconsistency>`
    —
    cross-checks that the file extension and the detected MIME type are
    consistent, guarding against disguised uploads such as a PHP script renamed
    to :file:`image.jpg`.

Beyond these two validators, the :php:`validation` array configures additional validators
via shorthand keys. The most important ones for a public upload
form are:

**fileSize** — always set a meaningful lower and upper bound. A minimum of
:php:`10K` rejects empty or near-empty files that would otherwise pass
silently. An upper bound prevents storage exhaustion:

..  code-block:: php
    :caption: fileSize example

    'fileSize' => ['minimum' => '10K', 'maximum' => '2M'],

**mimeType** — restricts accepted content types by inspecting the file
content as well as the file name. Always combine with :php:`fileExtension` to cover
both the client-supplied extension and the server-detected type:

..  code-block:: php
    :caption: mimeType example

    'mimeType' => ['allowedMimeTypes' => ['image/jpeg', 'image/png']],

**fileExtension** — validates the file extension as supplied by the client.
The `allowedFileExtensions` list should match `allowedMimeTypes` exactly:

..  code-block:: php
    :caption: fileExtension example

    'fileExtension' => ['allowedFileExtensions' => ['jpg', 'jpeg', 'png']],

**imageDimensions** — for image uploads, caps width and height to prevent
oversized images from reaching the server's image processing pipeline:

..  code-block:: php
    :caption: imageDimensions example

    'imageDimensions' => ['maxWidth' => 4096, 'maxHeight' => 4096],

The remaining keys — `required`, `minFiles`, `maxFiles` — control
upload count. For the full option reference see
:ref:`File upload validators <extbase-validation-builtin-file>`.

..  warning::

    Keep the allowed MIME types and file extensions configured in
    :php:`#[FileUpload]` in sync with the :ref:`TCA type=file 'allowed' key
    <t3tca:columns-file>` on the same column. If they diverge, a file accepted
    by the frontend form may be rejected by the TYPO3 backend, or a file
    uploaded through the backend may not match the frontend validation rules.
    Either mismatch leads to confusing behavior that is hard to debug. Define
    the allowed types once, in both places.

    Also set the same list on :html:`<f:form.upload accept="...">` so the
    browser's file picker pre-filters the selectable types for a better user
    experience — though this is a client-side hint only and not a security
    control.


..  _extbase-domain-fileupload-manual:
..  _extbase-fileupload-attribute-manual-configuration:
..  _extbase-fileupload-writing-manual:

Manual file upload configuration
================================

When :php:`#[FileUpload]` is not flexible enough — for example if you want to add a custom
validator class — create a
:php:`\TYPO3\CMS\Extbase\Mvc\Controller\FileUploadConfiguration` object
manually in an :php:`initialize*Action()`:

..  literalinclude:: _FileUpload/_ConferenceControllerManual.php
    :caption: EXT:my_extension_upload/Classes/Controller/ConferenceController.php (excerpt)

Note the :php:`skipProperties()` call: Extbase's property mapping must not
operate on the file property when manual upload configuration is used.
The :php:`#[FileUpload]` attribute handles this internally; with manual
configuration it must be done explicitly.

To modify configuration that is already defined by :php:`#[FileUpload]` — for example
to read the upload folder out of the TypoScript settings — retrieve the existing
configuration object instead of creating a new one:

..  code-block:: php
    :caption: EXT:my_extension_upload/Classes/Controller/ConferenceController.php

    public function initializeCreateAction(): void
    {
        $argument = $this->arguments->getArgument('conference');
        $configuration = $argument
            ->getFileHandlingServiceConfiguration()
            ->getFileUploadConfigurationForProperty('logo');
        $configuration?->setUploadFolder(
            $this->settings['logoUploadFolder'] ?? '1:/user_upload/conference_logos/',
        );
    }

To strip all application-level validators and start from a clean slate, call
:php:`$configuration->resetValidators()`. The two mandatory validators
(:ref:`FileName validator <extbase-validation-builtin-filename>` and
:ref:`FileExtensionMimeTypeConsistency validator
<extbase-validation-builtin-fileextensionmimetypeconsistency>`)
are always re-added and cannot be removed. Calling :php:`resetValidators()` on a
public-facing upload form without immediately adding back type and size
restrictions will leave the upload open to any file content. Do this only when
you have a deliberate, application-specific reason and compensate with other
controls.


..  _extbase-domain-fileupload-deletion:
..  _extbase-fileupload-attribute-deletion:

Deleting uploaded files
=======================

The
:ref:`f:form.uploadDeleteCheckbox
<t3viewhelper:typo3-fluid-form-uploaddeletecheckbox>`
ViewHelper renders a :guilabel:`Delete file` checkbox. When submitted, Extbase
deletes the :sql:`sys_file_reference` record and the underlying file before
persisting the updated model:

..  literalinclude:: /_Examples/my_extension_upload/Resources/Private/Templates/Conference/Edit.fluid.html
    :caption: EXT:my_extension_upload/Resources/Private/Templates/Conference/Edit.fluid.html

..  warning::

    Extbase deletes the file from
    :abbr:`FAL (File Abstraction Layer)` **without checking whether any other
    record references the same file**. This is different from the TYPO3 backend
    which prevents the deletion of files that still have consumers. If the same
    :php-short:`\TYPO3\CMS\Core\Resource\FileReference` is referenced by
    multiple domain objects, deleting it via this mechanism will break the
    other references silently. Ensure files are not shared before enabling
    deletion.


..  _extbase-domain-fileupload-event:
..  _extbase-fileupload-attribute-psr-event:

Modifying the target filename before persistence
================================================

:php-short:`\TYPO3\CMS\Extbase\Event\Service\ModifyUploadedFileTargetFilenameEvent`
allows event listeners to change the filename of an uploaded file before it is
written to :abbr:`FAL (File Abstraction Layer)`. Use :php:`getTargetFilename()`
to read the current name and :php:`setTargetFilename()` to rename it. The
active :php:`FileUploadConfiguration` is available via
:php:`getConfiguration()`.


..  _extbase-domain-fileupload-multistep:
..  _extbase-fileupload-multistep:

File uploads in multi-step forms
================================

Extbase file upload handling is coupled to the persistence step of a single
action. If a multi-step form must carry file state across requests before final
persistence, two patterns will work:

*   **DTO approach** — persist the uploaded file as a standalone domain object
    (or a dedicated DTO with its own :php:`FileReference`) in the first step.
    Pass its :php:`uid` as a hidden field through subsequent steps. In the
    final step, attach the :php:`FileReference` to the domain model.

*   **Client-side preview** — use the JavaScript :js:`FileReader()` API to
    render a preview of the selected file in the browser before the form is
    submitted, without a server round-trip.


..  seealso::

    *   :ref:`File upload validators <extbase-validation-builtin-file>` — full
        reference for all
        file upload validators and their options.
    *   :ref:`Using FAL <t3coreapi:using-fal>` — the File Abstraction Layer in
        TYPO3.
