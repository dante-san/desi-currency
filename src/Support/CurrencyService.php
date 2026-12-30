<?php

namespace Laxmidhar\DesiCurrency\Support;

use InvalidArgumentException;

class CurrencyService
{
    private const THOUSAND = 1000;
    private const LAKH = 100000;
    private const CRORE = 10000000;

    /**
     * Format amount in Indian currency format (₹1,23,456.78)
     */
    public function format(float $amount, bool $showSymbol = true): string
    {
        return $this->withSign($amount, $this->group(abs($amount), 2), $showSymbol);
    }

    /**
     * Format amount without decimals
     */
    public function formatWhole(float $amount, bool $showSymbol = true): string
    {
        return $this->withSign($amount, $this->group(abs($amount), 0), $showSymbol);
    }

    /**
     * Format for accounting (negative in parentheses)
     */
    public function formatAccounting(float $amount, bool $showSymbol = true): string
    {
        $formatted = $this->format(abs($amount), $showSymbol);

        return round($amount, 2) < 0 ? "($formatted)" : $formatted;
    }

    /**
     * Format amount with custom suffix
     */
    public function formatWithSuffix(float $amount, string $suffix = '', bool $showSymbol = true): string
    {
        $formatted = $this->format($amount, $showSymbol);

        return $suffix ? $formatted . ' ' . $suffix : $formatted;
    }

    /**
     * Format amount in words (1 Lakh, 2.5 Crore, etc.)
     */
    public function toWords(float $amount, bool $showSymbol = true): string
    {
        return $this->abbreviate($amount, ' Crore', ' Lakh', $showSymbol);
    }

    /**
     * Format with shorthand notation (1L, 2.5Cr, etc.)
     */
    public function toShorthand(float $amount, bool $showSymbol = true): string
    {
        return $this->abbreviate($amount, 'Cr', 'L', $showSymbol);
    }

    /**
     * Format in lakhs only
     */
    public function toLakhs(float $amount, int $decimals = 2, bool $showSymbol = true): string
    {
        return $this->inUnit($amount, self::LAKH, 'Lakh', $decimals, $showSymbol);
    }

    /**
     * Format in crores only
     */
    public function toCrores(float $amount, int $decimals = 2, bool $showSymbol = true): string
    {
        return $this->inUnit($amount, self::CRORE, 'Crore', $decimals, $showSymbol);
    }

    /**
     * Convert a formatted amount back to a number (1.5L → 150000)
     *
     * Accepts ₹/Rs/INR/Rupees, commas, K/Lakh/Crore units, a trailing "/-" or
     * "only", and negatives written with a minus sign or in parentheses.
     *
     * @throws InvalidArgumentException if the whole string is not understood
     */
    public function parse(string $amount): float
    {
        $pattern = '~^\s*
            (?<open>\()?\s*
            (?<sign>[-−])?\s*
            (?:(?:₹|rupees?|rs\.?|inr)\s*)?
            (?<signAfterSymbol>[-−])?\s*
            (?<number>[0-9][0-9,]*(?:\.[0-9]*)?|\.[0-9]+)\s*
            (?:(?:(?<crore>crores?|cr)|(?<lakh>lakhs?|lacs?|l)|(?<thousand>thousands?|k))\b\.?)?\s*
            (?:₹|(?:rupees?|rs|inr)\b\.?)?\s*
            (?:/-)?\s*
            (?:only)?\s*
            (?(open)\))
            \s*$~xiu';

        $matched = preg_match($pattern, $amount, $matches, PREG_UNMATCHED_AS_NULL);
        $signs = $matched ? count(array_filter([$matches['open'], $matches['sign'], $matches['signAfterSymbol']])) : 0;

        if (!$matched || $signs > 1) {
            throw new InvalidArgumentException("Unable to parse currency amount [{$amount}].");
        }

        $value = (float) str_replace(',', '', $matches['number']);

        // Rounding removes float noise: 1.15 * 100000 is 114999.99999999999.
        if (isset($matches['crore'])) {
            $value = round($value * self::CRORE, 2);
        } elseif (isset($matches['lakh'])) {
            $value = round($value * self::LAKH, 2);
        } elseif (isset($matches['thousand'])) {
            $value = round($value * self::THOUSAND, 2);
        }

        return $signs ? -$value : $value;
    }

    /**
     * Get rupee symbol
     */
    public function symbol(): string
    {
        return '₹';
    }

    /**
     * Check if amount is in lakhs range
     */
    public function isLakhsRange(float $amount): bool
    {
        return abs($amount) >= self::LAKH && abs($amount) < self::CRORE;
    }

