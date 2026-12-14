<?php

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

// EXT:form – Formular-Setup auch im Backend (Formular-Modul, Element „Formular“) laden
ExtensionManagementUtility::addTypoScriptSetup('
    module.tx_form.settings.yamlConfigurations.1700 = EXT:jfd_sitepackage/Configuration/Form/FormSetup.yaml
');
