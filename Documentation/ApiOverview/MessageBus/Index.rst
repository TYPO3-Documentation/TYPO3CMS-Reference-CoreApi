..  include:: /Includes.rst.txt
..  index:: Message Bus
..  _message-bus:

===========
Message bus
===========

TYPO3 provides a message bus solution based on `symfony/messenger`_. It has the
ability to send messages and then handle them immediately (synchronous) or
send them through transports (asynchronous, for example, queues) to be handled
later.

For backwards compatibility, the default implementation uses the synchronous
transport. This means that the message bus will behave exactly as before, but it
will be possible to switch to a different (asynchronous) transport on a
per-project base.

To offer asynchronicity, TYPO3 also provides a transport implementation based on
the `Doctrine DBAL messenger transport`_ from Symfony and a basic implementation
of a consumer command.

..  seealso::
    To familiarize yourself with the concept, please also read the following
    resources:

    *   `The Symfony Messenger Component`_
    *   `Sync & Queued Message Handling`_

    More details and an example implementation are described in this blog post:

    *   `Message Bus and Message Queue in TYPO3`_


..  contents:: Table of Contents
    :local:


..  _message-bus-everyday-usage:

"Everyday" usage - as a developer
=================================

..  _message-bus-dispatch:

Dispatch a message
------------------

..  rst-class:: bignums

#.  Add a PHP class for your message object (which is an arbitrary PHP class)

    ..  literalinclude:: _DemoMessage.php
        :caption: EXT:my_extension/Classes/Queue/Message/DemoMessage.php

#.  Inject the :php:`MessageBusInterface` into your class and call the
    :php:`dispatch()` method

    ..  literalinclude:: _MyClass.php
        :caption: EXT:my_extension/Classes/MyClass.php

..  _message-bus-handler:

Register a handler
------------------

Implement the handler class

..  literalinclude:: _DemoHandler.php
    :caption: EXT:my_extension/Classes/Queue/Handler/DemoHandler.php

The message handler can be registered using the symfony PHP attribute
:php:`\Symfony\Component\Messenger\Attribute\AsMessageHandler`.

A :file:`Services.yaml` entry is needed to use :yaml:`before`/:yaml:`after`
for registration if you need to define an order:

..  literalinclude:: _demo-handler.yaml
    :caption: EXT:my_extension/Configuration/Services.yaml

..  _message-bus-handler-from-transport:

Bind a handler to a receiving transport with `fromTransport`
------------------------------------------------------------

..  versionchanged:: 14.3
    :changelog: important-107032-1784329900

    Before, TYPO3 ignored `fromTransport`, and the handler ran for every
    message. Remove `fromTransport` from a handler that relied on this.

The `fromTransport` property of
:php-short:`\Symfony\Component\Messenger\Attribute\AsMessageHandler` binds a
handler to a receiving transport. The handler then runs only for messages that
a worker received from this transport, for example with
`vendor/bin/typo3 messenger:consume doctrine`:

..  literalinclude:: _AsyncDemoHandler.php
    :caption: EXT:my_extension/Classes/Queue/Handler/AsyncDemoHandler.php

A message that is dispatched and handled synchronously still reaches the
handler. A handler without `fromTransport` runs for every message, whatever
the transport.

To bind a handler to several transports, repeat the attribute once for each
transport. In the :file:`Services.yaml` tag, `fromTransport` also takes a list
of transport names:

..  literalinclude:: _from-transport-handler.yaml
    :caption: EXT:my_extension/Configuration/Services.yaml

..  _message-bus-routing:

"Everyday" usage - as a system administrator/integrator
=======================================================

By default, TYPO3 will behave like in versions before TYPO3 v12. This means that
the message bus will use the synchronous transport and all messages will be
handled immediately. To benefit from the message bus, it is recommended to
switch to an asynchronous transport. Using asynchronous transports increases the
resilience of the system by decoupling external dependencies even further.

Currently, the TYPO3 Core provides an asynchronous transport based on the
`Doctrine DBAL messenger transport`_. This transport is configured to use the
default TYPO3 database connection. It is pre-configured and can be used by
changing the settings:

..  code-block:: php
    :caption: config/settings.php | config.additional.php

    $GLOBALS['TYPO3_CONF_VARS']['SYS']['messenger']['routing']['*'] = 'doctrine';

This will route all messages to the asynchronous transport (mind the :php:`*`).

