..  include:: /Includes.rst.txt
..  index:: Mail
..  _mail:

========
Mail API
========

TYPO3 provides an RFC-compliant mailing solution based on
`symfony/mailer <https://symfony.com/doc/current/components/mailer.html>`__
for sending emails and
`symfony/mime <https://symfony.com/doc/current/components/mime.html>`__
for creating email messages.

TYPO3’s backend functionality already ships with a default layout for templated emails,
which can be tested out in TYPO3’s install tool test email functionality.

..  contents:: Table of Contents
    :depth: 1
    :local:


..  index::
    pair: Mail; Configuration
    TYPO3_CONF_VARS; MAIL
..  _mail-configuration:

Configuration
=============

Several settings are available via :guilabel:`System > Settings > Configure
Installation-Wide Options > Mail` which are stored into
:php:`$GLOBALS['TYPO3_CONF_VARS']['MAIL']`. See
:ref:`MAIL settings <typo3confvars-mail>` for an overview of all settings.

..  note::
    If you want to send emails using Microsoft 365 or Office 365, you have to
    configure a connector first, as described in the article
    `Configure a connector to send mail using Microsoft 365 or Office 365 SMTP relay`_.

..  _Configure a connector to send mail using Microsoft 365 or Office 365 SMTP relay: https://learn.microsoft.com/en-us/exchange/mail-flow-best-practices/how-to-set-up-a-multifunction-device-or-application-to-send-email-using-microsoft-365-or-office-365#option-3-configure-a-connector-to-send-mail-using-microsoft-365-or-office-365-smtp-relay


..  _mail-configuration-format:

Format
------

:php:`$GLOBALS['TYPO3_CONF_VARS']['MAIL']['format']` can be `both`, `plain` or
`html`. This option can be overridden in the project's
:file:`config/system/settings.php` or :file:`config/system/additional.php` files.

..  _mail-configuration-fluid:

Fluid paths
-----------

All Fluid-based template paths can be configured via

*   :php:`$GLOBALS['TYPO3_CONF_VARS']['MAIL']['layoutRootPaths']`
*   :php:`$GLOBALS['TYPO3_CONF_VARS']['MAIL']['partialRootPaths']`
*   :php:`$GLOBALS['TYPO3_CONF_VARS']['MAIL']['templateRootPaths']`

where TYPO3 reserves all array keys below `100` for internal purposes.

If you want to provide custom templates or layouts, set this in your
:file:`config/system/settings.php` / :file:`config/system/additional.php` file:

..  literalinclude:: _codesnippets/_MailTemplatePaths.php
    :caption: config/system/additional.php | typo3conf/system/additional.php

..  _mail-configuration-fluid-example:

Minimal example for a Fluid-based email template
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

**Directory Structure:**

..  directory-tree::
    :show-file-icons: true

    *   EXT:my_sitepackage/

        *   Resources

            *   Private

                *   Templates

                    *   Email

                        *   MyCustomEmail.fluid.html

:file:`MyCustomEmail.fluid.html`:

..  code-block:: html
    :caption: EXT:my_sitepackage/Resources/Private/Templates/Email/MyCustomEmail.fluid.html

    <f:layout name="SystemEmail" />

    <f:section name="Subject">
        My Custom Subject
    </f:section>

    <f:section name="Main">
        Hello, this is a custom email template!
    </f:section>

..  _mail-configuration-transport:

transport
---------

The most important configuration option for sending emails is
:php:`$GLOBALS['TYPO3_CONF_VARS']['MAIL']['transport']`, which can take the
following values:

..  _mail-configuration-smtp:

smtp
~~~~

:php:`$GLOBALS['TYPO3_CONF_VARS']['MAIL']['transport'] = 'smtp';`
    Sends messages over SMTP. It can deal with encryption and authentication.
    Works exactly the same on Windows, Unix and MacOS. Requires a mail server
    and the following additional settings:

