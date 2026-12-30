:navigation-title: Modules.php

..  include:: /Includes.rst.txt
..  _backend-module-configuration:
..  _backend-modules-configuration:

==========================================
Modules.php - backend module configuration
==========================================

The configuration of backend modules is placed in the
dedicated :file:`Configuration/Backend/Modules.php` configuration file.

See also the :ref:`Backend module configuration
examples <backend-modules-configuration-examples>`.

..  note::
    The :file:`Configuration/Backend/Modules.php` configuration files are
    read and processed when building the container. This
    means the state is fixed and cannot be changed at runtime.

..  toctree::
    :glob:

    *

..  contents:: Table of contents
    :depth: 2

..  _backend-modules-configuration-options:

Module configuration options
============================

..  confval-menu::
    :name: backend-module
    :display: table
    :type:

    ..  confval:: parent
        :name: backend-module-parent
        :type: string

        If the module should be a submodule, the parent identifier, for example
        `content` has to be set here. Have a look into the
        :ref:`list of available toplevel modules. <backend-modules-toplevel-module>`

        Extensions can add additional parent modules, see
        :ref:`Toplevel modules <backend-modules-toplevel-module>`.

    ..  confval:: path
        :name: backend-module-path
        :type: string
        :default: `/module/<mainModule>/<subModule>`

        Define the path to the default endpoint. The path can be anything, but
        will fallback to the known  `/module/<mainModule>/<subModule>` pattern,
        if not set.

    ..  confval:: access
        :name: backend-module-access
        :type: string

        Who can open the module:

        `user`
            Administrators, and users who have the permission for this module,
            directly or through a backend group.

        `admin`
            Administrators.

        `systemMaintainer`
            System maintainers.

        If the option is not set, each backend user can open the module.

        ..  versionchanged:: 15.0
            :changelog: feature-111236-1794934515

            Security voters decide on the access.

        An extension can use an access value of its own, and decide on it with
        a `security voter <https://docs.typo3.org/permalink/t3coreapi:security-voters>`_.
        If no voter decides on the value, nobody can open the module.

    ..  confval:: workspaces
        :name: backend-module-workspaces
        :type: string

        Can be `*` (= always), `live` or `offline`. If not set, the value of the
        parent module - if any - is used.

    ..  confval:: position
        :name: backend-module-position
        :type: array

        The module position. Allowed values are `top` and `bottom` as
        well as the key value pairs `before => <identifier>` and
        `after => <identifier>`.

    ..  confval:: appearance
        :name: backend-module-appearance
        :type: array

        Allows to define additional appearance options.

        ..  confval:: appearance.dependsOnSubmodules
            :name: backend-module-appearance-dependsOnSubmodules
            :type: bool
            :default: false
            :added: 14.0

            If true, the module will only be displayed in the module menu if at least one of its
            `submodules <https://docs.typo3.org/permalink/t3coreapi:backend-modules-third-level-module>`_
            is available to the current user.

            If all submodules are either disabled, removed, or the user lacks access
            permissions to them, the parent module will automatically be hidden from
            the module menu.

            The :guilabel:`Content > Status` module leverages this feature to seamlessly disappear
            from the module menu when extensions are uninstalled or users lack permissions
            to access its submodules, preventing dead-end navigation paths and enhancing
            the overall backend experience.

        ..  confval:: appearance.renderInModuleMenu
            :name: backend-module-appearance-renderInModuleMenu
            :type: bool

            If set to false the module is not displayed in the module menu.

    ..  confval:: showSubmoduleOverview
        :name: backend-module-showSubmoduleOverview
        :type: bool
        :default: false
        :added: 14.0 feature-107712-1760548718

        If true and if a module has
        :ref:`submodules <backend-modules-third-level-module>`, the submodules
        that the backend user has access to are displayed as a set of cards.
        Each card has an icon, a title, a description, and a button to open the
        submodule. See :ref:`Showing third-level backend modules as cards
        <backend-modules-third-level-module-overview>` for an example.

    ..  confval:: iconIdentifier
        :name: backend-module-iconIdentifier
        :type: string

        The module :ref:`icon identifier <t3coreapi:icon>`

    ..  confval:: icon
        :name: backend-module-icon
        :type: string

        Path to a module icon (Deprecated: Use
        :confval:`iconIdentifier <backend-module-iconIdentifier>`
        instead)

    ..  confval:: labels
        :name: backend-module-labels
        :type: array of strings or string

        The title of the module, the description shown in the
        :guilabel:`About` module (find it by clicking on your user profile then
        under :guilabel:`Help`), and the short description shown as a
        tooltip in the module menu.

        Pass the :ref:`translation domain <label-reference-domain>` of the
        XLIFF file that contains the labels, for example
        `my_extension.modules.conference`. The file has to contain the keys
        `title`, `description` and `short_description`.

        ..  versionadded:: 14.0
            :changelog: feature-93334-1729000000

            Labels can be referenced by their translation domain.

        Alternatively, pass an :php:`array` with the keys `title`,
        `description` and `shortDescription`. The value of each key is either
        static text or a label reference.

        The path of a :ref:`locallang file <t3coreapi:xliff-files>` can be
        passed as well. The file has to contain the keys
        `mlang_tabs_tab` (title), `mlang_labels_tabdescr` (description) and
        `mlang_labels_tablabel` (short description).

    ..  confval:: component
        :name: backend-module-component
        :type: string
        :default: TYPO3/CMS/Backend/Module/Iframe

        The view component, responsible for rendering the module.

    ..  confval:: navigationComponent
        :name: backend-module-navigationComponent
        :type: string

        ..  versionchanged:: 14.0
            The :js:`@typo3/backend/page-tree/page-tree-element`, which was deprecated in TYPO3 v13.1,
            has been removed in favor of :js:`@typo3/backend/tree/page-tree-element`.

        The module navigation component. The following are provided by the Core:

        :js:`@typo3/backend/tree/page-tree-element`
            The page tree as used in the :guilabel:`Content` module.

        :js:`@typo3/backend/tree/file-storage-tree-container`
            The file tree as used in the :guilabel:`Media` module.

        ..  rubric:: Migration

        ..  code-block:: diff
            :caption: EXT:my_extension/Configuration/Backend/Modules.php (excerpt)

            'mymodule' => [
                'parent' => 'content',
                ...
            -   'navigationComponent' => '@typo3/backend/page-tree/page-tree-element',
            +   'navigationComponent' => '@typo3/backend/tree/page-tree-element',
            ],

    ..  confval:: navigationComponentId
        :name: backend-module-navigationComponentId
        :type: string

        The module navigation component (Deprecated: Use
        :confval:`navigationComponent <backend-module-navigationComponent>`)

    ..  confval:: inheritNavigationComponentFromMainModule
        :name: backend-module-inheritNavigationComponentFromMainModule
        :type: bool
        :default: true

        Whether the module should use the parents navigation component.
        This option defaults to :php:`true` and can therefore be used to
        stop the inheritance for submodules.

    ..  confval:: moduleData
        :name: backend-module-moduleData
        :type: array

        All properties of the :ref:`module data object <backend-module-data-object>`
        that may be overridden by :php:`GET` / :php:`POST` parameters of the request
        get their default value defined here.

        **Example**

        ..  literalinclude:: _ModuleConfiguration/_ModuleData.php
            :caption: Excerpt of EXT:my_extension/Configuration/Backend/Modules.php

    ..  confval:: aliases
        :name: backend-module-aliases
        :type: array

        List of identifiers that are aliases to this module. Those are added as route
        aliases, which allows to use them for building links, for example with the
        :php:`\TYPO3\CMS\Backend\Routing\UriBuilder`. Additionally, the aliases can
        also be used for references in other modules, for example to specify a
        module's :confval:`parent <backend-module-parent>`.

        **Examples**

        Example for a new module identifier:

        ..  literalinclude:: _ModuleConfiguration/_AliasModule.php
            :caption: Excerpt of EXT:my_extension/Configuration/Backend/Modules.php

        Example for a route alias identifier:

        ..  literalinclude:: _ModuleConfiguration/_AliasIdentifier.php
            :caption: Excerpt of EXT:my_extension/Configuration/Backend/Modules.php

    ..  confval:: routeOptions
        :name: backend-module-routeOptions
        :type: array

        Generic side information that will be merged with each generated
        :php:`\TYPO3\CMS\Backend\Routing\Route::$options` array. This can be
        used for information, that is not relevant for a module aspect,
        but more relevant for the routing aspect, for example
        :ref:`sudo mode <backend-routing-sudo>`.