..  attention::
    If you are using the Doctrine transport, make sure to take care of running
    the :ref:`consume command <message-bus-consume-command>`.

..  seealso::
    :ref:`$GLOBALS['TYPO3_CONF_VARS']['SYS']['messenger']['routing'] <typo3confvars-sys-messenger-routing>`


..  _message-bus-consume-command:

Async message handling - the consume command
--------------------------------------------

To consume messages, run the command:

..  tabs::

    ..  group-tab:: Composer-based installation

        ..  code-block:: bash

            vendor/bin/typo3 messenger:consume <receiver-name>

    ..  group-tab:: Classic mode installation (no Composer)

        ..  code-block:: bash

            typo3/sysext/core/bin/typo3 messenger:consume <receiver-name>

By default, you should run:

..  tabs::

    ..  group-tab:: Composer-based installation

        ..  code-block:: bash

            vendor/bin/typo3 messenger:consume doctrine

    ..  group-tab:: Classic mode installation (No Composer)

        ..  code-block:: bash

            typo3/sysext/core/bin/typo3 messenger:consume doctrine

The command takes almost all options of the Symfony command of the same name.

..  versionchanged:: 14.2
    :changelog: feature-106261-1762614000

    The worker options below were added. Before, the command stopped after one
    hour on its own and reported that through an `--exit-code-on-limit`
    option. Both are gone: a worker now runs until you give it a limit.

A worker does not stop on its own. In continuous operation, configure a limit
so that the PHP process is periodically recycled to release memory:

`--time-limit`, `-t`
    Stop after this number of seconds.

`--limit`, `-l`
    Stop after this number of messages.

`--failure-limit`, `-f`
    Stop after this number of failed messages.

`--memory-limit`, `-m`
    Stop when the worker uses more than this much memory, for example `128M`.

A limit only takes effect after the current message is handled, so the worker
never stops in the middle of one. These options select what the worker reads
and how it waits:

`--all`
    Consume from every configured receiver.

`--bus`, `-b`
    Dispatch the received messages to this bus. Without it, TYPO3 picks the
    bus itself.

`--queues`
    Consume only from these queues of the receiver. Repeat the option per
    queue.

`--sleep`
    Wait this number of seconds before asking for messages again when none
    were found. The default is `1`.

`--keepalive`
    Keep the connection of the transport alive, if the transport implements
    it. The default interval is 5 seconds.

Whichever limit is reached, the worker process exits with code `0`. Run it
under a service manager like `systemd`_ that keeps the service active and
automatically restarts a fresh worker process.

The following code provides an example for a service. Create the following
file on your server:

..  code-block:: ini
    :caption: /etc/systemd/system/typo3-message-consumer.service

    [Unit]
    Description=Run the TYPO3 message consumer
    Requires=mariadb.service
    After=mariadb.service

    [Service]
    Type=simple
    User=www-data
    Group=www-data
    ExecStart=/usr/bin/php8.5 /var/www/myproject/vendor/bin/typo3 messenger:consume doctrine --time-limit=3600
    # The command exits with 0 on its time limit, so restart it either way
    Restart=always
    RestartSec=1

    [Install]
    WantedBy=multi-user.target

Where no service manager is available, the command can run as a
:ref:`scheduler task <symfony-console-commands-scheduler>` instead.

..  important::

    The `messenger:consume` command blocks subsequent scheduler tasks from
    executing while it is running. Set `--time-limit` to a value lower than the
    scheduler's cron interval (for example, 240 seconds for a 5-minute cron
    interval) so that the task completes before the next run.

..  _message-bus-consume-command-database:

Database connections of a worker
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

..  versionadded:: 15.0
    :changelog: feature-110227-1784474977

A worker is a long-running PHP process that handles one message after the
other, and waits between them. The database server would drop a connection
that is idle for too long, for example after the MySQL `wait_timeout`.

To prevent errors such as "MySQL server has gone away", two middlewares
maintain the database connections that are open in the
:php-short:`\TYPO3\CMS\Core\Database\ConnectionPool`, so each message starts
with a working connection:

:php-short:`\TYPO3\CMS\Core\Messenger\Middleware\DoctrinePingConnectionMiddleware`
    Before a message is handled, pings each open connection and reconnects a
    stale connection.

:php-short:`\TYPO3\CMS\Core\Messenger\Middleware\DoctrineCloseConnectionMiddleware`
    After a message is handled, closes the open connections and flushes the
    `runtime` cache, also if the handler throws an exception.