:php:`$GLOBALS['TYPO3_CONF_VARS']['MAIL']['transport_smtp_server'] = '<server:port>';`
    Mail server name and port to connect to. Port defaults to `25`.

:php:`$GLOBALS['TYPO3_CONF_VARS']['MAIL']['transport_smtp_encrypt'] = <bool>;`
    Determines whether the transport protocol should be encrypted. Requires
    OpenSSL library. Defaults to :php:`false`.
    If :php:`false`, symfony/mailer will use STARTTLS.

:php:`$GLOBALS['TYPO3_CONF_VARS']['MAIL']['transport_smtp_username] = '<username>';`
    The username, if your SMTP server requires authentication.

:php:`$GLOBALS['TYPO3_CONF_VARS']['MAIL']['transport_smtp_password] = '<password>';`
    The password, if your SMTP server requires authentication.

Example:

..  literalinclude:: _codesnippets/_MailSmtpTransport.php
    :caption: config/system/additional.php | typo3conf/system/additional.php



..  _mail-configuration-sendmail:

sendmail
~~~~~~~~

:php:`$GLOBALS['TYPO3_CONF_VARS']['MAIL']['transport'] = 'sendmail';`
    Sends messages by communicating with a locally installed MTA - such as sendmail.
    This may require setting the additional option:

:php:`$GLOBALS['TYPO3_CONF_VARS']['MAIL']['transport_sendmail_command'] = '<command>';`
    The command to call to send an email locally. The default works on most
    modern Unix-based mail servers (sendmail, postfix, exim).

    Example:

    ..  code-block:: php
        :caption: config/system/additional.php | typo3conf/system/additional.php

        $GLOBALS['TYPO3_CONF_VARS']['MAIL']['transport'] = 'sendmail';
        $GLOBALS['TYPO3_CONF_VARS']['MAIL']['transport_sendmail_command'] = '/usr/sbin/sendmail -bs';


    ..  attention::

        Depending on the configuration of the server and the TYPO3 instance, it
        may not be possible to send emails to BCC recipients. The configuration
        of the :php:`$GLOBALS['TYPO3_CONF_VARS']['MAIL']['transport_sendmail_command']`
        value is crucial.

        TYPO3 recommends the parameter :php:`-bs` (instead of :php:`-t -i`). The
        parameter :php:`-bs` tells TYPO3 to use the SMTP standard and that way
        the BCC recipients are properly set.
        `Symfony <https://symfony.com/doc/current/mailer.html#using-built-in-transports>`__
        refers to the problem of using the :php:`-t` parameter as well. Since
        :issue:`65791` the :php:`transport_sendmail_command` is automatically
        set from the PHP runtime configuration and saved. Thus, if you have
        problems with sending emails to BCC recipients, check the above
        mentioned configuration.


..  _mail-configuration-mbox:

mbox
~~~~

:php:`$GLOBALS['TYPO3_CONF_VARS']['MAIL']['transport'] = 'mbox';`
    This doesn't send any email out, but instead will write every outgoing email
    to a file adhering to the `RFC 4155 mbox format
    <https://www.rfc-editor.org/rfc/rfc4155.html>`__, which is a simple text
    file where the emails are concatenated. Useful for debugging the email
    sending process and on development machines which cannot send emails to the
    outside. The file to write to is defined by:

:php:`$GLOBALS['TYPO3_CONF_VARS']['MAIL']['transport_mbox_file'] = '</abs/path/to/mbox/file>';`
    The file where to write the emails into. The path must be absolute.

..  _mail-configuration-classname:

<classname>
~~~~~~~~~~~

:php:`$GLOBALS['TYPO3_CONF_VARS']['MAIL']['transport'] = '<classname>';`
    Custom class which implements
    :php:`\Symfony\Component\Mailer\Transport\TransportInterface`.
    The constructor receives all settings from the `MAIL` section to make it
    possible to add custom settings.


..  _mail-validators:

Validators
----------

