# Installation

## Requirements

- PHP 8.3 or newer
- Laravel 12 or 13
- Optional: [`laravel/ai`](https://github.com/laravel/ai) ^1.0, for the agent middleware

Veil has no other runtime dependencies, and masking never makes network calls.

## 1. Install the package

```bash
composer require ladumor/laravel-veil
```

The service provider and the `Veil` facade are registered automatically.

## 2. Run the installer

```bash
php artisan veil:install
```

This creates `config/veil.php` (an existing one is kept; add `--force` to overwrite it) and prints the next steps.

It then asks once: *"Would you like to star Veil on GitHub?"* The default is **no**, and the question is skipped without a terminal (CI, `--no-interaction`). On **yes**:

- with the [GitHub CLI](https://cli.github.com) installed and logged in, the star is given right away from your `gh` login (`gh api --method PUT /user/starred/shailesh-ladumor/laravel-veil`);
- otherwise the repository opens in your browser, and the link is printed for when no browser can open (Docker, Sail, SSH).

Veil never asks for a GitHub token, and nothing else is sent anywhere.

Prefer plain Laravel? `php artisan vendor:publish --tag="veil-config"` publishes the same file and asks nothing.

## 3. Pick your countries

Enable only the countries whose data you actually handle. Fewer packs means fewer false positives.

```php
// config/veil.php
'countries' => ['IN'],          // India only
// 'countries' => ['IN', 'US'], // India and the United States
```

Built-in codes: `IN` India, `US` United States, `DE` Germany, `GB` United Kingdom, `BR` Brazil, `ID` Indonesia, `FR` France, `NL` Netherlands, `TR` Turkey, `AU` Australia, `ES` Spain, `IT` Italy, `CA` Canada, `MX` Mexico.

E-mail addresses, card numbers and IBANs are always detected through the `global` list, whatever countries you pick.

## 4. Check it works

```bash
php artisan tinker
```

```php
> Veil::mask('My PAN is ABCPE1234F and email is a@b.com', vault: 'chat:42')->text
= "My PAN is <IN_PAN_1> and email is <EMAIL_1>"

> Veil::unmask('I noted <IN_PAN_1>.', vault: 'chat:42')
= "I noted ABCPE1234F."
```

Or straight from the terminal, without touching any vault:

```bash
php artisan veil:scan "My PAN is ABCPE1234F and email is a@b.com"
```

That's it. Next: [Usage](usage.md), or [Laravel AI SDK](laravel-ai.md) if you use agents.

## The vault and your cache

In the default `tokenize` mode, Veil remembers which placeholder stands for which value. This mapping (the "vault") lives in your **default cache store**, encrypted with your `APP_KEY`, for one hour after the last write.

- Works with any cache store: `database` (the Laravel default), `redis`, `memcached`, `file`, …
- For the `database` store, make sure the `cache` table exists (`php artisan make:cache-table` on older apps, then `php artisan migrate`).
- To use a different store or lifetime:

```php
// config/veil.php
'vault' => [
    'driver' => 'cache',
    'store'  => 'redis',
    'ttl'    => 86400, // one day
],
```

For tests, or when masking and unmasking happen in the same request, use the in-memory driver:

```php
'vault' => ['driver' => 'array'],
```

## Optional: the Laravel AI SDK

```bash
composer require laravel/ai
```

Then follow [Laravel AI SDK](laravel-ai.md). Veil does not require `laravel/ai`; its middleware class is only loaded when you use it.

## Optional: set it up with an AI agent

The free [laravel-veil-setup](https://ladumortech.com/skills/laravel-veil-setup) skill walks an agent (Claude Code, Codex, Cursor and others that read `SKILL.md`) through these steps: it finds every AI call in your app, asks before running `composer require`, adds the middleware or `mask()` / `unmask()` calls, adds the log tap and writes a test that proves no raw value is sent. The page has the install command for each agent.

## Uninstall

```bash
composer remove ladumor/laravel-veil
```

Remove `config/veil.php`, any `MaskPersonalData` middleware from your agents and any Veil tap from `config/logging.php`. Cached vaults expire on their own (default: one hour).
