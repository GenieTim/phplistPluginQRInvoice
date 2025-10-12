# QR Invoice Plugin for phpList

- [QR Invoice Plugin for phpList](#qr-invoice-plugin-for-phplist)
  - [Description](#description)
  - [Requirements](#requirements)
  - [Features](#features)
  - [Installation](#installation)
    - [Step 1: Download and Extract](#step-1-download-and-extract)
    - [Step 2: Install Dependencies](#step-2-install-dependencies)
    - [Step 3: Enable Plugin](#step-3-enable-plugin)
    - [Step 4: Configure Plugin](#step-4-configure-plugin)
  - [Configuration](#configuration)
    - [Required Settings](#required-settings)
    - [Optional Settings](#optional-settings)
  - [Usage](#usage)
    - [Basic Shortcode Syntax](#basic-shortcode-syntax)
    - [Dynamic Amount from Subscriber Data](#dynamic-amount-from-subscriber-data)
    - [Advanced Usage with All Parameters](#advanced-usage-with-all-parameters)
    - [Shortcode Parameters](#shortcode-parameters)
    - [Parameter Rules](#parameter-rules)
  - [Subscriber Data Mapping](#subscriber-data-mapping)
  - [Examples](#examples)
    - [Example 1: Monthly Subscription](#example-1-monthly-subscription)
    - [Example 2: Dynamic Invoice Amount](#example-2-dynamic-invoice-amount)
    - [Example 3: Event Registration](#example-3-event-registration)
  - [Troubleshooting](#troubleshooting)
    - [Common Issues](#common-issues)
    - [Debug Mode](#debug-mode)
  - [File Structure](#file-structure)
  - [Contributing](#contributing)
  - [Support](#support)
  - [License](#license)


## Description
This plugin enables sending Swiss QR bills in phpList newsletters using shortcodes. 
It integrates with the `sprain/swiss-qr-bill` library to generate compliant QR invoices that can be embedded directly in E-Mails.

## Requirements
- PHP 7.4 or higher
- phpList 3.6.0 or higher
- Composer (for dependency management)
- sprain/swiss-qr-bill library (installed via Composer)

## Features
- 🏦 Generate Swiss-compliant QR bills as embedded images
- ⚙️ Configurable creditor information through admin interface
- 👤 Automatic debtor information extraction from subscriber data
- 💰 Support for both static and dynamic amounts
- 🏷️ Flexible shortcode system with multiple parameters
- 📧 Seamless integration with phpList message processing
- 🔍 Preview functionality in message composer
- ✅ Built-in validation for QR bill parameters

## Installation

### Step 1: Download and Extract
1. Download this plugin and extract it to your phpList plugins directory:
   ```
   /path/to/phplist/admin/plugins/QRInvoicePlugin/
   ```

### Step 2: Install Dependencies
Navigate to the plugin directory and install the required dependencies:
```bash
cd /path/to/phplist/admin/plugins/QRInvoicePlugin/
composer install
```

### Step 3: Enable Plugin
1. Log in to your phpList admin interface
2. Go to "System" > "Manage Plugins"
3. Find "QR Invoice Plugin" and enable it
4. Click on "Configure" to set up the plugin

### Step 4: Configure Plugin
Configure the following required settings:
- **QR-IBAN**: Your Swiss QR-IBAN (format: CH......)
- **Creditor Name**: Your organization/company name
- **Creditor Address**: Complete address information
- **Default Currency**: CHF or EUR

## Configuration

Access the plugin configuration through:
**phpList Admin → System → Manage Plugins → QR Invoice Plugin → Configure**

### Required Settings
- **QR-IBAN**: Swiss QR-IBAN for receiving payments
- **Creditor Name**: Name of the creditor (your organization)
- **Creditor Address Line 1**: Street and number
- **Creditor Postal Code**: Swiss postal code
- **Creditor City**: City name
- **Creditor Country**: Country code (default: CH)

### Optional Settings
- **Creditor Address Line 2**: Additional address information
- **Default Currency**: CHF (default) or EUR

## Usage

### Basic Shortcode Syntax
Use the `[QRBILL]` shortcode in your email content:

```
[QRBILL amount="100.00"]
```

### Dynamic Amount from Subscriber Data
```
[QRBILL amount_field="invoice_amount"]
```

### Advanced Usage with All Parameters
```
[QRBILL 
  amount="250.50" 
  currency="CHF" 
  reference_type="SCOR" 
  message="Invoice for consulting services" 
  reference="RF12345678"]
```

### Shortcode Parameters

| Parameter | Type | Description | Example |
|-----------|------|-------------|---------|
| `amount` | Decimal | Static amount for the invoice | `amount="100.00"` |
| `amount_field` | String | Subscriber attribute containing the amount | `amount_field="custom_amount"` |
| `currency` | String | Currency code (CHF/EUR) | `currency="CHF"` |
| `reference_type` | String | Reference type (QRR/SCOR/NON) | `reference_type="SCOR"` |
| `message` | String | Additional information text | `message="Invoice #12345"` |
| `reference` | String | Custom reference number | `reference="RF12345678"` |

### Parameter Rules
- Either `amount` OR `amount_field` is required
- If `amount_field` is used, the subscriber must have that attribute
- `currency` defaults to plugin configuration if not specified
- `reference_type` defaults to "SCOR" if not specified
- `reference` is auto-generated if not provided

## Subscriber Data Mapping

The plugin automatically extracts debtor information from subscriber data:

| QR Bill Field | Subscriber Fields (in order of preference) |
|---------------|-------------------------------------------|
| Name | `name`, `firstname lastname`, `email` |
| Address Line 1 | `address`, `address1` |
| Postal Code | `zipcode`, `postal_code` |
| City | `city` |
| Country | `country` (defaults to "CH") |

## Examples

### Example 1: Monthly Subscription
```
Dear [FIRSTNAME],

Your monthly subscription fee:
[QRBILL amount="29.90" message="Monthly subscription - [EMAIL]"]

Thank you for your business!
```

### Example 2: Dynamic Invoice Amount
```
Invoice for your recent order:

[QRBILL amount_field="order_total" reference_type="SCOR" message="Order #[ORDER_ID]"]

Please pay within 30 days.
```

### Example 3: Event Registration
```
Complete your event registration:

[QRBILL 
  amount_field="registration_fee" 
  currency="CHF" 
  message="Event Registration - [FIRSTNAME] [LASTNAME]"
  reference_type="SCOR"]
```

## Troubleshooting

### Common Issues

**"Dependencies Missing" Error**
- Run `composer install` in the plugin directory
- Ensure PHP has write permissions to create vendor folder

**"QR-IBAN Required" Error**
- Configure the plugin in phpList admin interface
- Ensure QR-IBAN format is correct (starts with CH)

**QR Bill Not Showing**
- Check that subscriber has required address data
- Verify shortcode syntax is correct
- Check phpList error logs for detailed messages

**Invalid Amount Error**
- Ensure amount is numeric (use dot as decimal separator)
- Check that amount_field exists in subscriber data

### Debug Mode
To enable detailed error logging, add this to your phpList config:
```php
$GLOBALS['debug'] = 1;
```

## File Structure
```
QRInvoicePlugin/
├── QRInvoicePlugin.php      # Main plugin class
├── plugin.php               # Plugin registration
├── info.php                 # Plugin information
├── config.php               # Admin configuration interface
├── composer.json            # Dependencies
├── README.md                # This file
├── lib/
│   ├── QRBillGenerator.php  # QR bill generation logic
│   ├── QRBillProcessor.php  # Shortcode processing
│   └── QRInvoiceAdmin.php   # Admin interface helpers
└── vendor/                  # Composer dependencies (after install)
```

## Contributing
1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Add tests if applicable
5. Submit a pull request

## Support
For support and bug reports, please contact the author or create an issue in the project repository.

## License
This plugin is licensed under the MIT license.