Using additional validators can help to identify if a provided email address
is valid or not. By default, the validator
:php:`\Egulias\EmailValidator\Validation\RFCValidation` is used. The following
validators are available:

- :php:`\Egulias\EmailValidator\Validation\DNSCheckValidation`
- :php:`\Egulias\EmailValidator\Validation\SpoofCheckValidation`
- :php:`\Egulias\EmailValidator\Validation\NoRFCWarningsValidation`

Additionally, it is possible to provide an own implementation by implementing
the interface :php:`\Egulias\EmailValidator\Validation\EmailValidation`.

If multiple validators are provided, each validator must return :php:`true`.

Example:

..  literalinclude:: _codesnippets/_MailValidators.php
    :caption: config/system/additional.php | typo3conf/system/additional.php


..  index:: Mail; Profiles
..  _mail-profiles:

Mail profiles: send emails through different servers
====================================================

..  versionadded:: 15.0
    :changelog: feature-110337-1785920446

With mail profiles, TYPO3 can send emails through different mail servers. For
example, use one server for newsletters and another server for all other
emails.

Configure the profiles in
:php:`$GLOBALS['TYPO3_CONF_VARS']['MAIL']['profiles']`. Each profile has a
name. It has the same options as the global mail settings:

..  literalinclude:: _codesnippets/_MailProfiles.php
    :caption: config/system/additional.php
    :emphasize-lines: 12-17

A profile inherits the global mail settings. Only set the options that differ.
In this example, the profile `newsletter` inherits the transport `smtp` and the
sender name "Example".

A profile never inherits the
`spool options <https://docs.typo3.org/permalink/t3coreapi:mail-spooling-profiles>`_.

A profile with its own mail server does not inherit the credentials. TYPO3
therefore never sends them to the wrong server. This applies if the profile
sets one of these options:

*   `transport`
*   `transport_smtp_server`
*   `dsn`

..  _mail-profiles-send:

Send an email through a mail profile
------------------------------------

Inject the :php:`\TYPO3\CMS\Core\Mail\MailerFactory`. Call :php:`getMailer()`
with the name of the profile:

..  literalinclude:: /_Examples/my_extension/Classes/Mail/NewsletterSender.php
    :caption: EXT:my_extension/Classes/Mail/NewsletterSender.php
    :emphasize-lines: 24

If the profile does not exist, the method throws an
:php:`\InvalidArgumentException`.

..  _mail-profiles-site:

Use a mail profile for a site
-----------------------------

..  versionadded:: 15.0
    :changelog: feature-107307-1785920447

Each site can have its own mail profile:

#.  Add the site set `typo3/email` to the site.
#.  Enter the name of the profile in the setting
    `email.mailProfile <https://docs.typo3.org/permalink/t3coreapi:confval-mail-site-set-email-mailprofile>`_:

    ..  literalinclude:: _codesnippets/_mail-profile-settings.yaml
        :caption: config/sites/my-site/settings.yaml

In an extension, call :php:`getMailerForRequest()` to use the profile of the
site:

..  literalinclude:: /_Examples/my_extension/Classes/Mail/OrderNotifier.php
    :caption: EXT:my_extension/Classes/Mail/OrderNotifier.php
    :emphasize-lines: 27

If you have no request, call :php:`getMailerForSite()` with the site object.

In these cases, TYPO3 uses the global mail settings:

*   The request has no site.
*   The site has no mail profile.
*   The mail profile does not exist. TYPO3 also logs a warning.

These emails of the TYPO3 Core use the mail profile of the site:

*   Password recovery emails of :composer:`typo3/cms-felogin`
*   Emails that forms of :composer:`typo3/cms-form` send

All other emails of the TYPO3 Core use the global mail settings.

..  note::
    If your extension injects the :php:`MailerInterface`, its emails always use
    the global mail settings.

..  index::
    Mail; Spooling
    Mail; transport_spool_type
..  _mail-spooling:

Spooling
========

