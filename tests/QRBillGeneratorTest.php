<?php

namespace QRInvoicePlugin\Tests;

use PHPUnit\Framework\TestCase;
use QRInvoicePlugin\QRBillGenerator;
use QRInvoicePlugin\QRBillProcessor;

/**
 * Generates real QR bills through sprain/swiss-qr-bill.
 */
class QRBillGeneratorTest extends TestCase
{
    // example (QR-)IBANs and references from the Swiss QR bill documentation
    private const QR_IBAN = 'CH4431999123000889012';
    private const IBAN = 'CH9300762011623852957';
    private const QR_REFERENCE = '210000000003139471430009017';

    private const SUBSCRIBER = [
        'Vorname' => 'Maria',
        'Name' => 'Muster',
        'address' => 'Teststrasse 123',
        'zipcode' => '3000',
        'city' => 'Bern',
        'country' => 'CH',
    ];

    protected function setUp(): void
    {
        ini_set('error_log', '/dev/null');
        $this->configure(self::IBAN);
    }

    private function configure(string $iban): void
    {
        $GLOBALS['config'] = [
            'qrinvoice_qr_iban' => $iban,
            'qrinvoice_creditor_name' => 'Test Company AG',
            'qrinvoice_creditor_address_line1' => 'Musterstrasse 1',
            'qrinvoice_creditor_postal_code' => '8000',
            'qrinvoice_creditor_city' => 'Zürich',
            'qrinvoice_creditor_country' => 'CH',
            'qrinvoice_default_currency' => 'CHF',
        ];
    }

    private function generate(array $params, array $userdata = self::SUBSCRIBER, bool $isHtml = true): string
    {
        return (new QRBillGenerator(null))->generateQRBill($params, $userdata, $isHtml);
    }

    public function testHtmlContainsQrCodeAndAllParties(): void
    {
        $html = $this->generate(['amount' => '1075.50', 'message' => 'Invoice 42']);

        $this->assertStringNotContainsString('Error', $html);
        $this->assertStringContainsString('data:image/', $html);
        foreach (
            ['Test Company AG', 'Musterstrasse 1', '8000 Zürich', 'Maria Muster', 'Teststrasse 123',
                '3000 Bern', '1 075.50', 'CHF', 'Invoice 42'] as $expected
        ) {
            $this->assertStringContainsString($expected, $html);
        }
    }

    public function testQrReference(): void
    {
        $this->configure(self::QR_IBAN);
        $text = $this->generate(
            ['amount' => '10', 'reference_type' => 'QRR', 'reference' => self::QR_REFERENCE],
            self::SUBSCRIBER,
            false
        );

        $this->assertStringContainsString('Reference: ' . self::QR_REFERENCE, $text);
    }

    public function testCreditorReferenceIsGeneratedFromSubscriberId(): void
    {
        $text = $this->generate(
            ['amount' => '10', 'reference_type' => 'SCOR'],
            self::SUBSCRIBER + ['id' => '1234'],
            false
        );

        $this->assertMatchesRegularExpression('/Reference: RF\d{2}1234\b/', $text);
    }

    public function testTextOutputContainsAmountAndDebtor(): void
    {
        $text = $this->generate(['amount' => '75.50', 'message' => 'Hello'], self::SUBSCRIBER, false);

        $this->assertStringContainsString('Amount: 75.50 CHF', $text);
        $this->assertStringContainsString("Maria Muster\nTeststrasse 123\n3000 Bern\nCH", $text);
        $this->assertStringContainsString('Message: Hello', $text);
    }

    public function testInvalidBillIsReportedInsteadOfRendered(): void
    {
        $this->configure('CH0000000000000000000');

        $html = $this->generate(['amount' => '10']);

        $this->assertStringContainsString('validation failed', $html);
        $this->assertStringNotContainsString('data:image/', $html);
    }

    public function testShortcodeIsReplacedByBill(): void
    {
        $html = (new QRBillProcessor(null))->parseMessage(
            'Dear customer [QRBILL amount="50.00" message="Test payment"] Thanks',
            '',
            self::SUBSCRIBER
        );

        $this->assertStringStartsWith('Dear customer <div', $html);
        $this->assertStringContainsString('data:image/', $html);
        $this->assertStringContainsString('Test payment', $html);
        $this->assertStringNotContainsString('[QRBILL', $html);
    }

    /**
     * QR bills with combined addresses (type K) are no longer accepted since November 2025.
     */
    public function testAddressesAreStructured(): void
    {
        $this->assertSame(
            ['S', 'Maria Muster', 'Teststrasse', '123', '3000', 'Bern', 'CH'],
            $this->debtorQrData(self::SUBSCRIBER)
        );
        $this->assertSame(
            ['S', 'Maria Muster', 'Rue du 1er Août 12 b, 2e étage', '', '3000', 'Bern', 'CH'],
            $this->debtorQrData(['address' => 'Rue du 1er Août 12 b, 2e étage'] + self::SUBSCRIBER)
        );
        $this->assertSame(
            ['S', 'Maria Muster', '', '', '3000', 'Bern', 'CH'],
            $this->debtorQrData(['address' => ''] + self::SUBSCRIBER)
        );
    }

    public function testIncompleteDebtorAddressStillYieldsABill(): void
    {
        $html = $this->generate(['amount' => '10'], ['city' => ''] + self::SUBSCRIBER);

        $this->assertStringContainsString('data:image/', $html);
        $this->assertStringNotContainsString('Teststrasse', $html);
    }

    private function debtorQrData(array $userdata): array
    {
        $createDebtor = \Closure::bind(
            function (array $userdata) {
                return $this->createDebtorFromUserData($userdata);
            },
            new QRBillGenerator(null),
            QRBillGenerator::class
        );

        return array_map('strval', $createDebtor($userdata)->getQrCodeData());
    }
}
