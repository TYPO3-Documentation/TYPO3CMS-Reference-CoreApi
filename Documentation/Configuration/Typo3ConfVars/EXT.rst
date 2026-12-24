..  include:: /Includes.rst.txt

..  index::
    TYPO3_CONF_VARS; EXT
..  _typo3confvars-ext:

=====================================
EXT - extension manager configuration
=====================================

The following configuration variables can be used to configure settings for
the Extension manager:

..  attention::
    Extension specific configuration should be stored in
    :php:`$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']` and not here.

..  note::
    The configuration values listed here are keys in the global PHP array
    :php:`$GLOBALS['TYPO3_CONF_VARS']['EXT']`.

    This variable can be set in one of the following files:

    *   :ref:`config/system/settings.php <typo3confvars-settings>`
    *   :ref:`config/system/additional.php <typo3confvars-additional>`


..  confval-menu::
    :name: globals-typo3-conf-vars-ext
    :display: tree
    :type:

..  index::
    TYPO3_CONF_VARS SYS; excludeForPackaging
..  _typo3confvars-ext-excludeforpackaging:


excludeForPackaging
-------------------

..  confval:: excludeForPackaging
    :name: globals-typo3-conf-vars-excludeForPackaging
    :Path: $GLOBALS['TYPO3_CONF_VARS']['EXT']['excludeForPackaging']
    :type: list
    :default: :php:`'(?:\\.(?!htaccess$).*|.*~|.*\\.swp|.*\\.bak|node_modules|bower_components)'`

    List of directories and files which will not be packaged into extensions nor
    taken into account otherwise by the Extension Manager. Perl regular
    expression syntax!