Because the connections are closed after each message, no connection stays
idle between two messages.

The `runtime` cache is meant to live for one request, see
`Caches in the TYPO3 Core <https://docs.typo3.org/permalink/t3coreapi:caching-architecture-core>`_.
Because it is flushed after each message, it never contains data from the
previous message, such as an outdated page record or a prepared statement
that belongs to a closed connection.

The middlewares are active by default. They only act on messages that a worker
consumes. A synchronous dispatch does not ping or close connections, and does
not flush the `runtime` cache. SQLite connections are never pinged or closed.

To keep a connection open across messages, skip its close with the event
`BeforeMessengerDoctrineCloseEvent <https://docs.typo3.org/permalink/t3coreapi:beforemessengerdoctrinecloseevent>`_.
If the server dropped that connection while the worker waited, the ping
reconnects it before the next message. To exclude a connection from the ping,
use the event
`BeforeMessengerDoctrinePingEvent <https://docs.typo3.org/permalink/t3coreapi:beforemessengerdoctrinepingevent>`_.


..  _message-bus-advanced-usage:

Advanced usage
==============

..  _message-bus-custom-transport:

Configure a custom transport (senders/receivers)
------------------------------------------------

Transports are configured in the services configuration. To allow the
configuration of a transport per message, the TYPO3 configuration
(:file:`settings.php`, :file:`additional.php` on system level, or
:file:`ext_localconf.php` in an extension) is utilized. The transport/sender
name used in the settings is resolved to a service that has been tagged with
:yaml:`message.sender` and the respective identifier.

..  literalinclude:: _CustomTransport.php
    :caption: config/settings.php | config/additional.php | EXT:my_extension/ext_localconf.php

..  literalinclude:: _custom-transport.yaml
    :caption: EXT:my_extension/Configuration/Services.yaml | config/system/services.yaml

The TYPO3 Core has been tested with three transports:

*   :php:`\Symfony\Component\Messenger\Transport\Sync\SyncTransport`
    (default)
*   :php:`\Symfony\Component\Messenger\Bridge\Doctrine\Transport\DoctrineTransport`
    (using the Doctrine DBAL messenger transport)
*   :php:`\Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport`
    (for testing)

..  _message-bus-add-rate-limiter:

Add rate limiter
----------------

Rate limiting can be applied to asynchronous messages processed through the
consume command. This allows controlling message processing rates to:

*   Stay within external service limits (API quotas, mail sending thresholds)
*   Manage server resource utilization

..  _message-bus-example-rate-limiter:

Example: usage of a rate limiter
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

Use the following configuration to limit the process of messages to
max. 100 each 60 seconds:

..  literalinclude:: _add-rate-limiter.yaml
    :caption: EXT:my_extension/Configuration/Services.yaml | config/system/services.yaml

..  hint::
    As TYPO3 default transport for asynchronous messages is `doctrine` you also
    have to set the tags `identifier` to `doctrine`.

..  _message-bus-in-memory-transport-testing:

`InMemoryTransport` for testing
-------------------------------

The :php:`InMemoryTransport` is a transport that should only be used while
testing.

..  literalinclude:: _in-memory-transport.yaml
    :caption: EXT:my_extension/Configuration/Services.yaml | config/system/services.yaml


..  index:: Message bus; Failure transport
..  _message-bus-failure-transport:

Retry and park failed messages
------------------------------

..  versionadded:: 15.0
    :changelog: feature-110230-1784620000

    Failed messages can be retried and parked in a failure transport.

When the handler of a message fails in a worker
(`messenger:consume <https://docs.typo3.org/permalink/t3coreapi:console-command-messenger-consume>`_),
TYPO3 can retry the message and then park it in a failure transport, so that
it is not lost. This applies only to messages that a worker processes. A
message that is handled synchronously, also with the `SyncTransport`, is not
affected.

..  _message-bus-failure-transport-enable:

Enable the failure transport
~~~~~~~~~~~~~~~~~~~~~~~~~~~~

The failure transport is disabled by default. Name the transport that failed
messages are parked in:

..  code-block:: php
    :caption: config/system/settings.php

    $GLOBALS['TYPO3_CONF_VARS']['SYS']['messenger']['failure_transport'] = 'failed';

TYPO3 ships the transport `failed`, which stores the messages in the table
:sql:`sys_messenger_messages`, with the queue name `failed`. A worker does
not consume a failure transport.