..  _backend-modules-api-default:

Default module configuration options (without Extbase)
------------------------------------------------------

..  confval-menu::
    :name: backend-module-default
    :display: table
    :type:

    ..  confval:: routes
        :name: backend-module-routes
        :type: array

        Define the routes to this module. Each route requires at least the `target`.
        The `_default` route is mandatory, except for modules which can fall back
        to a submodule. The `path` of the `_default` route is taken from the
        top-level configuration. For all other routes, the route identifier is taken
        as `path`, if not explicitly defined. Each route can define any
        controller/action pair and can restrict the allowed HTTP methods:

        ..  literalinclude:: _ModuleConfiguration/_Routes.php
            :caption: Excerpt of EXT:my_extension/Configuration/Backend/Modules.php

        All subroutes are automatically registered in a
        :php:`\TYPO3\CMS\Core\Routing\RouteCollection`. The full syntax for route
        identifiers is `<module_identifier>.<sub_route>`, for example,
        `my_module.edit`. Therefore, using the
        :php:`\TYPO3\CMS\Backend\Routing\UriBuilder` to create a link to such a
        sub-route might look like this:

        ..  code-block:: php

            \TYPO3\CMS\Backend\Routing\UriBuilder->buildUriFromRoute('my_module.edit');


..  _backend-modules-configuration-options-extbase-module-configuration:

