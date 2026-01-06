<?php

/**
 * QR Invoice Plugin Test Script
 * 
 * Run this script to test the plugin functionality outside of phpList
 * Usage: php test.php
 */

// Simulate phpList environment
define('PHPLISTINIT', true);

// Mock phpList functions
function getConfig($key) {
    $testConfig = [
        'qrinvoice_qr_iban' => 'CH4431999123000889012',
        'qrinvoice_creditor_name' => 'Test Company AG',
        'qrinvoice_creditor_address_line1' => 'Musterstrasse 1',
        'qrinvoice_creditor_postal_code' => '8000',
        'qrinvoice_creditor_city' => 'Zürich',
        'qrinvoice_creditor_country' => 'CH',
        'qrinvoice_default_currency' => 'CHF'
    ];
    
    return $testConfig[$key] ?? '';
}

// Load composer autoloader
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
    echo "✅ Composer dependencies loaded\n";
} else {
    echo "❌ Composer dependencies not found. Run 'composer install'\n";
    exit(1);
}

// Load plugin classes
require_once __DIR__ . '/QRInvoicePlugin.php';
require_once __DIR__ . '/lib/QRBillGenerator.php';
require_once __DIR__ . '/lib/QRBillProcessor.php';

echo "QR Invoice Plugin Test Script\n";
echo "=============================\n\n";

// Test 1: Plugin initialization
echo "Test 1: Plugin Initialization\n";
try {
    $plugin = new QRInvoicePlugin();
    echo "✅ Plugin initialized successfully\n";
} catch (Exception $e) {
    echo "❌ Plugin initialization failed: " . $e->getMessage() . "\n";
    exit(1);
}

// Test 2: Configuration loading
echo "\nTest 2: Configuration Loading\n";
$config = $plugin->getConfig();
$requiredKeys = ['qr_iban', 'creditor_name', 'creditor_city'];
foreach ($requiredKeys as $key) {
    if (!empty($config[$key]['value'])) {
        echo "✅ {$key}: " . $config[$key]['value'] . "\n";
    } else {
        echo "❌ Missing configuration: {$key}\n";
    }
}

// Test 3: QR Bill Generator
echo "\nTest 3: QR Bill Generator\n";
try {
    $generator = new QRInvoicePlugin\QRBillGenerator($plugin);
    echo "✅ QR Bill Generator initialized\n";
    
    // Test parameter validation
    $testParams = [
        'amount' => '100.00',
        'currency' => 'CHF',
        'message' => 'Test invoice'
    ];
    
    $errors = $generator->validateParameters($testParams);
    if (empty($errors)) {
        echo "✅ Parameter validation passed\n";
    } else {
        echo "❌ Parameter validation errors: " . implode(', ', $errors) . "\n";
    }
    
} catch (Exception $e) {
    echo "❌ QR Bill Generator error: " . $e->getMessage() . "\n";
}

// Test 4: Shortcode Processing
echo "\nTest 4: Shortcode Processing\n";
try {
        $processor = new QRInvoicePlugin\QRBillProcessor($plugin);
    echo "✅ QR Bill Processor initialized\n";
    
    $testContent = 'Invoice: [QRBILL amount="50.00" message="Test payment"]';
    $shortcodes = $processor->extractShortcodes($testContent);
    
    if (!empty($shortcodes)) {
        echo "✅ Shortcode extracted successfully\n";
        echo "   Parameters: " . json_encode($shortcodes[0]['params']) . "\n";
    } else {
        echo "❌ No shortcodes found\n";
    }
    
} catch (Exception $e) {
    echo "❌ Shortcode processing error: " . $e->getMessage() . "\n";
}

// Test 5: Sample QR Bill Generation (if dependencies are available)
echo "\nTest 5: QR Bill Generation\n";
if (class_exists('Sprain\SwissQrBill\QrBill')) {
    try {
        $testUserData = [
            'name' => 'Max Mustermann',
            'address' => 'Teststrasse 123',
            'zipcode' => '3000',
            'city' => 'Bern',
            'country' => 'CH'
        ];
        
        $testParams = [
            'amount' => '75.50',
            'currency' => 'CHF',
            'message' => 'Test QR Bill'
        ];
        
        $generator = new QRInvoicePlugin\QRBillGenerator($plugin);
        $result = $generator->generateQRBill($testParams, $testUserData);
        
        if (strpos($result, 'Error') === false) {
            echo "✅ QR Bill generated successfully\n";
            echo "   Output length: " . strlen($result) . " characters\n";
        } else {
            echo "❌ QR Bill generation failed\n";
            echo "   Error: " . strip_tags($result) . "\n";
        }
        
    } catch (Exception $e) {
        echo "❌ QR Bill generation error: " . $e->getMessage() . "\n";
    }
} else {
    echo "⚠️  Swiss QR Bill library not available (run composer install)\n";
}

echo "\n=============================\n";
echo "Test completed!\n";

// Additional info
echo "\nNext Steps:\n";
echo "1. Install in phpList plugins directory\n";
echo "2. Run 'composer install' if not done\n";
echo "3. Enable plugin in phpList admin\n";
echo "4. Configure creditor settings\n";
echo "5. Test with [QRBILL amount=\"10.00\"] in email\n";
