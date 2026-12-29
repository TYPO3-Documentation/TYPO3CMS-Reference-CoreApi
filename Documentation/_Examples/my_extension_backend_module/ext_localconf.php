<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

ExtensionManagementUtility::addTypoScriptSetup('
  module.tx_myextensionbackendmodule.persistence {
    storagePid = 42
    # Include records stored one level below page 42
    recursive = 1
  }
  # Fall back to the page selected in the page tree
  module.tx_myextensionbackendmodule_my_extension_backend_module_moderation {
    persistence.storagePid = __UNSET
  }
');
