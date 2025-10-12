<?php

/**
 * Plugin version and dependency information
 */

defined('PHPLISTINIT') || die;

$plugin_info = [
    'name' => 'QR Invoice Plugin',
    'version' => '1.0.0',
    'author' => 'Tim Bernhard',
    'description' => 'Enables sending Swiss QR bills in newsletters using shortcodes',
    'topMenuLinks' => [
        'QR Invoice Settings' => [
            'url' => 'plugins/QRInvoicePlugin/config.php',
            'description' => 'Configure QR Invoice settings'
        ]
    ],
    'enabled' => 1,
    'php_version_min' => '7.4',
    'phplist_version_min' => '3.6.0',
    'dependencies' => [
        'sprain/swiss-qr-bill' => '^4.0'
    ]
];

return $plugin_info;