..  _message-bus-failure-transport-retry:

Retry a message before it is parked
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

A transport without a retry strategy does not retry a failed message: the
message goes straight to the failure transport, if one is configured. To
retry a message, configure a retry strategy for the transport:

..  code-block:: php
    :caption: config/system/settings.php

    $GLOBALS['TYPO3_CONF_VARS']['SYS']['messenger']['transports']['doctrine']['retry_strategy'] = [
        'max_retries' => 3,
        'delay' => 1000,    // milliseconds before the first retry
        'multiplier' => 2,  // the delay is multiplied by this for each retry
        'max_delay' => 0,   // maximum delay in milliseconds, 0 = no limit
    ];

..  _message-bus-failure-transport-per-transport:

Use a failure transport of its own
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

Every transport uses the global failure transport. A transport can use a
failure transport of its own, or none:

..  code-block:: php
    :caption: config/system/settings.php

    $GLOBALS['TYPO3_CONF_VARS']['SYS']['messenger']['failure_transport'] = 'failed';
    $GLOBALS['TYPO3_CONF_VARS']['SYS']['messenger']['transports'] = [
        // The failed messages of the transport "email" go to "failed_email"
        'email' => ['failure_transport' => 'failed_email'],
        // The failed messages of the transport "reporting" are not parked
        'reporting' => ['failure_transport' => ''],
    ];

A failure transport is registered as a sender, and tagged
:yaml:`messenger.failure_transport`, so that the commands below find it:

..  literalinclude:: _failure-transport.yaml
    :caption: EXT:my_extension/Configuration/Services.yaml

To choose the failure transport while the worker runs, listen to the event
`ResolveFailureTransportEvent <https://docs.typo3.org/permalink/t3coreapi:resolvefailuretransportevent>`_.

..  _message-bus-failure-transport-commands:

Inspect, retry, and remove parked messages
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

`messenger:failed:show <https://docs.typo3.org/permalink/t3coreapi:console-command-messenger-failed-show>`_
    Lists the parked messages, or shows the message with the given ID.

`messenger:failed:retry <https://docs.typo3.org/permalink/t3coreapi:console-command-messenger-failed-retry>`_
    Handles the messages with the given IDs again, or all of them with
    `--force`. Handlers that succeeded before are skipped. A message that
    succeeds is removed from the failure transport. A message that fails
    again is parked again with the new error, and the command fails.

`messenger:failed:remove <https://docs.typo3.org/permalink/t3coreapi:console-command-messenger-failed-remove>`_
    Removes the messages with the given IDs from the failure transport.

The commands are not available as scheduler tasks.

..  _message-bus-configure-middleware:

Configure a custom middleware
-----------------------------

The middleware is set up in the services configuration. By default, these
middlewares are registered, in this order:

#.  :php-short:`\Symfony\Component\Messenger\Middleware\SendMessageMiddleware`
#.  :php-short:`\TYPO3\CMS\Core\Messenger\Middleware\DoctrineCloseConnectionMiddleware`
#.  :php-short:`\TYPO3\CMS\Core\Messenger\Middleware\DoctrinePingConnectionMiddleware`
#.  :php-short:`\Symfony\Component\Messenger\Middleware\HandleMessageMiddleware`

..  versionadded:: 15.0
    :changelog: feature-110227-1784474977

    The two middlewares for the
    `database connections of a worker <https://docs.typo3.org/permalink/t3coreapi:message-bus-consume-command-database>`_
    were added.

See also the `Custom middleware`_ section in the Symfony documentation.

To add your own middleware, tag it as :yaml:`messenger.middleware` and set the
order using TYPO3's :yaml:`before` and :yaml:`after` ordering mechanism:

..  literalinclude:: _custom-middleware.yaml
    :caption: EXT:my_extension/Configuration/Services.yaml | config/system/services.yaml


..  _Custom middleware: https://symfony.com/doc/current/components/messenger.html#bus
..  _Doctrine DBAL messenger transport: https://github.com/symfony/doctrine-messenger
..  _Message Bus and Message Queue in TYPO3: https://usetypo3.com/messages-in-typo3.html
..  _Sync & Queued Message Handling: https://symfony.com/doc/current/messenger.html
..  _symfony/messenger: https://symfony.com/doc/current/components/messenger.html
..  _systemd: https://en.wikipedia.org/wiki/Systemd
..  _The Symfony Messenger Component: https://symfony.com/doc/current/components/messenger.html
