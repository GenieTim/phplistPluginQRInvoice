<?php

/**
 * Admin interface enhancements for QR Invoice Plugin
 */

defined('PHPLISTINIT') || die;

class QRInvoiceAdmin
{
    private $plugin;
    
    public function __construct($plugin)
    {
        $this->plugin = $plugin;
    }
    
    /**
     * Add JavaScript for message editor integration
     */
    public function addEditorEnhancements()
    {
        ?>
        <script type="text/javascript">
        // QR Invoice Plugin - Editor Enhancements
        (function() {
            // Add QR Bill button to editor toolbar if available
            if (typeof tinymce !== 'undefined') {
                tinymce.on('AddEditor', function(e) {
                    var editor = e.editor;
                    
                    editor.addButton('qrbill', {
                        text: 'QR Bill',
                        icon: false,
                        onclick: function() {
                            var amount = prompt('Enter amount (or leave empty for dynamic):');
                            var amountField = '';
                            
                            if (!amount) {
                                amountField = prompt('Enter subscriber field name for amount:') || 'amount';
                            }
                            
                            var shortcode = '[QRBILL';
                            if (amount) {
                                shortcode += ' amount="' + amount + '"';
                            } else if (amountField) {
                                shortcode += ' amount_field="' + amountField + '"';
                            }
                            shortcode += ']';
                            
                            editor.insertContent(shortcode);
                        }
                    });
                    
                    // Add to toolbar
                    if (editor.settings.toolbar) {
                        editor.settings.toolbar += ' | qrbill';
                    }
                });
            }
            
            // Add helper text to message compose area
            function addHelperText() {
                var composeArea = document.querySelector('#compose') || document.querySelector('.compose');
                if (composeArea && !document.querySelector('#qrbill-helper')) {
                    var helper = document.createElement('div');
                    helper.id = 'qrbill-helper';
                    helper.style.cssText = 'background: #e7f3ff; border: 1px solid #b3d9ff; padding: 10px; margin: 10px 0; border-radius: 5px;';
                    helper.innerHTML = '<strong>QR Bill Shortcodes:</strong><br>' +
                        '<code>[QRBILL amount="100.00"]</code> - Static amount<br>' +
                        '<code>[QRBILL amount_field="invoice_amount"]</code> - Dynamic amount from subscriber data<br>' +
                        '<small>Additional parameters: currency, reference_type, message, reference</small>';
                    
                    composeArea.parentNode.insertBefore(helper, composeArea);
                }
            }
            
            // Add helper text when DOM is ready
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', addHelperText);
            } else {
                addHelperText();
            }
        })();
        </script>
        
        <style>
        .qrbill-preview {
            border: 2px dashed #ccc;
            padding: 15px;
            margin: 10px 0;
            background: #f9f9f9;
            font-family: monospace;
            max-width: 400px;
        }
        </style>
        <?php
    }
    
    /**
     * Add validation warnings for messages with QR bill shortcodes
     */
    public function validateMessage($messageId, $content)
    {
        require_once dirname(__FILE__) . '/QRBillProcessor.php';
        $processor = new QRBillProcessor($this->plugin);
        
        $errors = $processor->validateContent($content);
        
        if (!empty($errors)) {
            ?>
            <div class="error">
                <h3>QR Bill Validation Errors:</h3>
                <?php foreach ($errors as $shortcode => $shortcodeErrors): ?>
                    <p><strong><?php echo htmlspecialchars($shortcode); ?>:</strong></p>
                    <ul>
                        <?php foreach ($shortcodeErrors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endforeach; ?>
            </div>
            <?php
        }
        
        // Show preview if shortcodes are valid
        $shortcodes = $processor->extractShortcodes($content);
        if (!empty($shortcodes) && empty($errors)) {
            ?>
            <div class="info">
                <h3>QR Bill Preview:</h3>
                <p>The following QR bills will be included in this message:</p>
                <?php foreach ($shortcodes as $index => $shortcode): ?>
                    <div class="qrbill-preview">
                        <strong>QR Bill <?php echo $index + 1; ?>:</strong><br>
                        <?php foreach ($shortcode['params'] as $key => $value): ?>
                            <?php echo htmlspecialchars($key); ?>: <?php echo htmlspecialchars($value); ?><br>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php
        }
    }
}