The default behavior of the TYPO3 mailer is to send the email messages
immediately. However, you may want to avoid the performance hit of the
communication to the email server, which could cause the user to wait for the
next page to load while the email is being sent. This can be avoided by choosing
to "spool" the emails instead of sending them directly.


..  _mail-spooling-spooling-memory:

Spooling in memory
------------------

..  code-block:: php

    $GLOBALS['TYPO3_CONF_VARS']['MAIL']['transport_spool_type'] = 'memory';

When you use spooling to store the emails to memory, they will get sent
at the end of the request. This means the email only gets sent if the whole
request got executed without any unhandled exception or any errors.


..  _mail-spooling-spooling-files:

Spooling using files
--------------------

..  code-block:: php

    $GLOBALS['TYPO3_CONF_VARS']['MAIL']['transport_spool_type'] = 'file';
    $GLOBALS['TYPO3_CONF_VARS']['MAIL']['transport_spool_filepath'] = '/folder/of/choice';

When using the filesystem for spooling, you need to define in which folder TYPO3
stores the spooled files. This folder will contain files for each email in the
spool. So make sure this directory is writable by TYPO3 and not accessible to
the world (outside of the webroot).

Additional notes about the mail spool path:

*   If the path is absolute, the path must either start with the root path of
    the TYPO3 project or the public web folder path
*   If the path is relative, the public web path is prepended to the path
*   The path must not contain symlinks (important for environments with auto
    deployment)
*   The path must not contain `//`, `..` or `\\`

..  _mail-spooling-sending-spooled-mails:

Sending spooled mails
---------------------

To send the spooled emails you need to run the following CLI command:

..  tabs::

    ..  group-tab:: Composer-based installation

        ..  code-block:: bash

            vendor/bin/typo3 mailer:spool:send

    ..  group-tab:: Classic mode installation (no Composer)

        ..  code-block:: bash

            typo3/sysext/core/bin/typo3 mailer:spool:send

This command can be set up to be run periodically using the
:doc:`TYPO3 Scheduler <ext_scheduler:Index>`.

..  _mail-spooling-profiles:

Spooling with mail profiles
---------------------------

..  versionadded:: 15.0
    :changelog: feature-110337-1785920446

A `mail profile <https://docs.typo3.org/permalink/t3coreapi:mail-profiles>`_
does not inherit the spool options. If a profile has no spool options, TYPO3
sends its emails immediately.

If a profile spools to files, set a separate folder in
`transport_spool_filepath`. If two profiles use the same folder, TYPO3 throws
an exception. This also applies to the folder in the global mail settings.

Without the option `--profile`, the command only sends the emails of the global
spool. Run the command again for each profile that spools to files:

..  tabs::

    ..  group-tab:: Composer-based installation

        ..  code-block:: bash

            vendor/bin/typo3 mailer:spool:send --profile=newsletter

    ..  group-tab:: Classic mode installation (no Composer)

        ..  code-block:: bash

            typo3/sysext/core/bin/typo3 mailer:spool:send --profile=newsletter

..  index::
    Mail; How to create mails
    Mails; How to send mails
..  _mail-create:

How to create and send emails
=============================

There are two ways to send emails in TYPO3 based on the Symfony API:

1. With :ref:`Fluid <mail-fluid-email>`, using :php:`\TYPO3\CMS\Core\Mail\FluidEmail`
2. :ref:`Without Fluid <mail-mail-message>`, using :php:`\TYPO3\CMS\Core\Mail\MailMessage`

:php:`\TYPO3\CMS\Core\Mail\MailMessage` and :php:`\TYPO3\CMS\Core\Mail\FluidEmail`
inherit from :php:`Symfony\Component\Mime\Email` and have a similar API.
**FluidEmail** is specific for sending emails based on Fluid.

Either method can be used to send emails with HTML content, text content or both
(HTML and text).


..  index:: Mail; FluidEmail
..  _mail-fluid-email:

