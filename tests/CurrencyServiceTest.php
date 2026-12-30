<?php

namespace Laxmidhar\DesiCurrency\Tests;

use InvalidArgumentException;
use Laxmidhar\DesiCurrency\Support\CurrencyService;
use PHPUnit\Framework\TestCase;

class CurrencyServiceTest extends TestCase
{
    /** @var CurrencyService */
    private $currency;

    protected function setUp(): void
    {
        $this->currency = new CurrencyService();
    }

    /**
     * Each case is [expected, ...arguments].
     */
    private function assertCases(string $method, array $cases): void
    {
        foreach ($cases as $case) {
            $expected = array_shift($case);

            $this->assertSame($expected, $this->currency->$method(...$case), $method . '(' . json_encode($case) . ')');
        }
    }

    public function testFormatUsesIndianGrouping(): void
    {
        $this->assertCases('format', [
            ['₹0.00', 0],
            ['₹999.00', 999],
            ['₹1,000.00', 1000],
            ['₹1,234.56', 1234.56],
            ['₹12,345.00', 12345],
            ['₹1,23,456.78', 123456.78],
            ['₹12,34,567.00', 1234567],
            ['₹1,23,45,678.90', 12345678.90],
            ['₹1,23,45,67,890.00', 1234567890],
            ['₹1,00,000.00', 99999.999],
            ['1,23,456.78', 123456.78, false],
        ]);
    }

    public function testFormatNegativeAmounts(): void
    {
        $this->assertCases('format', [
            ['-₹5,000.00', -5000],
            ['-5,000.00', -5000, false],
            ['₹0.00', -0.001],
        ]);
    }

    public function testFormatWhole(): void
    {
        $this->assertCases('formatWhole', [
            ['₹1,23,457', 123456.78],
            ['₹1,235', 1234.50],
            ['₹10,00,000', 1000000],
            ['1,235', 1234.56, false],
            ['-₹1,00,000', -100000],
            ['₹0', -0.4],
        ]);
    }

    public function testFormatAccounting(): void
    {
        $this->assertCases('formatAccounting', [
            ['₹1,000.00', 1000],
            ['(₹25,000.50)', -25000.50],
            ['(5,000.00)', -5000, false],
            ['₹0.00', -0.001],
        ]);
    }

    public function testFormatWithSuffix(): void
    {
        $this->assertCases('formatWithSuffix', [
            ['₹1,00,000.00 only', 100000, 'only'],
            ['₹1,000.00', 1000],
        ]);
    }

    public function testToShorthand(): void
    {
        $this->assertCases('toShorthand', [
            ['₹500', 500],
            ['₹500.5', 500.5],
            ['₹5K', 5000],
            ['₹1.5L', 150000],
            ['₹25L', 2500000],
            ['₹12.5Cr', 125000000],
            ['₹1,50,000Cr', 1500000000000],
            ['-₹1.5L', -150000],
            ['1.5L', 150000, false],
            ['₹0', -0.001],
        ]);
    }

    public function testToWords(): void
    {
        $this->assertCases('toWords', [
            ['₹500', 500],
            ['₹50K', 50000],
            ['₹1.5 Lakh', 150000],
            ['₹25 Crore', 250000000],
            ['-₹1.5 Lakh', -150000],
            ['1.5 Lakh', 150000, false],
        ]);
    }

    public function testAbbreviationsMoveUpAUnitWhenRoundingReachesIt(): void
    {
        $this->assertCases('toShorthand', [
            ['₹1K', 999.999],
            ['₹1L', 99999.99],
            ['₹1Cr', 9999999],
            ['₹99.99L', 9999000],
            ['₹99.6K', 99600],
        ]);
        $this->assertCases('toWords', [
            ['₹1 Lakh', 99999.99],
            ['₹1 Crore', 9999999],
        ]);
    }

    public function testToLakhsAndCrores(): void
    {
        $this->assertCases('toLakhs', [
            ['₹0.50 Lakhs', 50000],
            ['₹1.00 Lakh', 100000],
            ['₹1.00 Lakh', 100000.40],
            ['₹150.00 Lakhs', 15000000],
            ['₹1.5 Lakhs', 150000, 1],
            ['1.50 Lakhs', 150000, 2, false],
            ['-₹1.50 Lakhs', -150000],
        ]);
        $this->assertCases('toCrores', [
            ['₹1.00 Crore', 10000000],
            ['₹25.00 Crores', 250000000],
            ['₹1,50,000.00 Crores', 1500000000000],
            ['-₹1.50 Crores', -15000000],
        ]);
    }