    /**
     * Check if amount is in crores range
     */
    public function isCroresRange(float $amount): bool
    {
        return abs($amount) >= self::CRORE;
    }

    /**
     * Split amount into rupees and paise
     *
     * The sign is carried by the rupees, so it is lost between -1 and 0.
     *
     * @return array{rupees: int, paise: int}
     *
     * @throws InvalidArgumentException if the amount is too large for an integer
     */
    public function splitRupeesPaise(float $amount): array
    {
        $total = round(round(abs($amount), 2) * 100);

        if (!($total < PHP_INT_MAX)) {
            throw new InvalidArgumentException("Amount [{$amount}] is too large to split into rupees and paise.");
        }

        $rupees = intdiv((int) $total, 100);

        return [
            'rupees' => $amount < 0 ? -$rupees : $rupees,
            'paise' => (int) $total % 100,
        ];
    }

    /**
     * Format amount in words (full Indian numbering)
     */
    public function toIndianWords(float $amount): string
    {
        ['rupees' => $rupees, 'paise' => $paise] = $this->splitRupeesPaise(abs($amount));

        $result = $this->numberToWords($rupees) . ($rupees === 1 ? ' Rupee' : ' Rupees');

        if ($paise > 0) {
            $result .= ' and ' . $this->numberToWords($paise) . ($paise === 1 ? ' Paisa' : ' Paise');
        }

        return round($amount, 2) < 0 ? 'Negative ' . $result : $result;
    }

    /**
     * Helper: Convert number to words
     */
    private function numberToWords(int $number): string
    {
        $small = [
            'Zero', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine',
            'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen',
        ];
        $tens = [2 => 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

        if ($number < 20) {
            return $small[$number];
        }

        if ($number < 100) {
            $ones = $number % 10;

            return $tens[intdiv($number, 10)] . ($ones ? ' ' . $small[$ones] : '');
        }

        // Crores recurse, so 100 crore and above read as "One Hundred Crore".
        foreach ([self::CRORE => 'Crore', self::LAKH => 'Lakh', self::THOUSAND => 'Thousand', 100 => 'Hundred'] as $size => $name) {
            if ($number >= $size) {
                $rest = $number % $size;

                return $this->numberToWords(intdiv($number, $size)) . ' ' . $name
                    . ($rest ? ' ' . $this->numberToWords($rest) : '');
            }
        }
    }

    /**
     * Helper: Shorten to the largest fitting unit
     */
    private function abbreviate(float $amount, string $crore, string $lakh, bool $showSymbol): string
    {
        $absolute = abs($amount);
        $units = [[1, ''], [self::THOUSAND, 'K'], [self::LAKH, $lakh], [self::CRORE, $crore]];
        [$size, $suffix] = $units[0];

        foreach ($units as $index => [$unitSize, $unitSuffix]) {
            // Compare the value as it will be displayed, so 99,99,999 is "1Cr" and not "100L".
            if ($index === 0 || round($absolute / $size, 2) * $size >= $unitSize) {
                [$size, $suffix] = [$unitSize, $unitSuffix];
            }
        }

        $value = $this->group($absolute / $size, 2);
        $value = rtrim(rtrim($value, '0'), '.');

        return $this->withSign($amount, $value . $suffix, $showSymbol);
    }

    /**
     * Helper: Express an amount in a fixed unit
     */
    private function inUnit(float $amount, int $size, string $unit, int $decimals, bool $showSymbol): string
    {
        $value = abs($amount) / $size;
        $plural = round($value, $decimals) == 1 ? '' : 's';

        return $this->withSign($amount, $this->group($value, $decimals) . ' ' . $unit . $plural, $showSymbol);
    }

    /**
     * Helper: Round and apply Indian digit grouping (last three digits, then pairs)
     */
    private function group(float $value, int $decimals): string
    {
        $parts = explode('.', number_format($value, $decimals, '.', ''));
        $parts[0] = preg_replace('/\B(?=(\d{2})*\d{3}$)/', ',', $parts[0]);

        return implode('.', $parts);
    }

    /**
     * Helper: Add the minus sign and symbol (-₹500), without a sign on amounts displayed as zero
     */
    private function withSign(float $amount, string $formatted, bool $showSymbol): string
    {
        $sign = $amount < 0 && preg_match('/[1-9]/', $formatted) ? '-' : '';

        return $sign . ($showSymbol ? $this->symbol() : '') . $formatted;
    }
}
