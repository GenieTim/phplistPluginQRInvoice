<?php

namespace QRInvoicePlugin;

use Sprain\SwissQrBill\QrBill;
use Sprain\SwissQrBill\DataGroup\Element\CombinedAddress;
use Sprain\SwissQrBill\DataGroup\Element\CreditorInformation;
use Sprain\SwissQrBill\DataGroup\Element\PaymentAmountInformation;
use Sprain\SwissQrBill\DataGroup\Element\PaymentReference;
use Sprain\SwissQrBill\DataGroup\QrCodeData;
use Sprain\SwissQrBill\PaymentPart\Output\HtmlOutput\HtmlOutput;
use Sprain\SwissQrBill\PaymentPart\Output\PdfOutput\PdfOutput;

/**
 * QR Bill Generator Service
 * 
 * Handles the generation of Swiss QR bills using the sprain/swiss-qr-bill library
 */
class QRBillGenerator
{
    private $plugin;
    private $config;
    
    public function __construct($plugin)
    {
        $this->plugin = $plugin;
        $this->loadConfig();
    }
    
    /**
     * Load plugin configuration
     */
    private function loadConfig()
    {
        $this->config = [
            'qr_iban' => $this->getConfig('qrinvoice_qr_iban'),
            'creditor_name' => $this->getConfig('qrinvoice_creditor_name'),
            'creditor_address_line1' => $this->getConfig('qrinvoice_creditor_address_line1'),
            'creditor_address_line2' => $this->getConfig('qrinvoice_creditor_address_line2'),
            'creditor_postal_code' => $this->getConfig('qrinvoice_creditor_postal_code'),
            'creditor_city' => $this->getConfig('qrinvoice_creditor_city'),
            'creditor_country' => $this->getConfig('qrinvoice_creditor_country') ?: 'CH',
            'default_currency' => $this->getConfig('qrinvoice_default_currency') ?: 'CHF'
        ];
    }
    
    /**
     * Get configuration value with fallback
     */
    private function getConfig($key)
    {
        if (function_exists('getConfig')) {
            return getConfig($key);
        }
        
        return $GLOBALS['config'][$key] ?? '';
    }
    
    /**
     * Generate QR bill image
     * 
     * @param array $params QR bill parameters
     * @param array $userdata User/subscriber data
     * @return string Base64 encoded image or HTML img tag
     */
    public function generateQRBill($params, $userdata = [])
    {
        try {
            // Validate required configuration
            if (empty($this->config['qr_iban']) || empty($this->config['creditor_name'])) {
                throw new \Exception('QR-IBAN and creditor name are required in plugin configuration');
            }
            
            // Create creditor information
            $creditor = CombinedAddress::create(
                $this->config['creditor_name'],
                $this->config['creditor_address_line1'],
                $this->config['creditor_postal_code'] . ' ' . $this->config['creditor_city'],
                $this->config['creditor_country']
            );
            
            if (!empty($this->config['creditor_address_line2'])) {
                $creditor->setAddressLine2($this->config['creditor_address_line2']);
            }
            
            $creditorInformation = CreditorInformation::create($this->config['qr_iban'], $creditor);
            
            // Create debtor information from user data
            $debtor = $this->createDebtorFromUserData($userdata);
            
            // Determine amount
            $amount = $this->determineAmount($params, $userdata);
            $currency = $params['currency'] ?? $this->config['default_currency'];
            
            // Create payment amount information
            $paymentAmountInformation = PaymentAmountInformation::create($currency, $amount);
            
            // Create payment reference
            $reference = $this->createPaymentReference($params, $userdata);
            
            // Create QR code data
            $qrCodeData = QrCodeData::create($creditorInformation, $paymentAmountInformation);
            
            if ($debtor) {
                $qrCodeData->setUltimateDebtor($debtor);
            }
            
            if ($reference) {
                $qrCodeData->setPaymentReference($reference);
            }
            
            // Add additional information if provided
            if (!empty($params['message'])) {
                $qrCodeData->setAdditionalInformation($params['message']);
            }
            
            // Create QR bill
            $qrBill = QrBill::create($qrCodeData);
            
            // Generate image
            return $this->generateImage($qrBill, $params);
            
        } catch (\Exception $e) {
            error_log('QR Invoice Plugin Error: ' . $e->getMessage());
            return '<p style="color: red;">Error generating QR bill: ' . htmlspecialchars($e->getMessage()) . '</p>';
        }
    }
    