    public function testParse(): void
    {
        $this->assertCases('parse', [
            [500.0, '500'],
            [0.5, '.5'],
            [150000.0, '1,50,000'],
            [100000.0, '1L'],
            [100000.0, '1 Lakh'],
            [250000.0, '2.5 lacs'],
            [25000000.0, '2.5Cr'],
            [25000000.0, '2.5 Crores'],
            [10000000.0, '1 Cr.'],
            [500000.0, '500K'],
            [5000.0, '5 thousand'],
            [115000.0, '1.15L'],
        ]);
    }

    public function testParseAcceptsCurrencyMarkers(): void
    {
        $this->assertCases('parse', [
            [500.0, '₹500'],
            [500.0, 'Rs 500'],
            [500.0, 'Rs. 500'],
            [500.0, 'Rs.500'],
            [500.0, 'rs. 500/-'],
            [500.0, 'INR 500'],
            [500.0, 'Rupees 500 only'],
            [500.0, '500 rupees'],
            [25000000.0, 'Rs. 2.5Cr'],
            [500.0, "₹\u{00A0}500"],
        ]);
    }

    public function testParseNegativeAmounts(): void
    {
        $this->assertCases('parse', [
            [-150000.0, '-1.5L'],
            [-150000.0, '-₹1.5L'],
            [-150000.0, '₹-1.5L'],
            [-5000.0, '(₹5,000.00)'],
        ]);
    }

    public function testParseRejectsWhatItDoesNotUnderstand(): void
    {
        $inputs = [
            '', 'abc', '₹', '50 lbs', '2 Million', '1 Arab', '1 Lakh 50 Thousand',
            '1.2.3', '1.234,56', '(500', '500)', '(-500)', '-₹-500', '1e5', '५००', "\xff",
        ];

        foreach ($inputs as $input) {
            try {
                $result = $this->currency->parse($input);
            } catch (InvalidArgumentException $e) {
                $this->addToAssertionCount(1);
                continue;
            }

            $this->fail('parse(' . var_export($input, true) . ') returned ' . var_export($result, true));
        }
    }

    public function testFormattedAmountsParseBack(): void
    {
        foreach ([0, 500, 1234.56, 150000, 12345678.90, 9999999, -5000, -25000000] as $amount) {
            foreach (['format', 'formatAccounting'] as $method) {
                $this->assertSame((float) $amount, $this->currency->parse($this->currency->$method($amount)));
            }
        }
        // Amounts that survive the two decimals each method keeps.
        foreach (['toShorthand' => 5000, 'toWords' => 150000, 'toLakhs' => -151000, 'toCrores' => 25100000] as $method => $amount) {
            $this->assertSame((float) $amount, $this->currency->parse($this->currency->$method($amount)));
        }
    }

    public function testSplitRupeesPaise(): void
    {
        $this->assertCases('splitRupeesPaise', [
            [['rupees' => 1234, 'paise' => 56], 1234.56],
            [['rupees' => -1234, 'paise' => 56], -1234.56],
            [['rupees' => 500, 'paise' => 0], 500],
            [['rupees' => 2, 'paise' => 0], 1.999],
            [['rupees' => 1, 'paise' => 1], 1.005],
        ]);
    }

    public function testSplitRejectsAmountsItCannotRepresent(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->currency->splitRupeesPaise(1e20);
    }

    public function testToIndianWords(): void
    {
        $this->assertCases('toIndianWords', [
            ['Zero Rupees', 0],
            ['One Rupee', 1],
            ['Twenty Rupees', 20],
            ['One Hundred Twenty Three Rupees', 123],
            ['One Thousand Two Hundred Thirty Four Rupees and Fifty Paise', 1234.50],
            ['One Rupee and One Paisa', 1.01],
            ['Two Rupees', 1.999],
            ['One Lakh Twenty Three Thousand Four Hundred Fifty Six Rupees', 123456],
            ['One Crore Twenty Three Lakh Forty Five Thousand Six Hundred Seventy Eight Rupees', 12345678],
            ['Negative Five Hundred Rupees', -500],
            ['Negative Zero Rupees and Fifty Paise', -0.5],
            ['Zero Rupees', -0.001],
        ]);
    }

    public function testToIndianWordsAboveOneHundredCrore(): void
    {
        $this->assertCases('toIndianWords', [
            ['One Hundred Crore Rupees', 1000000000],
            ['One Hundred Twenty Three Crore Forty Five Lakh Sixty Seven Thousand Eight Hundred Ninety Rupees', 1234567890],
            ['Two Thousand Five Hundred Crore Rupees', 25000000000],
            ['One Lakh Crore Rupees', 1000000000000],
        ]);
    }

    public function testRanges(): void
    {
        $this->assertCases('isLakhsRange', [[false, 99999], [true, 100000], [true, -2500000], [false, 10000000]]);
        $this->assertCases('isCroresRange', [[false, 9999999], [true, 10000000], [true, -10000000]]);
    }

    public function testSymbol(): void
    {
        $this->assertSame('₹', $this->currency->symbol());
    }
}