Send email with `FluidEmail`
----------------------------

This sends an email from a frontend request using the Fluid template
:file:`TipsAndTricks.html`. The file must exist in one of the template paths,
see :ref:`Fluid paths <mail-configuration-fluid>`. For the plain text part,
a file :file:`TipsAndTricks.txt` must exist as well:

..  literalinclude:: _codesnippets/_MyClassWithFluidEmail.php
    :caption: EXT:my_extension/Classes/MyClass.php

It is recommended to use the :php:`\TYPO3\CMS\Core\Mail\MailerInterface`
to be able to use :ref:`custom mailer implementations <register-custom-mailer>`.

Defining a custom email subject in a custom Fluid template (this only works if "format" is set to FluidEmail::FORMAT_HTML):

..  code-block:: html

    <f:section name="Subject">New Login at "{typo3.sitename}"</f:section>

Building templated emails with Fluid also allows to define the language key,
and use this within the Fluid template:

..  code-block:: php
    :caption: EXT:my_extension/Classes/MyClass.php (excerpt)

    $email = $this->templatedEmailFactory->create();
    $email
        ->to('contact@example.org')
        ->assign('language', 'de');

In Fluid, you can now use the defined language key ("language"):

..  code-block:: html

    <f:translate languageKey="{language}" id="my_extension.emails:subject" />

..  index:: Mail; TemplatedEmailFactory
..  _mail-templated-email-factory:

Create a `FluidEmail` with the `TemplatedEmailFactory`
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

..  versionadded:: 14.2
    :changelog: feature-91724-1737200000

    Create a `FluidEmail` with the factory instead of `new FluidEmail()`.

Inject
:php-short:`\TYPO3\CMS\Core\Mail\TemplatedEmailFactory` and let it build the
:php-short:`\TYPO3\CMS\Core\Mail\FluidEmail` instance. The factory resolves
the template paths, and in a frontend context it adds the paths that the site
configures. Constructing :php:`new FluidEmail()` still works, but then only
the global paths apply.

The factory offers three methods:

:php:`create(?ServerRequestInterface $request = null)`
    Uses the paths from
    :php:`$GLOBALS['TYPO3_CONF_VARS']['MAIL']` only. Use it in a backend
    module, a console command, or a scheduler task. A request passed to it
    only goes to the email, for ViewHelpers that need one. The settings of
    the site do not apply.

:php:`createFromRequest(ServerRequestInterface $request)`
    Adds the settings of the site that the request belongs to. Use it in a
    frontend context, so that each site can mail with its own templates. The
    factory also passes the request on to the email, so
    :php:`setRequest()` is not needed.

:php:`createWithOverrides()`
    Merges paths of your own on top. It takes `$templateRootPaths`,
    `$layoutRootPaths`, and `$partialRootPaths`, and a `$request` as the
    fourth argument. Pass the request as well to keep the settings of the
    site in the result.

For a template, :php:`createWithOverrides()` searches the paths in this
order:

#.  The paths passed to :php:`createWithOverrides()`
#.  The :ref:`paths of the site <mail-site-set>`, if the request belongs to a site
#.  The :ref:`global paths <mail-configuration-fluid>`

It merges the paths with :php:`array_replace()`, so the keys of the array
decide the outcome: a path under a key that is already used replaces that
entry, and a path under a higher key is searched first. Number your keys to
place your templates deliberately.

..  index:: Mail; Site set
..  _mail-site-set:

Use different email templates per site with the `typo3/email` set
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

..  versionadded:: 14.2
    :changelog: feature-91724-1737200000

Add the site set `typo3/email` to a site, and the site can carry its own
email templates:

..  literalinclude:: _codesnippets/_email-site-set.yaml
    :caption: config/sites/my-site/config.yaml

:php:`createFromRequest()` and :php:`createWithOverrides()` then read these
settings:

