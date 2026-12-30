# Desi Currency

[![Latest Version](https://img.shields.io/packagist/v/laxmidhar/desi-currency?style=flat-square)](https://packagist.org/packages/laxmidhar/desi-currency)
[![License](https://img.shields.io/packagist/l/laxmidhar/desi-currency?style=flat-square)](LICENSE)

Indian rupee formatting for Laravel: lakh/crore grouping, shorthand such as `₹1.5L` and `₹2.5Cr`, amounts in words, and parsing all of that back to a number.

If you only need `₹1,23,456.78` and have PHP's `intl` extension, Laravel already does it: `Number::currency($amount, 'INR', 'en_IN')`. This package does not need `intl`, and adds the shorthand, words, parsing and Blade directives.

## Installation

Requires PHP 8.0+ and Laravel 9 to 13.

```bash
composer require laxmidhar/desi-currency
```

The service provider and the `Currency` facade are registered automatically.

## Usage

```php
use Laxmidhar\DesiCurrency\Facades\Currency;

Currency::format(123456.78);        // ₹1,23,456.78
Currency::toShorthand(2500000);     // ₹25L
Currency::toIndianWords(1234.50);   // One Thousand Two Hundred Thirty Four Rupees and Fifty Paise
Currency::parse('1.5L');            // 150000.0
```

You can also inject `Laxmidhar\DesiCurrency\Support\CurrencyService`. Its methods are not static.

### Methods

| Method | Example | Result |
| --- | --- | --- |
| `format($amount, $showSymbol = true)` | `format(-5000)` | `-₹5,000.00` |
| `formatWhole($amount, $showSymbol = true)` | `formatWhole(123456.78)` | `₹1,23,457` |
| `formatAccounting($amount, $showSymbol = true)` | `formatAccounting(-5000)` | `(₹5,000.00)` |
| `formatWithSuffix($amount, $suffix, $showSymbol = true)` | `formatWithSuffix(1000, 'per month')` | `₹1,000.00 per month` |
| `toShorthand($amount, $showSymbol = true)` | `toShorthand(15000000)` | `₹1.5Cr` |
| `toWords($amount, $showSymbol = true)` | `toWords(150000)` | `₹1.5 Lakh` |
| `toLakhs($amount, $decimals = 2, $showSymbol = true)` | `toLakhs(2500000)` | `₹25.00 Lakhs` |
| `toCrores($amount, $decimals = 2, $showSymbol = true)` | `toCrores(15000000)` | `₹1.50 Crores` |
| `toIndianWords($amount)` | `toIndianWords(100000)` | `One Lakh Rupees` |
| `splitRupeesPaise($amount)` | `splitRupeesPaise(1234.56)` | `['rupees' => 1234, 'paise' => 56]` |
| `isLakhsRange($amount)` | `isLakhsRange(150000)` | `true` (1 lakh up to 1 crore) |
| `isCroresRange($amount)` | `isCroresRange(15000000)` | `true` (1 crore and above) |
| `symbol()` | `symbol()` | `₹` |
| `parse($string)` | `parse('Rs. 2.5 Cr')` | `25000000.0` |

`toShorthand` and `toWords` keep two decimals, so they are for display and not for storage.

### Parsing user input

`parse` understands:

- plain and grouped numbers: `500`, `1,50,000`
- units: `500K`, `5 Thousand`, `1.5L`, `1.5 Lakh`, `2 lacs`, `2.5Cr`, `2.5 Crore`
- currency markers: `₹500`, `Rs. 500`, `INR 500`, `500 rupees`, `Rs. 500/-`, `500 only`
- negatives: `-1.5L`, `-₹500`, `(₹5,000.00)`

Anything else, including an empty string or a combination such as `1 Lakh 50 Thousand`, throws an `InvalidArgumentException`, so a typo is never saved as a wrong amount:

```php
try {
    $budget = Currency::parse($request->input('budget'));
} catch (InvalidArgumentException $e) {
    throw ValidationException::withMessages(['budget' => 'Enter an amount such as 2.5L or 2,50,000.']);
}
```

### Blade directives

| Directive | Same as |
| --- | --- |
| `@currency($amount)` | `format` |
| `@currencyWhole($amount)` | `formatWhole` |
| `@currencyPlain($amount)` | `format` without the symbol |
| `@currencyAccounting($amount)` | `formatAccounting` |
| `@currencyShort($amount)` | `toShorthand` |
| `@currencyWords($amount)` | `toWords` |
| `@currencySpell($amount)` | `toIndianWords` |
| `@inLakhs($amount)` | `toLakhs` |
| `@inCrores($amount)` | `toCrores` |
| `@rupeeSymbol` | `symbol` |

```blade
@inCroreRange($property->price)
    <strong>@inCrores($property->price)</strong>
@elseInLakhRange($property->price)
    @inLakhs($property->price)
@else
    @currency($property->price)
@endinCroreRange
```

`@inLakhRange` works the same way and closes with `@endinLakhRange`.

## Precision

Amounts are PHP floats, which are accurate to the paisa up to about ₹90 lakh crore. Do your arithmetic in integer paise or BCMath, and use this package to display the result.

## Testing

```bash
composer install
composer test
```

## Links

- [Changelog](CHANGELOG.md)
- [Issues](https://github.com/dante-san/desi-currency/issues). Please report security problems by email to papu.team7@gmail.com instead.
- [MIT license](LICENSE)

Made by [Laxmidhar Maharana](https://github.com/dante-san).
