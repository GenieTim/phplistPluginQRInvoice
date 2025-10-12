<?php

/**
 * QR Invoice Plugin Admin Configuration Page
 */

defined('PHPLISTINIT') || die;

// Load plugin
$plugin = $GLOBALS['plugins']['QRInvoicePlugin'];

// Handle form submission
if (isset($_POST['save']) && $_POST['save']) {
    $configs = $plugin->getConfig();
    $updated = 0;
    
    foreach ($configs as $key => $config) {
        $config_key = 'qrinvoice_' . $key;
        $value = $_POST[$key] ?? '';
        
        if ($config['required'] && empty($value)) {
            $error = "Error: {$config['description']} is required";
            continue;
        }
        
        // Use phpList's configuration system
        if (function_exists('SaveConfig')) {
            SaveConfig($config_key, $value, 0, 1);
        } else {
            // Fallback for older phpList versions
            $GLOBALS['config'][$config_key] = $value;
        }
        $updated++;
    }
    
    if ($updated > 0) {
        $message = "Configuration saved successfully!";
    }
}

// Get current configurations
$configs = $plugin->getConfig();

?>

<div class="panel">
    <div class="header">
        <h1>QR Invoice Plugin Configuration</h1>
    </div>
    <div class="content">
        
        <?php if (isset($message)): ?>
            <div class="success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="post" action="">
            <table class="qrinvoiceConfig">
                <tr>
                    <td colspan="2">
                        <h3>Creditor Information</h3>
                        <p>Configure the creditor information that will appear on all QR bills.</p>
                    </td>
                </tr>
                
                <?php foreach ($configs as $key => $config): ?>
                <tr>
                    <td class="detail">
                        <label for="<?php echo $key; ?>">
                            <?php echo $config['description']; ?>
                            <?php if ($config['required']): ?>
                                <span style="color: red;">*</span>
                            <?php endif; ?>
                        </label>
                    </td>
                    <td class="detail">
                        <?php if ($config['type'] === 'select'): ?>
                            <select name="<?php echo $key; ?>" id="<?php echo $key; ?>" 
                                    <?php echo $config['required'] ? 'required' : ''; ?>>
                                <?php foreach ($config['options'] as $opt_key => $opt_value): ?>
                                    <option value="<?php echo $opt_key; ?>" 
                                            <?php echo ($config['value'] === $opt_key) ? 'selected' : ''; ?>>
                                        <?php echo $opt_value; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php else: ?>
                            <input type="text" name="<?php echo $key; ?>" id="<?php echo $key; ?>" 
                                   value="<?php echo htmlspecialchars($config['value']); ?>"
                                   <?php echo $config['required'] ? 'required' : ''; ?>
                                   style="width: 300px;" />
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                
                <tr>
                    <td colspan="2">
                        <h3>Usage Instructions</h3>
                        <div style="background: #f5f5f5; padding: 15px; border-radius: 5px; margin: 10px 0;">
                            <p><strong>Use the following shortcode in your email content:</strong></p>
                            <code>[QRBILL amount="100.00"]</code> - Static amount<br>
                            <code>[QRBILL amount_field="custom_amount"]</code> - Dynamic amount from subscriber attribute<br><br>
                            
                            <p><strong>Available parameters:</strong></p>
                            <ul>
                                <li><code>amount</code> - Static amount (required if amount_field not specified)</li>
                                <li><code>amount_field</code> - Subscriber attribute for dynamic amount</li>
                                <li><code>currency</code> - Currency (CHF/EUR, defaults to setting above)</li>
                                <li><code>reference_type</code> - Reference type (QRR/SCOR/NON, defaults to SCOR)</li>
                                <li><code>message</code> - Additional information text</li>
                                <li><code>reference</code> - Custom reference number</li>
                            </ul>
                        </div>
                    </td>
                </tr>
                
                <tr>
                    <td colspan="2">
                        <input type="hidden" name="save" value="1" />
                        <input type="submit" value="Save Configuration" class="submit" />
                    </td>
                </tr>
            </table>
        </form>
        
        <?php if (!file_exists(dirname(__FILE__) . '/vendor/autoload.php')): ?>
        <div style="background: #ffeeee; border: 1px solid #ff0000; padding: 15px; margin: 20px 0; border-radius: 5px;">
            <h3 style="color: #cc0000;">Dependencies Missing</h3>
            <p>The required Swiss QR Bill library is not installed. Please run the following command in the plugin directory:</p>
            <code style="display: block; background: #000; color: #fff; padding: 10px; margin: 10px 0;">
                composer install
            </code>
        </div>
        <?php endif; ?>
        
    </div>
</div>

<style>
.qrinvoiceConfig {
    width: 100%;
}

.qrinvoiceConfig td.detail {
    padding: 8px;
    vertical-align: top;
}

.qrinvoiceConfig label {
    font-weight: bold;
}

.success {
    background: #d4edda;
    color: #155724;
    padding: 10px;
    border: 1px solid #c3e6cb;
    border-radius: 4px;
    margin: 10px 0;
}

.error {
    background: #f8d7da;
    color: #721c24;
    padding: 10px;
    border: 1px solid #f5c6cb;
    border-radius: 4px;
    margin: 10px 0;
}
</style>