..  confval-menu::
    :display: table
    :name: mail-site-set-settings
    :type:
    :default:

    ..  confval:: email.mailProfile
        :name: mail-site-set-email-mailProfile
        :type: string
        :default: `''`
        :added: 15.0 feature-107307-1785920447

        The name of the
        `mail profile <https://docs.typo3.org/permalink/t3coreapi:mail-profiles-site>`_
        of the site. If the value is empty, TYPO3 uses the global mail
        settings.

    ..  confval:: email.format
        :name: mail-site-set-email-format
        :type: string
        :default: `''`

        The format of the email: `html`, `plain`, or `both`. An empty value
        keeps the global format.

    ..  confval:: email.templateRootPaths
        :name: mail-site-set-email-templateRootPaths
        :type: stringlist
        :default: `['']`

        Paths of the email templates. TYPO3 merges them with the global
        template paths.

    ..  confval:: email.layoutRootPaths
        :name: mail-site-set-email-layoutRootPaths
        :type: stringlist
        :default: `['']`

        Paths of the email layouts. TYPO3 merges them with the global layout
        paths.

    ..  confval:: email.partialRootPaths
        :name: mail-site-set-email-partialRootPaths
        :type: stringlist
        :default: `['']`

        Paths of the email partials. TYPO3 merges them with the global partial
        paths.

The site settings editor writes these paths as a sequential list, so every
path it adds ranks above the global ones. Edit :file:`settings.yaml` by hand
to choose the keys yourself.

..  _mail-fluid-email-set-request:

Set the current request object for `FluidEmail`
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

In order to use ViewHelpers that need a valid current request, such as
:ref:`f:uri.page ViewHelper <t3viewhelper:typo3-fluid-uri-page>`,
the FluidEmail instance needs the current request.
:php:`createFromRequest()` of the
:ref:`TemplatedEmailFactory <mail-templated-email-factory>` sets it:

..  code-block:: php
    :caption: EXT:my_extension/Classes/MyClass.php (excerpt)

    $email = $this->templatedEmailFactory->createFromRequest($this->request);

If you construct the email yourself, set the request yourself:

..  code-block:: php
    :caption: EXT:my_extension/Classes/MyClass.php (excerpt)

    use TYPO3\CMS\Core\Mail\FluidEmail;

    $email = new FluidEmail();
    $email->setRequest($this->request);

Read more aboout :ref:`Getting the PSR-7 request object <getting-typo3-request-object>` in different
contexts.

In a context where no valid request object can be retrieved, such as in a
:ref:`Console command <t3coreapi:symfony-console-commands>` a valid frontend context need to be
simulated (`Simulating a frontend request in TYPO3 Commands <https://docs.typo3.org/permalink/t3coreapi:console-command-tutorial-fe-request-example>`_)
or the affected ViewHelpers cannot be used.

Trying to use these ViewHelpers without a valid request throws an :doc:`error <t3exceptions:Exceptions/1639819269>`
like the following:

..  code-block:: text
    :caption: Example error output

    [ERROR] The rendering context of ViewHelper f:link.page is missing a valid request object.

..  index:: Mail; MailMessage
..  _mail-mail-message:

Send email of type `MailMessage` with an injected `MailerInterface`
-------------------------------------------------------------------

..  versionchanged:: 14.0
    The following methods have been removed:

    *   :php:`TYPO3\CMS\Core\Mail\MailMessage->send()`
    *   :php:`TYPO3\CMS\Core\Mail\MailMessage->isSent()`

:php:`\TYPO3\CMS\Core\Mail\MailMessage` can be used to generate an email
without using Fluid. The email can then be sent via the injected interface
:php:`\TYPO3\CMS\Core\Mail\MailerInterface`.

..  literalinclude:: _codesnippets/_MyMailerController.php
    :caption: EXT:my_extension/Classes/Controller/MyMailerController.php

..  index:: Mail; Attachments
..  _mail-attachments:

How to add attachments
======================

Attach files that exist in your file system:

