# Contributing to Veil

Thanks for helping. A few ground rules first:

- **Never use real personal data** anywhere: code, tests, docs, issues, pull requests. Generate valid fake values with the algorithms themselves (see `tests/Support/Fake.php`).
- **Never invent a checksum.** Every validator must be ported from [python-stdnum](https://github.com/arthurdejong/python-stdnum) or the official specification, with the source URL in a comment above it. If the two disagree, say so in the pull request.
- **No network calls, no runtime dependencies** beyond `illuminate/support`, `illuminate/contracts` and `spatie/laravel-package-tools`.

## Development

```bash
composer install
```

```bash
composer test
```

```bash
composer analyse
```

```bash
composer format
```

All three must pass. CI runs them on PHP 8.3, 8.4 and 8.5 against Laravel 12 and 13.

## Add a country pack

A pack is one class that returns detectors. Adding one never needs a change to Veil's core.

### 1. Pick names

- Folder and namespace: `src/Packs/{CODE}`, `Ladumor\Veil\Packs\{CODE}` where `{CODE}` is the ISO 3166-1 alpha-2 code (`BR`, `GB`, …).
- Type names: `{CODE}_{ID}`, upper case: `BR_CPF`, `GB_NINO`.

### 2. Write one detector per identifier

Extend `Ladumor\Veil\Detection\RegexDetector`. You provide:

| Method | Purpose |
|---|---|
| `type()` | The type name. |
| `pattern()` | Regex for candidates, with delimiters and the `u` flag. Anchor it with lookarounds such as `(?<![\w\-])` and `(?![\w\-])` so it does not match inside longer tokens. Allow the separators people really use. |
| `validate($normalized)` | Strict check of the candidate after `normalize()` (spaces, dashes, dots and slashes removed, upper-cased). |
| `hasChecksum()` | `true` when `validate()` verifies a check digit (confidence 0.95, 1.0 with context). |
| `defaultContextWords()` | Words that raise confidence when found within ~40 characters. Include the local language(s). |
| `requiresContext($raw)` | `true` when the shape is too common to trust alone (e.g. EIN). |

Optional hooks: `normalize()`, `extract()` (shrink a greedy match), `baseConfidence()`, `contextConfidence()`, and `confidence($raw, $hasContext)` for full control (return `null` to drop the match).

Confidence guide: checksum passed → 0.9+; strict format only → 0.5–0.7, raised to 0.85 with a context word. Anything that a bare order or invoice number could match should score below 0.6 without context.

Shared checksums live in `src/Checksums` (`Luhn`, `LuhnMod36`, `Verhoeff`, `Mod97`, `Iso7064Mod11_10`). Add a new one there, with its source, if your country needs it.

### 3. Write the pack

Implement `Ladumor\Veil\Contracts\CountryPack`: `code()` returns the ISO code, `detectors()` returns your detectors. See the template below.

### 4. Register it

In `config/veil.php`:

```php
'packs' => [
    // ...
    'BR' => \Ladumor\Veil\Packs\BR\BrazilPack::class,
],
```

Users enable it with `'countries' => ['BR']`. At runtime: `Veil::extend('BR', BrazilPack::class)`.

Also add a label per type to `resources/lang/en/validation.php`, your types to the README table and to `docs/identifiers.md` (with a generated example value, checked in `tests/Feature/DocsExamplesTest.php`), and a line to the CHANGELOG.

### 5. Test it

Add `tests/Unit/Packs/{Country}PackTest.php`, and fake generators to `tests/Support/Fake.php`. For every detector cover:

- valid generated values (never real ones)
- a broken check digit, wrong length, wrong prefix
- embedded in a sentence, at the start and end of the string, next to punctuation
- with and without separators
- context words in every language you listed
- `isValid()` for the validation rule

Then make sure `tests/Feature/ScanTest.php` (the false-positive paragraph) still finds nothing, and add your own country's everyday numbers (postcodes, dates, prices) to it. Aim for 95%+ line coverage on your pack.

### Pack template

```php
<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\XX;

use Ladumor\Veil\Contracts\CountryPack;

final class ExamplelandPack implements CountryPack
{
    public function code(): string
    {
        return 'XX';
    }

    public function detectors(): array
    {
        return [
            new NationalIdDetector,
        ];
    }
}
```

```php
<?php

declare(strict_types=1);

namespace Ladumor\Veil\Packs\XX;

use Ladumor\Veil\Checksums\Luhn;
use Ladumor\Veil\Detection\RegexDetector;

/**
 * National ID: 9 digits, Luhn check digit.
 *
 * Source: <URL of python-stdnum module or official specification>
 */
final class NationalIdDetector extends RegexDetector
{
    public function type(): string
    {
        return 'XX_NATIONAL_ID';
    }

    protected function pattern(): string
    {
        return '/(?<![\w\-.\/])\d{3}([ \-]?)\d{3}\1\d{3}(?![\w\-]|[.\/]\d)/u';
    }

    protected function hasChecksum(): bool
    {
        return true;
    }

    protected function defaultContextWords(): array
    {
        return ['national id', 'id number'];
    }

    protected function validate(string $normalized): bool
    {
        return preg_match('/^\d{9}$/', $normalized) === 1 && Luhn::isValid($normalized);
    }
}
```

## Commit messages

Use [Conventional Commits](https://www.conventionalcommits.org/): `feat(in): add Aadhaar VID detector`, `fix(de): …`, `docs: …`. The release script builds the changelog from them:

| Type | Changelog section |
|---|---|
| `feat` | Added |
| `fix` | Fixed |
| `perf`, `refactor`, `revert` | Changed |
| `docs` | Documentation |
| `!` after the type, or a `BREAKING CHANGE:` line in the body | Breaking changes |
| `chore`, `ci`, `test`, `style`, `build` | not listed |

## Releasing (maintainers)

```bash
composer release
```

That is all. It works out the next version from the commits since the last release (`!` or `BREAKING CHANGE` → major, minor while on 0.x; `feat` → minor; anything else → patch), runs the tests, PHPStan and Pint, writes the `CHANGELOG.md` entry, commits `chore(release): vX.Y.Z`, tags `vX.Y.Z` and pushes both. The [release workflow](.github/workflows/release.yml) then creates the GitHub release from that CHANGELOG section, and Packagist picks up the tag.

- `composer release -- --dry-run` shows the version and notes without changing anything.
- `composer release minor` (or `major`, `patch`, `1.0.0`, `1.0.0-beta.1`) picks the version yourself.
- Entries written by hand under `## [Unreleased]` are used instead of the generated ones.

Commit your work first and release from `main`/`master`; the command stops with a clear message otherwise.

## Pull requests

- One pack or one change per pull request.
- Keep classes `final`, value objects `readonly`, and `declare(strict_types=1)` at the top of every file.
- Update the README and CHANGELOG.
