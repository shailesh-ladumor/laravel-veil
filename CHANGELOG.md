# Changelog

All notable changes to this project are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [0.5.0] - 2026-12-30

### Added

- Custom patterns: `patterns` in `config/veil.php` masks identifiers of your own app by regex, as `<CUSTOMER_ID_1>`, with optional context words, required context, confidence and a `value` group. They work in the AI middleware, logs, `veil:scan` and validation rules (`veil:customer-id`).
- Allow-list: values in `allow` (case, spaces and dashes ignored) or matching `allow_patterns` are never masked. `Veil::isAllowed()` checks a value, and `veil:scan` lists what was kept.
- `secrets` global detector (`SECRET`): API keys and tokens with a published format (Anthropic, OpenAI, Stripe, AWS, GitHub, GitLab, Slack, Google, Hugging Face, Groq, xAI, SendGrid, npm, Shopify, the Laravel `APP_KEY`, JWTs), private key blocks, and passwords or tokens after a label (`DB_PASSWORD=`, `Bearer`, `user:password@host`). On in the default config; add `'secrets'` to `global` in a config you published earlier.
- `php artisan veil:install`: publishes `config/veil.php`, prints the next steps and asks once whether to star Veil on GitHub (default no; with a logged-in GitHub CLI the star is given from the terminal, otherwise the repository opens in the browser).

## [0.4.0] - 2026-12-29

### Added

- README and installation docs link the free [laravel-veil-setup](https://ladumortech.com/skills/laravel-veil-setup) agent skill.
- Streaming unmask: `restoreResponse: true` in the Laravel AI SDK middleware now restores streamed text deltas as they arrive, including placeholders split across deltas.
- `Veil::unmaskStream()` and `Veil::streamUnmasker()` restore any stream of text chunks.
- Phone numbers for the United Kingdom (`GB_PHONE`), Brazil (`BR_PHONE`) and Indonesia (`ID_PHONE`, mobiles).
- France pack (`FR`): `FR_NIR`, `FR_SIREN`, `FR_SIRET`.
- Netherlands pack (`NL`): `NL_BSN`, `NL_KVK`.
- Turkey pack (`TR`): `TR_TCKN`, `TR_VKN`.
- Australia pack (`AU`): `AU_TFN`, `AU_ABN`, `AU_MEDICARE`.
- Phone numbers for France (`FR_PHONE`), the Netherlands (`NL_PHONE`), Turkey (`TR_PHONE`) and Australia (`AU_PHONE`).
- Spain pack (`ES`): `ES_DNI`, `ES_NIE`, `ES_CIF`, `ES_PHONE`.
- Italy pack (`IT`): `IT_CODICE_FISCALE`, `IT_PARTITA_IVA`, `IT_PHONE`.
- Canada pack (`CA`): `CA_SIN`, `CA_BN`, `CA_PHONE`.
- Mexico pack (`MX`): `MX_CURP`, `MX_RFC`, `MX_PHONE`.
- Validation rules for every new type, such as `veil:fr.nir`, `veil:es.dni` and `veil:mx.curp`.

## [0.3.0] - 2026-12-23

### Added

- `php artisan veil:scan` shows what Veil finds in a text, with scores and the masked result (`--country`, `--min`, `--json`). It never writes to the vault.
- United Kingdom pack (`GB`): `GB_NINO`, `GB_UTR`, `GB_SORT_CODE`.
- Brazil pack (`BR`): `BR_CPF`, `BR_CNPJ` (including the alphanumeric CNPJ), `BR_PIX` (random keys).
- Indonesia pack (`ID`): `ID_NIK`, `ID_NPWP` (15 and 16 digits).
- Validation rules for every new type, such as `veil:gb.nino`, `veil:br.cpf` and `veil:id.npwp`.

### Changed

- Built-in packs are available even when a published config does not list them in `packs`: add the code to `countries` and it works.

## [0.2.0] - 2026-12-22

### Added

- India pack: `IN_PASSPORT` (passport number, context word required) and `IN_DRIVING_LICENCE` (national format, state code and year checked), with `veil:in.passport` and `veil:in.driving_licence` validation rules.

## [0.1.0] - 2026-12-22

### Added

- `Veil::mask()`, `unmask()`, `scan()`, `forget()`, `extend()` and `isValid()`, with `tokenize`, `redact` and `mask` modes.
- Tolerant `unmask()`: accepts placeholders with changed case or spacing and HTML/JSON-escaped brackets; leaves unknown ones untouched.
- Vault drivers: `array` and `cache` (encrypted with the app key by default, TTL renewed on write).
- Global detectors: `EMAIL`, `CREDIT_CARD`, `IBAN`, `IP_ADDRESS`.
- India pack: `IN_AADHAAR`, `IN_PAN`, `IN_GSTIN`, `IN_UPI`, `IN_IFSC`, `IN_MOBILE`, `IN_VOTER_ID`.
- United States pack: `US_SSN`, `US_ITIN`, `US_EIN`, `US_PHONE`.
- Germany pack: `DE_TAX_ID`, `DE_VAT`, `DE_PHONE`.
- Checksums: Luhn, Luhn mod 36, Verhoeff, ISO 7064 Mod 97-10 and Mod 11,10.
- Laravel AI SDK agent middleware `Ladumor\Veil\Ai\MaskPersonalData` (user, assistant and tool-result messages; optional instructions; opt-in `restoreResponse` and `restoreToolArguments`).
- Redacting replacement for laravel/ai's conversation title agent.
- Monolog processor and log channel tap.
- `veil:{type}` validation rule and `VeilRule` object, with English and German messages.
- `VEIL_VAULT_DRIVER` and `VEIL_VAULT_STORE` environment variables.
- Documentation in `docs/`: installation, usage, Laravel AI SDK, logging, validation, configuration, identifiers, troubleshooting.

[Unreleased]: https://github.com/shailesh-ladumor/laravel-veil/compare/v0.5.0...HEAD
[0.5.0]: https://github.com/shailesh-ladumor/laravel-veil/compare/v0.4.0...v0.5.0
[0.4.0]: https://github.com/shailesh-ladumor/laravel-veil/compare/v0.3.0...v0.4.0
[0.3.0]: https://github.com/shailesh-ladumor/laravel-veil/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/shailesh-ladumor/laravel-veil/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/shailesh-ladumor/laravel-veil/releases/tag/v0.1.0
