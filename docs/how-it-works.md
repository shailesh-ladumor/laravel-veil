# How it works

## The pipeline

1. **Candidates.** Each detector runs a strict regular expression, allowing the separators people really use.
2. **Validation.** Candidates are normalised and checked: check digits, prefix tables, length tables.
3. **Confidence.** A passed checksum scores 0.95 (1.0 with a context word such as "PAN", "SSN", "Steuer-ID" or "आधार" nearby). A format-only match scores 0.5–0.7, or 0.85 with a context word. Some types require a context word. Findings below `min_confidence` (0.6) are dropped, so a bare 10-digit order number is not taken for a phone number.
4. **Overlaps.** The longer span wins, then the higher score: a GSTIN beats the PAN inside it.
5. **Allow-list.** Values in `allow` or matching `allow_patterns` are dropped, so they stay in the text as they are.
6. **Replacement.** In `tokenize` mode each value gets a placeholder, stored in the vault; `unmask()` reverses it.

Everything runs offline: no network calls, no LLM calls, no ML model. Every checksum is ported from [python-stdnum](https://github.com/arthurdejong/python-stdnum) or the official specification, with the source cited in the code.

## Compliance

Veil *helps* you meet data-minimisation duties under laws such as the GDPR, India's DPDP Act, Brazil's LGPD and the CCPA. It does **not** by itself make an application compliant. Detection is pattern-based: it will miss some data (names and street addresses, for example) and can occasionally flag a harmless number. Treat it as one layer of defence, alongside contracts with your AI provider, access control, retention rules and a review of what you send.

## Limitations

- **Structured identifiers only.** Names, street addresses, dates of birth and free-form personal data are not detected. Formats of your own app can be added as [custom patterns](configuration.md#patterns).
- **Secrets need a prefix or a label.** Keys with a published prefix (such as `sk-`, `ghp_`, `AKIA`) and values after a label (such as `DB_PASSWORD=`) are found; a bare random string is not, because it cannot be told apart from a hash or an ID.
- **Text only.** Attachments, images and files sent to a model are not scanned.
- **Pattern-based.** Unusual formatting (a lower-case PAN, mixed separators) is missed, and a harmless number can match. Tune with `min_confidence`, `disabled_types` and `context_words`; see [troubleshooting](troubleshooting.md).
- **Streaming.** Streamed text is restored as it arrives. Text that could be the start of a placeholder is held back until the next chunk (at most 96 bytes), so a chunk may be released slightly later than it arrived. A token format without a prefix (such as `%s_%d`) cannot be detected mid-stream.
- **Concurrency.** The cache vault does a read-modify-write per new value. Two requests adding *new* values to the *same* vault at the same instant can race.
- **Offsets.** `Finding::$start` and `$end` are byte offsets into the UTF-8 string.

## Roadmap

- **Next:** more countries as packs or contributions; per-type allow-lists.
- **Later:** optional names/addresses via a pluggable NER or LLM detector, a Laravel Pulse card, a Filament plugin.