..  code-block:: php
    :caption: EXT:my_extension/Classes/Utility/MyMailUtility.php

    // Attach file to message
    $email->attachFromPath('/path/to/documents/privacy.pdf');

    // Optionally you can tell email clients to display a custom name for the file
    $email->attachFromPath('/path/to/documents/privacy.pdf', 'Privacy Policy');

    // Alternatively attach contents from a stream
    $email->attach(fopen('/path/to/documents/contract.doc', 'r'));


..  index:: Mail; Inline media
..  _mail-inline:

How to add inline media
=======================

Add some inline media like images in an email:

..  code-block:: php
    :caption: EXT:my_extension/Classes/Utility/MyMailUtility.php

    // Get the image contents from a PHP resource
    $email->embed(fopen('/path/to/images/logo.png', 'r'), 'logo');

    // Get the image contents from an existing file
    $email->embedFromPath('/path/to/images/signature.png', 'footer-signature');

    // reference images using the syntax 'cid:' + "image embed name"
    $email->html('<img src="cid:logo"> ... <img src="cid:footer-signature"> ...');


..  index::
    Mail; Default sender
    TYPO3_CONF_VARS; MAIL defaultMailFromAddress
..  _mail-sender:

How to set and use a default sender
===================================

It is possible to define a default email sender ("From:") in
:guilabel:`System > Settings > Configure Installation-Wide Options`:

..  code-block:: php
    :caption: config/system/additional.php | typo3conf/system/additional.php

    $GLOBALS['TYPO3_CONF_VARS']['MAIL']['defaultMailFromAddress'] = 'john.doe@example.org';
    $GLOBALS['TYPO3_CONF_VARS']['MAIL']['defaultMailFromName'] = 'John Doe';

This is how you can use these defaults:

..  literalinclude:: _codesnippets/_MyMailerControllerDefault.php
    :caption: EXT:my_extension/Classes/Controller/MyMailerController.php

..  versionchanged:: 15.0
    :changelog: feature-110337-1785920446

    TYPO3 now reads the default sender when it creates the mailer. If your code
    changes the default sender, change it before TYPO3 creates the mailer.

A `mail profile <https://docs.typo3.org/permalink/t3coreapi:mail-profiles>`_
can have its own default sender. TYPO3 uses it if you do not set a sender. Do
not call :php:`MailUtility::getSystemFrom()` for these emails. This method
always returns the default sender of the global mail settings.

..  index::
    Mail; Custom mailer
..  _register-custom-mailer:

Register a custom mailer
========================

To be able to use a custom mailer implementation in TYPO3, the interface
:php:`\TYPO3\CMS\Core\Mail\MailerInterface` is available, which extends
:php:`\Symfony\Component\Mailer\MailerInterface`. By default,
:php:`\TYPO3\CMS\Core\Mail\Mailer` is registered as implementation.

After implementing your custom mailer, add the following lines into the
:file:`Configuration/Services.yaml` file to ensure that your custom
mailer is used.

..  code-block:: yaml
    :caption: EXT:my_extension/Configuration/Services.yaml

    TYPO3\CMS\Core\Mail\MailerInterface:
        alias: MyVendor\MyExtension\Mail\MyCustomMailer


..  _mail-psr-14-events:

PSR-14 events on sending messages
=================================

Some PSR-14 events are available:

-   :ref:`BeforeMailerSentMessageEvent <BeforeMailerSentMessageEvent>` to
    manipulate messages before they are
    sent by the mailer.
-   :ref:`AfterMailerSentMessageEvent <AfterMailerSentMessageEvent>` to further
    process a sent message.


..  index:: pair: Mail; Symfony
..  _mail-symfony-mime:

Symfony mail documentation
==========================

Please refer to the Symfony documentation for more information about
available methods.

..  seealso::

    - `The Mime Component <https://symfony.com/doc/current/components/mime.html>`__

    - `Sending Emails with Mailer <https://symfony.com/doc/current/mailer.html>`__
