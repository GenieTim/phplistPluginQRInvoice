# Installation Instructions for QR Invoice Plugin

## Quick Start

1. **Extract Plugin**
   ```bash
   cd /path/to/phplist/admin/plugins/
   # Extract the QRInvoicePlugin folder here
   ```

2. **Install Dependencies**
   ```bash
   cd QRInvoicePlugin
   composer install
   ```

3. **Enable in phpList**
   - Login to phpList admin
   - Go to System → Manage Plugins
   - Enable "QR Invoice Plugin"
   - Click "Configure"

4. **Configure Settings**
   - Set your QR-IBAN
   - Enter creditor information
   - Save configuration

5. **Test in Email**
   ```
   [QRBILL amount="10.00" message="Test invoice"]
   ```

## System Requirements

- PHP 7.4+
- phpList 3.6.0+
- Composer
- Swiss QR-IBAN

## File Permissions

Ensure these directories are writable by the web server:
- `plugins/QRInvoicePlugin/vendor/` (for Composer)
- `plugins/QRInvoicePlugin/temp/` (if created for image generation)

## Verification

After installation, check:
1. Plugin appears in phpList plugin list
2. Configuration page loads without errors
3. Test shortcode shows preview in message composer
4. Dependencies installed in vendor/ folder

## Troubleshooting

**Composer not found:**
```bash
# Install Composer globally
curl -sS https://getcomposer.org/installer | php
mv composer.phar /usr/local/bin/composer
```

**Permission errors:**
```bash
# Fix permissions
chown -R www-data:www-data plugins/QRInvoicePlugin/
chmod -R 755 plugins/QRInvoicePlugin/
```
