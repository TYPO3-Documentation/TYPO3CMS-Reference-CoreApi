..  include:: /Includes.rst.txt
..  index:: Events; ModifyBlindedConfigurationOptionsEvent
..  _ModifyBlindedConfigurationOptionsEvent:

========================================
`ModifyBlindedConfigurationOptionsEvent`
========================================

The PSR-14 event :php:`\TYPO3\CMS\Lowlevel\Event\ModifyBlindedConfigurationOptionsEvent`
is fired in the :php:`\TYPO3\CMS\Lowlevel\ConfigurationModuleProvider\GlobalVariableProvider`
and the :php:`\TYPO3\CMS\Lowlevel\ConfigurationModuleProvider\SitesYamlConfigurationProvider`
while building the configuration array to be displayed in the
:guilabel:`System > Configuration` module. It allows to blind (hide) any
configuration options. Usually such options are passwords or other sensitive
information.

Using the :php:`getProviderIdentifier()` method of the event, listeners are able
to determine the context the event got dispatched in. This is useful to prevent
duplicate code execution, since the event is dispatched for multiple providers.
The method returns the identifier of the configuration provider as registered
in the :ref:`configuration module <config-module>`.

..  versionchanged:: 15.0
    :changelog: feature-111374-1793279548

    TYPO3 now also dispatches this event for the command
    `typo3 lowlevel:inspect <https://docs.typo3.org/permalink/t3coreapi:console-command-lowlevel-inspect>`_.

On the command line, there is no request and no backend user. Your listener
must not depend on them. Otherwise, the command can show passwords that the
module hides.

..  _modify-blinded-configuration-options-event-example:

Example: Hide an API key and a password in the Configuration module
===================================================================

..  literalinclude:: _ModifyBlindedConfigurationOptionsEvent/_MyEventListener.php
    :caption: EXT:my_extension/Classes/Lowlevel/EventListener/MyEventListener.php


..  _modify-blinded-configuration-options-event-api:

API
===

..  typo3:api-class:: \TYPO3\CMS\Lowlevel\Event\ModifyBlindedConfigurationOptionsEvent
