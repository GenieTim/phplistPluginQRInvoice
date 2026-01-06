<?php

/**
 * QR Invoice Plugin for phpList
 * Enables sending Swiss QR bills in newsletters
 * 
 * @package QRInvoicePlugin
 * @version 1.0.0
 * @author Tim Bernhard
 */

defined('PHPLISTINIT') || die;

class QRInvoicePlugin extends phplistPlugin
{
    const VERSION = '1.0.0';

    public $name = 'QR Invoice Plugin';
    public $authors = 'Tim Bernhard';
    public $description = 'Enables sending Swiss QR bills in newsletters using shortcodes';
    public $documentationUrl = '';
    public $enabled = true;
    public $version = self::VERSION;

    public $settings = [
        'qrinvoice_qr_iban' => [
            'value' => '',
            'description' => 'QR-IBAN for the invoices',
            'type' => 'text',
            'allowempty' => 0,
            'category' => 'QR Invoice',
        ],
        'qrinvoice_creditor_name' => [
            'value' => '',
            'description' => 'Creditor Name',
            'type' => 'text',
            'allowempty' => 0,
            'category' => 'QR Invoice',
        ],
        'qrinvoice_creditor_address_line1' => [
            'value' => '',
            'description' => 'Creditor Address Line 1',
            'type' => 'text',
            'allowempty' => 0,
            'category' => 'QR Invoice',
        ],
        'qrinvoice_creditor_address_line2' => [
            'value' => '',
            'description' => 'Creditor Address Line 2',
            'type' => 'text',
            'allowempty' => 1,
            'category' => 'QR Invoice',
        ],
        'qrinvoice_creditor_postal_code' => [
            'value' => '',
            'description' => 'Creditor Postal Code',
            'type' => 'text',
            'allowempty' => 0,
            'category' => 'QR Invoice',
        ],
        'qrinvoice_creditor_city' => [
            'value' => '',
            'description' => 'Creditor City',
            'type' => 'text',
            'allowempty' => 0,
            'category' => 'QR Invoice',
        ],
        'qrinvoice_creditor_country' => [
            'value' => 'CH',
            'description' => 'Creditor Country Code (CH)',
            'type' => 'text',
            'allowempty' => 0,
            'category' => 'QR Invoice',
        ],
        'qrinvoice_default_currency' => [
            'value' => 'CHF',
            'description' => 'Default Currency (CHF/EUR)',
            'type' => 'text',
            'allowempty' => 0,
            'category' => 'QR Invoice',
        ],
    ];

    /**
     * Initialize the plugin
     */
    public function __construct()
    {
        $this->coderoot = __DIR__ . '/QRInvoicePlugin/';
        parent::__construct();
    }

    /**
     * Plugin initialization
     */
    public function initialise()
    {
        parent::initialise();

        // Load composer autoloader if available
        if (file_exists($this->coderoot . 'vendor/autoload.php')) {
            require_once $this->coderoot . 'vendor/autoload.php';
        }
    }

    /**
     * Parse outgoing HTML messages for QR bill shortcodes
     */
    public function parseOutgoingHTMLMessage($messageid, $content, $destination, $userdata = null)
    {
        if (!$this->enabled) {
            return $content;
        }

        require_once $this->coderoot . 'lib/QRBillProcessor.php';
        $processor = new \QRInvoicePlugin\QRBillProcessor($this);

        return $processor->parseMessage($content, $destination, $userdata ?: []);
    }

    /**
     * Parse outgoing text messages for QR bill shortcodes
     */
    public function parseOutgoingTextMessage($messageid, $content, $destination, $userdata = null)
    {
        if (!$this->enabled) {
            return $content;
        }

        require_once $this->coderoot . 'lib/QRBillProcessor.php';
        $processor = new \QRInvoicePlugin\QRBillProcessor($this);

        return $processor->parseMessage($content, $destination, $userdata ?: []);
    }

    /**
     * Install plugin tables/configuration
     */
    public function install()
    {
        if (method_exists('parent', 'install')) {
            return parent::install();
        }

        return true;
    }

    /**
     * Get plugin version
     */
    public function getVersion()
    {
        return self::VERSION;
    }
}
