<?php

namespace QRInvoicePlugin;

use Sprain\SwissQrBill\QrBill;
use Sprain\SwissQrBill\DataGroup\Element\AdditionalInformation;
use Sprain\SwissQrBill\DataGroup\Element\CreditorInformation;
use Sprain\SwissQrBill\DataGroup\Element\PaymentAmountInformation;
use Sprain\SwissQrBill\DataGroup\Element\PaymentReference;
use Sprain\SwissQrBill\DataGroup\Element\StructuredAddress;
use Sprain\SwissQrBill\Reference\RfCreditorReferenceGenerator;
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
     * @param bool $isHtml Whether to generate HTML or plain text output
     * @return string Base64 encoded image or HTML img tag
     */
    public function generateQRBill($params, $userdata = [], $isHtml = true)
    {
        try {
            // Validate required configuration
            if (empty($this->config['qr_iban']) || empty($this->config['creditor_name'])) {
                throw new \Exception('QR-IBAN and creditor name are required in plugin configuration');
            }

            // Prepare creditor address line
            $creditorAddressLine1 = $this->config['creditor_address_line1'];
            if (!empty($this->config['creditor_address_line2'])) {
                $creditorAddressLine1 .= ', ' . $this->config['creditor_address_line2'];
            }

            // Create creditor information
            $creditor = $this->createAddress(
                $this->config['creditor_name'],
                $creditorAddressLine1,
                $this->config['creditor_postal_code'],
                $this->config['creditor_city'],
                $this->config['creditor_country']
            );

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

            // Create QR bill
            $qrBill = QrBill::create();
            $qrBill->setCreditorInformation($creditorInformation);
            $qrBill->setCreditor($creditor);
            $qrBill->setPaymentAmountInformation($paymentAmountInformation);

            if ($debtor) {
                $qrBill->setUltimateDebtor($debtor);
            }

            if ($reference) {
                $qrBill->setPaymentReference($reference);
            }

            // Add additional information if provided
            if (!empty($params['message'])) {
                $additionalInfo = AdditionalInformation::create($params['message']);
                $qrBill->setAdditionalInformation($additionalInfo);
            }

            // Generate image
            $result = $this->generateImage($qrBill, $params, $isHtml);

            return $result;
        } catch (\Exception $e) {
            error_log('[QRInvoicePlugin] Error generating QR bill: ' . $e->getMessage());
            return '<p style="color: red;">Error generating QR bill: ' . htmlspecialchars($e->getMessage()) . '</p>';
        } catch (\Throwable $e) {
            error_log('[QRInvoicePlugin] Fatal error generating QR bill: ' . $e->getMessage());
            return '<p style="color: red;">Fatal error generating QR bill: ' . htmlspecialchars($e->getMessage()) . '</p>';
        }
    }

    /**
     * Create debtor information from user data
     * Supports multiple naming conventions (English and German/custom field names)
     */
    private function createDebtorFromUserData($userdata)
    {
        error_log('[QRInvoicePlugin] Creating debtor from user data: ' . print_r($userdata, true));
        if (empty($userdata)) {
            return null;
        }

        try {
            // Extract name with support for multiple naming conventions
            $name = $this->extractName($userdata);

            // Extract address information with support for multiple naming conventions
            $addressLine1 = $this->extractAddressLine1($userdata);
            $postalCode = $this->extractPostalCode($userdata);
            $city = $this->extractCity($userdata);
            $country = $this->extractCountry($userdata);

            // Structured addresses require a postal code and a city. Without them, the debtor
            // is left blank on the bill, to be filled in by hand.
            if (!empty($name) && !empty($postalCode) && !empty($city)) {
                return $this->createAddress($name, $addressLine1, $postalCode, $city, $country);
            }

            return null;
        } catch (\Exception $e) {
            error_log('[QRInvoicePlugin] Error creating debtor: ' . $e->getMessage());
            return null;
        } catch (\Throwable $e) {
            error_log('[QRInvoicePlugin] Fatal error creating debtor: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Create a structured address, the only address type allowed in QR bills since November 2025
     *
     * A trailing building number is split off the street where it can be recognised;
     * otherwise, it stays part of the street.
     */
    private function createAddress($name, $street, $postalCode, $city, $country)
    {
        $name = trim($name);
        $street = trim($street);
        $postalCode = trim($postalCode);
        $city = trim($city);

        if ($street === '') {
            return StructuredAddress::createWithoutStreet($name, $postalCode, $city, $country);
        }

        $buildingNumber = null;
        if (preg_match('/^(.*\pL.*?)\s+(\d+\s?[a-z]?)$/iu', $street, $matches)) {
            $street = $matches[1];
            $buildingNumber = $matches[2];
        }

        return StructuredAddress::createWithStreet($name, $street, $buildingNumber, $postalCode, $city, $country);
    }

    /**
     * Extract full name from user data
     * Supports: firstname/lastname, Vorname/Name, custom formats, and title (Titel/Anrede)
     * 
     * Note: "Name" in German context is treated contextually:
     * - If a firstname (Vorname) is found, "Name" is interpreted as lastname
     * - If no firstname is found, "Name" is interpreted as the full name
     */
    private function extractName($userdata)
    {
        // Extract firstname first to determine how to interpret "Name"
        $firstname = $this->findFieldValue($userdata, ['firstname', 'first_name', 'fname', 'Vorname']);

        // Contextually interpret "Name" field
        // If we have a firstname, treat "Name" as lastname (German convention)
        // Otherwise, treat "Name" as the full name
        if (!empty($firstname)) {
            $lastname = $this->findFieldValue($userdata, ['lastname', 'last_name', 'lname', 'surname', 'Name']);
        } else {
            // Try "Name" as full name first, then as lastname
            $nameAsFullName = $this->findFieldValue($userdata, ['name']);
            if (!empty($nameAsFullName) && !$this->isSystemField($nameAsFullName)) {
                return $nameAsFullName;
            }
            $lastname = $this->findFieldValue($userdata, ['lastname', 'last_name', 'lname', 'surname']);
        }

        // Construct full name
        $fullName = trim($firstname . ' ' . $lastname);

        // Add title if present (case-insensitive)
        $title = $this->findFieldValue($userdata, ['Titel', 'title', 'salutation', 'Anrede']);
        
        // Only add title if it's a meaningful prefix (Dr., Prof., Herr, Frau, etc.)
        if (!empty($title) && strlen($title) <= 20) {
            $fullName = trim($title . ' ' . $fullName);
        }

        // Fallback to email if no name found
        if (empty($fullName)) {
            $fullName = $this->findFieldValue($userdata, ['email']) ?? 'Subscriber';
        }

        return $fullName;
    }

    /**
     * Extract first address line from user data
     */
    private function extractAddressLine1($userdata)
    {
        return $this->findFieldValue($userdata, ['address', 'address1', 'street', 'street_address', 'Strasse', 'Straße']) ?? '';
    }

    /**
     * Extract postal code from user data
     */
    private function extractPostalCode($userdata)
    {
        return $this->findFieldValue($userdata, ['zipcode', 'zip_code', 'postal_code', 'postcode', 'Postleitzahl', 'PLZ']) ?? '';
    }

    /**
     * Extract city from user data
     */
    private function extractCity($userdata)
    {
        return $this->findFieldValue($userdata, ['city', 'town', 'municipality', 'Stadt', 'Ort']) ?? '';
    }

    /**
     * Extract country code from user data
     * Defaults to CH for Switzerland
     */
    private function extractCountry($userdata)
    {
        $country = $this->findFieldValue($userdata, ['country', 'country_code', 'Land']) ?? 'CH';

        // Normalize to uppercase 2-letter code
        return strtoupper(substr($country, 0, 2));
    }

    /**
     * Find a field value from user data by checking multiple field name aliases
     * Performs case-insensitive matching
     * 
     * @param array $userdata The user data array
     * @param array $fieldAliases Array of possible field names to check
     * @return string|null The value if found, null otherwise
     */
    private function findFieldValue($userdata, $fieldAliases)
    {
        if (empty($userdata) || !is_array($userdata)) {
            return null;
        }

        // Create lowercase key map for case-insensitive lookup
        $lowerKeyMap = array_change_key_case($userdata, CASE_LOWER);

        // Check each alias in order of preference
        foreach ($fieldAliases as $alias) {
            $lowerAlias = strtolower($alias);
            if (isset($lowerKeyMap[$lowerAlias]) && !empty($lowerKeyMap[$lowerAlias])) {
                return $lowerKeyMap[$lowerAlias];
            }
        }

        return null;
    }

    /**
     * Check if a field value looks like a system field (ID, hash, etc.)
     * Used to avoid using technical values as names
     */
    private function isSystemField($value)
    {
        // Check if it looks like an ID, UUID, hash, or timestamp
        return preg_match('/^[\da-f-]{8,}$|^\d{4}-\d{2}-\d{2}|^\d{10,}$/', $value) === 1;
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
     * 
     * Supports three reference types:
     * - QRR: QR Reference (27 digits, auto-generated from QR IBAN)
     * - SCOR: Structured Creditor Reference (ISO 11649, must use RfCreditorReferenceGenerator)
     * - NON: No reference number
     */
    private function createPaymentReference($params, $userdata)
    {
        // Default to no reference if not specified
        $referenceType = strtoupper($params['reference_type'] ?? 'NON');

        // If a reference is explicitly provided, use it
        if (!empty($params['reference'])) {
            if ($referenceType === 'QRR') {
                // QR References must be exactly 27 digits
                $reference = preg_replace('/\D/', '', $params['reference']);
                if (strlen($reference) === 27) {
                    return PaymentReference::create(PaymentReference::TYPE_QR, $reference);
                } else {
                    return PaymentReference::create(PaymentReference::TYPE_NON);
                }
            } elseif ($referenceType === 'SCOR') {
                // SCOR references must be generated using RfCreditorReferenceGenerator
                try {
                    $reference = RfCreditorReferenceGenerator::generate($params['reference']);
                    return PaymentReference::create(PaymentReference::TYPE_SCOR, $reference);
                } catch (\Exception $e) {
                    return PaymentReference::create(PaymentReference::TYPE_NON);
                }
            }
        }

        // Auto-generate SCOR reference from user ID if configured and no explicit reference provided
        if ($referenceType === 'SCOR' && !empty($userdata['id'])) {
            try {
                // Use subscriber ID as the reference data
                $reference = RfCreditorReferenceGenerator::generate((string)$userdata['id']);
                return PaymentReference::create(PaymentReference::TYPE_SCOR, $reference);
            } catch (\Exception $e) {
                return PaymentReference::create(PaymentReference::TYPE_NON);
            }
        }

        // Default to no reference
        return PaymentReference::create(PaymentReference::TYPE_NON);
    }

    /**
     * Generate image from QR bill
     * 
     * @param QrBill $qrBill The QR bill object
     * @param array $params QR bill parameters
     * @param bool $isHtml Whether to generate HTML or plain text output
     * @return string Generated output
     */
    private function generateImage($qrBill, $params, $isHtml = true)
    {
        try {
            // Check if QR bill is valid before trying to generate output
            if (!$qrBill->isValid()) {
                $violations = $qrBill->getViolations();
                $violationMessages = [];
                foreach ($violations as $violation) {
                    $violationMessages[] = $violation->getMessage();
                }
                throw new \Exception('QR Bill validation failed: ' . implode('; ', $violationMessages));
            }

            // For text-only output, return a simple text representation
            if (!$isHtml) {
                return $this->generateTextOutput($qrBill, $params);
            }

            // Generate HTML output for the QR bill
            $htmlOutput = new HtmlOutput($qrBill, 'en');

            $paymentPart = $htmlOutput->getPaymentPart();

            // Convert payment part to string if it's an object
            if (is_object($paymentPart)) {
                $html = (string)$paymentPart;
            } else {
                $html = $paymentPart;
            }

            if (empty($html)) {
                throw new \Exception('Failed to generate HTML output from QR bill');
            }

            $result = '<div style="margin: 20px 0;">' . $html . '</div>';
            return $result;
        } catch (\Exception $e) {
            error_log('[QRInvoicePlugin] Error generating QR bill image: ' . $e->getMessage());
            return '<p style="color: red;">Error generating QR bill image: ' . htmlspecialchars($e->getMessage()) . '</p>';
        } catch (\Throwable $e) {
            error_log('[QRInvoicePlugin] Fatal error generating QR bill image: ' . $e->getMessage());
            return '<p style="color: red;">Fatal error generating QR bill image: ' . htmlspecialchars($e->getMessage()) . '</p>';
        }
    }

    /**
     * Generate plain text output for QR bill (for text-only emails)
     * 
     * @param QrBill $qrBill The QR bill object
     * @param array $params QR bill parameters
     * @return string Plain text representation
     */
    private function generateTextOutput($qrBill, $params)
    {
        $output = "\n" . str_repeat('=', 60) . "\n";
        $output .= "PAYMENT SLIP\n";
        $output .= str_repeat('=', 60) . "\n\n";
        
        // Creditor information
        $output .= "Pay to:\n";
        $output .= $this->config['creditor_name'] . "\n";
        $output .= $this->config['creditor_address_line1'];
        if (!empty($this->config['creditor_address_line2'])) {
            $output .= ', ' . $this->config['creditor_address_line2'];
        }
        $output .= "\n";
        $output .= $this->config['creditor_postal_code'] . ' ' . $this->config['creditor_city'] . "\n";
        $output .= $this->config['creditor_country'] . "\n\n";
        
        // Account
        $output .= "Account: " . $this->config['qr_iban'] . "\n\n";
        
        // Amount
        $paymentInfo = $qrBill->getPaymentAmountInformation();
        if ($paymentInfo && $paymentInfo->getAmount()) {
            $output .= "Amount: " . number_format($paymentInfo->getAmount(), 2) . " " . $paymentInfo->getCurrency() . "\n\n";
        } else {
            $output .= "Amount: (to be determined)\n\n";
        }
        
        // Payment reference
        $reference = $qrBill->getPaymentReference();
        if ($reference && $reference->getReference()) {
            $output .= "Reference: " . $reference->getReference() . "\n\n";
        }
        
        // Additional information
        $additionalInfo = $qrBill->getAdditionalInformation();
        if ($additionalInfo && $additionalInfo->getMessage()) {
            $output .= "Message: " . $additionalInfo->getMessage() . "\n\n";
        }
        
        // Debtor information
        $debtor = $qrBill->getUltimateDebtor();
        if ($debtor) {
            $output .= "Debtor:\n";
            $output .= $debtor->getName() . "\n";
            if ($debtor->getStreet()) {
                $output .= trim($debtor->getStreet() . ' ' . $debtor->getBuildingNumber()) . "\n";
            }
            $output .= $debtor->getPostalCode() . ' ' . $debtor->getCity() . "\n";
            $output .= $debtor->getCountry() . "\n\n";
        }
        
        $output .= str_repeat('=', 60) . "\n";
        $output .= "Note: QR code is available in the HTML version of this email\n";
        $output .= str_repeat('=', 60) . "\n\n";
        
        return $output;
    }

    /**
     * Validate QR bill parameters
     * 
     * Shortcode format:
     * [QRBILL amount="100.00" currency="CHF" message="Invoice details" reference="ABC123" reference_type="SCOR"]
     * 
     * Parameters:
     * - amount: Static amount in CHF/EUR (required if amount_field not set)
     * - amount_field: User data field name to use for amount (alternative to amount)
     * - currency: CHF or EUR (default: CHF)
     * - message: Additional information/invoice details (optional)
     * - reference: Explicit payment reference (optional)
     * - reference_type: QRR, SCOR, or NON (default: NON if no reference provided)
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
        if (
            !empty($params['reference_type']) &&
            !in_array(strtoupper($params['reference_type']), ['QRR', 'SCOR', 'NON'])
        ) {
            $errors[] = 'Reference type must be QRR, SCOR, or NON';
        }

        return $errors;
    }
}