Extbase module configuration options
------------------------------------

..  _backend-modules-configuration-extensionname:

..  note::
    Using these Extbase configurations tells the Core to bootstrap Extbase and expecting
    controllers based on :php:`\TYPO3\CMS\Extbase\Mvc\Controller\ActionController`.
    Do not use it for non-Extbase controller. Use :confval:`routes <backend-module-routes>`
    instead.

..  confval-menu::
    :name: backend-module-extbase
    :display: table
    :type:

    ..  confval:: extensionName
        :name: backend-module-extensionName
        :type: string

        The extension name in UpperCamelCase for which the module is registered. If
        the extension key is `my_example_extension` the extension name would be
        `MyExampleExtension`.

    ..  confval:: controllerActions
        :name: backend-module-controllerActions
        :type: array

        Define the controller action pair. The array keys are the
        controller class names and the values are the actions, which
        can either be defined as array or comma-separated list:

        ..  literalinclude:: _ModuleConfiguration/_ControllerActions.php
            :caption: Excerpt of EXT:my_extension/Configuration/Backend/Modules.php

        The modules define explicit routes for each controller/action combination,
        as long as the :typoscript:`enableNamespacedArgumentsForBackend` feature
        toggle is turned off (which is the default). This effectively means
        human-readable URLs, since the controller/action combinations are no longer
        defined via query parameters, but are now part of the path.

        This leads to the following URLs:

        *   :samp:`https://example.com/typo3/module/web/ExtkeyExample`
        *   :samp:`https://example.com/typo3/module/web/ExtkeyExample/MyModule/list`
        *   :samp:`https://example.com/typo3/module/web/ExtkeyExample/MyModule/detail`

        The route identifier of corresponding routes is registered with similar
        syntax as :ref:`standard backend modules <backend-modules-api-default>`:
        :php:`<module_identifier>.<controller>_<action>`. Above configuration will
        therefore register the following routes:

        *   `web_ExtkeyExample`
        *   `web_ExtkeyExample.MyModule_list`
        *   `web_ExtkeyExample.MyModule_detail`

..  _backend-module-configuration-debug-module-configuration:

Debug the module configuration
==============================

All registered modules are stored as objects in a registry. They can be viewed
in the backend in the :guilabel:`System > Configuration > Backend Modules`
module.

..  figure:: /Images/AutomaticScreenshots/Backend/BackendModulesConfiguration.png
    :zoom: lightbox

    Exploring registered backend modules in the :guilabel:`Configuration` module

The :ref:`ModuleProvider <backend-module-provider-api>` API allows extension
authors to work with the registered modules.

..  _backend-module-configuration-sudo:

Backend modules with sudo mode
==============================

You can configure the sudo mode in your backend module like this:

..  literalinclude:: _ModuleConfiguration/_sudo_modules.php
    :caption: EXT:my_extension/Configuration/Backend/Modules.php

See also
:ref:`Custom backend modules requiring the sudo mode
<backend-module-sudo-modules>`.
