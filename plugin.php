<?php

/**
 * phpList Plugin Information File
 * This file is automatically loaded by phpList to register the plugin
 */

defined('PHPLISTINIT') || die;

// Plugin registration
$GLOBALS['plugins']['QRInvoicePlugin'] = new QRInvoicePlugin();

// Make sure the plugin is properly initialized
if (isset($GLOBALS['plugins']['QRInvoicePlugin'])) {
    $GLOBALS['plugins']['QRInvoicePlugin']->initialise();
}
