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
    
    /**
     * Initialize the plugin
     */
    public function __construct()
    {
        $this->coderoot = __DIR__ . '/';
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
        
        // Register plugin hooks
        $this->registerHooks();
    }
    
    /**
     * Register plugin hooks
     */
    private function registerHooks()
    {
        // Hook into message processing to replace shortcodes
        $GLOBALS['plugins']['sendMessageHook'][] = [$this, 'processMessage'];
        $GLOBALS['plugins']['parseMessageHook'][] = [$this, 'parseMessage'];
    }
    
    /**
     * Process message for QR bill shortcodes
     */
    public function processMessage($messagedata, $destination, $userdata)
    {
        if (!$this->enabled) {
            return $messagedata;
        }
        
        require_once $this->coderoot . 'lib/QRBillProcessor.php';
        $processor = new QRBillProcessor($this);
        
        return $processor->processMessage($messagedata, $destination, $userdata);
    }
    
    /**
     * Parse message for QR bill shortcodes (preview)
     */
    public function parseMessage($content, $destination = '', $userdata = [])
    {
        if (!$this->enabled) {
            return $content;
        }
        
        require_once $this->coderoot . 'lib/QRBillProcessor.php';
        $processor = new QRBillProcessor($this);
        
        return $processor->parseMessage($content, $destination, $userdata);
    }
    
    /**
     * Get plugin configuration options
     */
    public function getConfig()
    {
        return [
            'qr_iban' => [
                'description' => 'QR-IBAN for the invoices',
                'type' => 'text',
                'value' => getConfig('qrinvoice_qr_iban'),
                'required' => true
            ],
            'creditor_name' => [
                'description' => 'Creditor Name',
                'type' => 'text',
                'value' => getConfig('qrinvoice_creditor_name'),
                'required' => true
            ],
            'creditor_address_line1' => [
                'description' => 'Creditor Address Line 1',
                'type' => 'text',
                'value' => getConfig('qrinvoice_creditor_address_line1'),
                'required' => true
            ],
            'creditor_address_line2' => [
                'description' => 'Creditor Address Line 2',
                'type' => 'text',
                'value' => getConfig('qrinvoice_creditor_address_line2'),
                'required' => false
            ],
            'creditor_postal_code' => [
                'description' => 'Creditor Postal Code',
                'type' => 'text',
                'value' => getConfig('qrinvoice_creditor_postal_code'),
                'required' => true
            ],
            'creditor_city' => [
                'description' => 'Creditor City',
                'type' => 'text',
                'value' => getConfig('qrinvoice_creditor_city'),
                'required' => true
            ],
            'creditor_country' => [
                'description' => 'Creditor Country Code (CH)',
                'type' => 'text',
                'value' => getConfig('qrinvoice_creditor_country') ?: 'CH',
                'required' => true
            ],
            'default_currency' => [
                'description' => 'Default Currency (CHF/EUR)',
                'type' => 'select',
                'options' => ['CHF' => 'CHF', 'EUR' => 'EUR'],
                'value' => getConfig('qrinvoice_default_currency') ?: 'CHF',
                'required' => true
            ]
        ];
    }
    
    /**
     * Install plugin tables/configuration
     */
    public function install()
    {
        $result = parent::install();
        
        // Set default configuration values
        $defaults = [
            'qrinvoice_creditor_country' => 'CH',
            'qrinvoice_default_currency' => 'CHF'
        ];
        
        foreach ($defaults as $key => $value) {
            if (!getConfig($key)) {
                SaveConfig($key, $value, 0, 1);
            }
        }
        
        return $result;
    }
    
    /**
     * Get plugin version
     */
    public function getVersion()
    {
        return self::VERSION;
    }
}