    /**
     * Create debtor information from user data
     */
    private function createDebtorFromUserData($userdata)
    {
        if (empty($userdata)) {
            return null;
        }
        
        // Extract name (try different common field names)
        $name = $userdata['name'] ?? 
                $userdata['firstname'] . ' ' . $userdata['lastname'] ?? 
                $userdata['email'] ?? 
                'Subscriber';
        
        // Extract address information
        $addressLine1 = $userdata['address'] ?? $userdata['address1'] ?? '';
        $postalCode = $userdata['zipcode'] ?? $userdata['postal_code'] ?? '';
        $city = $userdata['city'] ?? '';
        $country = $userdata['country'] ?? 'CH';
        
        // Only create debtor if we have at least name and some address info
        if (!empty($name) && (!empty($addressLine1) || !empty($city))) {
            $addressLine2 = $postalCode . ' ' . $city;
            if (empty(trim($addressLine2))) {
                $addressLine2 = '';
            }
            
            return CombinedAddress::create(
                trim($name),
                $addressLine1,
                $addressLine2,
                strtoupper($country)
            );
        }
        
        return null;
    }
    
    /**
     * Determine the amount for the QR bill
     */
    private function determineAmount($params, $userdata)
    {
        // Static amount has priority
        if (isset($params['amount']) && is_numeric($params['amount'])) {
            return floatval($params['amount']);
        }
        
        // Dynamic amount from user data
        if (!empty($params['amount_field']) && isset($userdata[$params['amount_field']])) {
            $amount = $userdata[$params['amount_field']];
            if (is_numeric($amount)) {
                return floatval($amount);
            }
        }
        
        // Default to 0 if no amount specified (QR bill without amount)
        return null;
    }
    
    /**
     * Create payment reference
     */
    private function createPaymentReference($params, $userdata)
    {
        $referenceType = $params['reference_type'] ?? 'SCOR';
        
        // Custom reference provided
        if (!empty($params['reference'])) {
            switch (strtoupper($referenceType)) {
                case 'QRR':
                    return PaymentReference::create(
                        PaymentReference::TYPE_QR,
                        $params['reference']
                    );
                case 'SCOR':
                    return PaymentReference::create(
                        PaymentReference::TYPE_SCOR,
                        $params['reference']
                    );
                case 'NON':
                default:
                    return PaymentReference::create(PaymentReference::TYPE_NON);
            }
        }
        
        // Auto-generate reference based on user data
        if (strtoupper($referenceType) === 'SCOR' && !empty($userdata['id'])) {
            $reference = 'RF' . sprintf('%06d', $userdata['id']);
            return PaymentReference::create(PaymentReference::TYPE_SCOR, $reference);
        }
        
        // Default to no reference
        return PaymentReference::create(PaymentReference::TYPE_NON);
    }
    
    /**
     * Generate image from QR bill
     */
    private function generateImage($qrBill, $params)
    {
        $format = $params['format'] ?? 'png';
        
        try {
            // Create temporary file for the QR bill
            $tempDir = sys_get_temp_dir();
            $filename = uniqid('qrbill_') . '.png';
            $filepath = $tempDir . '/' . $filename;
            
            // Generate PNG image
            $output = new PdfOutput($qrBill, 'en');
            $output->setPrintable(false);
            $output->getPaymentPart()->setDisplayQrCode(true);
            
            // Convert PDF to PNG (simplified approach - in production you might want to use ImageMagick)
            // For now, we'll return the QR code as SVG embedded in HTML
            $htmlOutput = new HtmlOutput($qrBill, 'en');
            $html = $htmlOutput->getPaymentPart();
            
            // Convert to base64 data URL for email embedding
            $svgData = base64_encode($html);
            
            return '<div style="max-width: 400px; margin: 20px 0;">' . $html . '</div>';
            
        } catch (\Exception $e) {
            error_log('QR Bill image generation error: ' . $e->getMessage());
            return '<p style="color: red;">Error generating QR bill image</p>';
        }
    }
    
    /**
     * Validate QR bill parameters
     */
    public function validateParameters($params)
    {
        $errors = [];
        
        // Amount validation
        if (empty($params['amount']) && empty($params['amount_field'])) {
            $errors[] = 'Either amount or amount_field must be specified';
        }
        
        if (!empty($params['amount']) && !is_numeric($params['amount'])) {
            $errors[] = 'Amount must be numeric';
        }
        
        // Currency validation
        if (!empty($params['currency']) && !in_array(strtoupper($params['currency']), ['CHF', 'EUR'])) {
            $errors[] = 'Currency must be CHF or EUR';
        }
        
        // Reference type validation
        if (!empty($params['reference_type']) && 
            !in_array(strtoupper($params['reference_type']), ['QRR', 'SCOR', 'NON'])) {
            $errors[] = 'Reference type must be QRR, SCOR, or NON';
        }
        
        return $errors;
    }
}
