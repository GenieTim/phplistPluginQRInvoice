# Changelog

## Unreleased

- Support sprain/swiss-qr-bill 5 in addition to version 4
- Use structured addresses in the QR code; combined addresses are no longer allowed since November 2025
- Leave the debtor blank if the subscriber has no postal code or city, instead of failing

## Version 1.0.0 (2025-10-12)

### Initial Release
- ✨ Swiss QR bill generation using sprain/swiss-qr-bill library
- ⚙️ Admin configuration interface for creditor settings
- 🏷️ Shortcode system `[QRBILL]` with flexible parameters
- 👤 Automatic debtor extraction from subscriber data
- 💰 Support for static and dynamic amounts
- 🔍 Message preview functionality
- ✅ Built-in parameter validation
- 📧 Integration with phpList message processing hooks
- 📋 Support for CHF and EUR currencies
- 🔗 Reference generation (QRR/SCOR/NON types)
- 📝 Comprehensive documentation and examples

### Features
- Dynamic amount from subscriber attributes
- Configurable creditor information
- Multi-language support ready
- Admin interface with validation
- Error handling and logging
- Placeholder generation for previews

### Technical Details
- PHP 7.4+ compatibility
- PSR-4 autoloading
- Composer dependency management
- phpList 3.6.0+ plugin architecture
- Modular class structure
