# Changelog

## v1.2.0 - Unreleased

### Fixed

- `format`, `formatWhole`, `formatAccounting`, `formatWithSuffix` and their Blade directives printed doubled commas for amounts of 1,000 and above (`₹1,23,,456.78`).
- `parse('Rs. 500')` returned `0.5`, and `parse('(₹5,000.00)')` returned `0`.
- `parse('1.15L')` returned `114999.99999999999` instead of `115000`.
- `toIndianWords` produced wrong words from 100 crore upwards.
- Paise could round to 100, giving "One Rupee and One Hundred Paise" for `1.999`.
- `toShorthand` and `toWords` showed `₹100L` for `9999999`; they now move up to `₹1Cr`.
- `@elseInLakhRange` was documented but did not work. It now does, and so does `@elseInCroreRange`.

### Changed

- **`parse` throws `InvalidArgumentException` when it does not understand the whole string.** It used to return `0` or a wrong amount: `'50 lbs'` was read as 50 lakh, and `'1 Lakh 50 Thousand'` as 1 lakh. An empty string also throws.
- The minus sign comes before the symbol, as documented: `-₹1.5L`, not `₹-1.5L`. Amounts that round to zero have no sign.
- `splitRupeesPaise` returns `rupees` as an integer, and throws `InvalidArgumentException` for amounts too large to fit in one.
- `toIndianWords` uses "Paisa" for a single paisa.
- Large values in lakhs and crores use Indian grouping: `₹1,50,000Cr`.

### Added

- Laravel 13 support.
- A test suite.

### Removed

- The committed `vendor/` directory, which added about 8 MB to every install.
