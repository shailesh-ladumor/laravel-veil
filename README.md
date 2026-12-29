<p align="center">
  <img src="art/banner.svg" alt="Veil for Laravel: keep personal data out of your AI prompts" width="640">
</p>

<p align="center">
  <a href="https://packagist.org/packages/ladumor/laravel-veil"><img src="https://poser.pugx.org/ladumor/laravel-veil/v/stable" alt="Latest stable version"></a>
  <a href="https://packagist.org/packages/ladumor/laravel-veil/stats"><img src="https://poser.pugx.org/ladumor/laravel-veil/d/daily" alt="Downloads today"></a>
  <a href="https://packagist.org/packages/ladumor/laravel-veil/stats"><img src="https://poser.pugx.org/ladumor/laravel-veil/d/monthly" alt="Downloads this month"></a>
  <a href="https://packagist.org/packages/ladumor/laravel-veil/stats"><img src="https://poser.pugx.org/ladumor/laravel-veil/downloads" alt="Total downloads"></a>
  <a href="LICENSE"><img src="https://poser.pugx.org/ladumor/laravel-veil/license" alt="License"></a>
  <a href="https://packagist.org/packages/ladumor/laravel-veil"><img src="https://poser.pugx.org/ladumor/laravel-veil/require/php" alt="PHP version"></a>
</p>

# Veil for Laravel

Keep personal data out of your AI prompts.

Veil finds IDs, tax numbers, phone numbers, e-mails, card numbers and IBANs in text, swaps them for placeholders **before the text reaches an AI provider**, and puts the real values back in the reply.

```
You write : "My PAN is ABCPE1234F and email is a@b.com"
AI sees   : "My PAN is <IN_PAN_1> and email is <EMAIL_1>"
AI replies: "I noted <IN_PAN_1>."  →  you get "I noted ABCPE1234F."
```

It runs offline (regex + checksums, no API calls) and supports India, the United States, Germany, the United Kingdom, Brazil, Indonesia, France, the Netherlands, Turkey, Australia, Spain, Italy, Canada and Mexico, plus e-mails, cards and IBANs everywhere.

## Install

Requires PHP 8.3+ and Laravel 12 or 13.

```bash
composer require ladumor/laravel-veil
```

```bash
php artisan vendor:publish --tag="veil-config"
```

Pick your countries in `config/veil.php`:

```php
'countries' => ['IN'],
```

### Or let your AI agent set it up

The free [laravel-veil-setup](https://ladumortech.com/skills/laravel-veil-setup) skill tells Claude Code, Codex, Cursor or any agent that reads `SKILL.md` how to install Veil, mask every AI call in your app, redact your logs and add a test. For Claude Code:

```bash
mkdir -p ~/.claude/skills/laravel-veil-setup && curl -fsSL https://ladumortech.com/skills/laravel-veil-setup/SKILL.md -o ~/.claude/skills/laravel-veil-setup/SKILL.md
```

Then ask: *"Set up Laravel Veil so no personal data reaches our AI provider"*, or run `/laravel-veil-setup`.

## Use

```php
use Ladumor\Veil\Facades\Veil;

$masked = Veil::mask('My PAN is ABCPE1234F and email is a@b.com', vault: 'chat:42');

$masked->text; // "My PAN is <IN_PAN_1> and email is <EMAIL_1>"

// send $masked->text to any AI provider, then:

Veil::unmask('I noted <IN_PAN_1>.', vault: 'chat:42'); // "I noted ABCPE1234F."
```

Use one vault id per conversation. With the [Laravel AI SDK](https://github.com/laravel/ai), add one middleware to your agent and every message, history item and tool result is masked for you, and replies come back restored, streamed ones included:

```php
public function middleware(): array
{
    return [new \Ladumor\Veil\Ai\MaskPersonalData(vault: "chat:{$this->id}", restoreResponse: true)];
}
```

See what Veil finds in any text, straight from the terminal:

```bash
php artisan veil:scan "My PAN is ABCPE1234F and email is a@b.com"
```

## Documentation

- [Installation](docs/installation.md)
- [Usage](docs/usage.md): mask, unmask, scan, modes, vaults, examples
- [Laravel AI SDK](docs/laravel-ai.md)
- [Logging](docs/logging.md): redact personal data from logs
- [Validation](docs/validation.md): rules such as `veil:in.pan`
- [Configuration](docs/configuration.md)
- [Supported identifiers](docs/identifiers.md)
- [Tuning and troubleshooting](docs/troubleshooting.md)
- [How it works](docs/how-it-works.md): pipeline, limitations, roadmap

> Veil helps with data minimisation (GDPR, DPDP, LGPD, CCPA) but does not make an app compliant on its own, and it does not detect names or addresses. See [How it works](docs/how-it-works.md#compliance).

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md), including [adding a country](CONTRIBUTING.md#add-a-country-pack), and [SECURITY.md](SECURITY.md). Never put real personal data in issues, tests or examples.

## License

MIT. See [LICENSE](LICENSE).
