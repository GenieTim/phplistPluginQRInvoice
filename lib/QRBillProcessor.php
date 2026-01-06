<?php

/**
 * QR Bill Message Processor
 * 
 * Handles parsing and processing of QR bill shortcodes in phpList messages
 */

namespace QRInvoicePlugin;

class QRBillProcessor
{
    private $plugin;
    private $generator;

    public function __construct($plugin)
    {
        $this->plugin = $plugin;

        // Load QR Bill Generator
        if (class_exists(QRBillGenerator::class)) {
            $this->generator = new QRBillGenerator($plugin);
        } else {
            error_log('[QRInvoicePlugin] QRBillGenerator class not found.');
        }
    }

    /**
     * Process message for sending (replace shortcodes with actual QR bills)
     */
    public function processMessage($messagedata, $destination, $userdata)
    {
        if (!$this->generator) {
            return $messagedata;
        }

        // Process both HTML and text content
        if (isset($messagedata['content'])) {
            $messagedata['content'] = $this->parseQRBillShortcodes(
                $messagedata['content'],
                $userdata,
                true
            );
        }

        if (isset($messagedata['textcontent'])) {
            $messagedata['textcontent'] = $this->parseQRBillShortcodes(
                $messagedata['textcontent'],
                $userdata,
                false
            );
        }

        return $messagedata;
    }

    /**
     * Parse message for preview (show placeholder or actual QR bills)
     */
    public function parseMessage($content, $destination = '', $userdata = [])
    {
        if (!$this->generator) {
            return $content;
        }

        return $this->parseQRBillShortcodes($content, $userdata, true, true);
    }

    /**
     * Parse and replace QR bill shortcodes
     * 
     * @param string $content Message content
     * @param array $userdata User/subscriber data
     * @param bool $isHtml Whether content is HTML
     * @param bool $isPreview Whether this is for preview (show placeholders)
     * @return string Processed content
     */
    private function parseQRBillShortcodes($content, $userdata = [], $isHtml = true, $isPreview = false)
    {
        // Fetch user attributes if we have a user ID
        if (!empty($userdata['id'])) {
            $userId = intval($userdata['id']);

            // Query user attributes from phplist tables
            $attributeQuery = sprintf(
                'SELECT ua.attributeid, a.name, ua.value 
                 FROM %s ua 
                 JOIN %s a ON ua.attributeid = a.id 
                 WHERE ua.userid = %d',
                $GLOBALS['tables']['user_attribute'],
                $GLOBALS['tables']['attribute'],
                $userId
            );

            $result = Sql_Query($attributeQuery);
            if ($result) {
                while ($row = Sql_Fetch_Assoc($result)) {
                    $userdata[$row['name']] = $row['value'];
                }
            }
        }

        // Pattern to match [QRBILL] shortcodes with parameters
        $pattern = '/\[QRBILL([^\]]*)\]/i';

        return preg_replace_callback($pattern, function ($matches) use ($userdata, $isHtml, $isPreview) {

            // Parse shortcode parameters
            $params = $this->parseShortcodeParams($matches[1]);

            // Validate parameters
            $errors = $this->generator->validateParameters($params);
            if (!empty($errors)) {
                $errorMsg = 'QR Bill Error: ' . implode(', ', $errors);
                return $isHtml ? '<p style="color: red;">' . htmlspecialchars($errorMsg) . '</p>' : $errorMsg;
            }

            // For preview, show a placeholder; for actual sending, generate QR bill
            if ($isPreview && empty($userdata)) {
                return $this->generatePlaceholder($params, $isHtml);
            }

            // Generate actual QR bill for sending
            return $this->generator->generateQRBill($params, $userdata, $isHtml);
        }, $content);
    }

    /**
     * Parse shortcode parameters from attribute string
     * 
     * @param string $paramString Parameter string like 'amount="100" currency="CHF"'
     * @return array Parsed parameters
     */
    private function parseShortcodeParams($paramString)
    {
        $params = [];

        // Match key="value" or key='value' patterns
        preg_match_all('/(\w+)=["\']([^"\']*)["\']/', $paramString, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $params[strtolower($match[1])] = $match[2];
        }

        // Also match key=value patterns (without quotes)
        preg_match_all('/(\w+)=([^\s]+)/', $paramString, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $key = strtolower($match[1]);
            $value = $match[2];

            // Remove quotes if present
            $value = trim($value, '"\'');

            // Don't overwrite already parsed quoted values
            if (!isset($params[$key])) {
                $params[$key] = $value;
            }
        }

        return $params;
    }

    /**
     * Generate placeholder for preview
     */
    private function generatePlaceholder($params, $isHtml = true)
    {
        $amount = $params['amount'] ?? $params['amount_field'] ?? 'Dynamic';
        $currency = $params['currency'] ?? 'CHF';
        $message = $params['message'] ?? '';

        $placeholderText = "QR Bill Preview\n";
        $placeholderText .= "Amount: {$amount} {$currency}\n";
        if ($message) {
            $placeholderText .= "Message: {$message}\n";
        }
        $placeholderText .= "(QR bill will be generated for each recipient)";

        if ($isHtml) {
            return '<div style="border: 2px dashed #ccc; padding: 20px; margin: 10px 0; background: #f9f9f9; font-family: monospace; white-space: pre-line;">'
                . htmlspecialchars($placeholderText) . '</div>';
        }

        return "\n--- " . $placeholderText . " ---\n";
    }

    /**
     * Get all QR bill shortcodes from content (for analysis)
     */
    public function extractShortcodes($content)
    {
        $pattern = '/\[QRBILL([^\]]*)\]/i';
        $shortcodes = [];

        preg_match_all($pattern, $content, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $params = $this->parseShortcodeParams($match[1]);
            $shortcodes[] = [
                'full_match' => $match[0],
                'params' => $params,
                'errors' => $this->generator ? $this->generator->validateParameters($params) : []
            ];
        }

        return $shortcodes;
    }

    /**
     * Check if content contains QR bill shortcodes
     */
    public function hasQRBillShortcodes($content)
    {
        return preg_match('/\[QRBILL[^\]]*\]/i', $content) > 0;
    }

    /**
     * Validate all QR bill shortcodes in content
     */
    public function validateContent($content)
    {
        $shortcodes = $this->extractShortcodes($content);
        $allErrors = [];

        foreach ($shortcodes as $index => $shortcode) {
            if (!empty($shortcode['errors'])) {
                $allErrors["Shortcode " . ($index + 1)] = $shortcode['errors'];
            }
        }

        return $allErrors;
    }
}
