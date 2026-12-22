# Veil documentation

Veil keeps personal data out of AI prompts: it finds identifiers in text, swaps them for placeholders before the text reaches an AI provider, and puts the real values back in the reply.

| Guide | What is in it |
|---|---|
| [Installation](installation.md) | Requirements, install, publish the config, pick countries, check it works |
| [Usage](usage.md) | `mask()`, `unmask()`, `scan()`, modes, vaults, results, real-world examples |
| [Laravel AI SDK](laravel-ai.md) | Agent middleware, tools, history, restoring replies, streaming, testing |
| [Logging](logging.md) | Redact personal data from your logs |
| [Validation](validation.md) | `veil:in.pan`-style validation rules |
| [Configuration](configuration.md) | Every config key explained |
| [Supported identifiers](identifiers.md) | Every type, the formats it accepts, and how it is checked |
| [Tuning and troubleshooting](troubleshooting.md) | Why something was (not) masked, and what to change |
| [How it works](how-it-works.md) | The detection pipeline, compliance note, limitations, roadmap |
| [Adding a country](../CONTRIBUTING.md#add-a-country-pack) | Write your own country pack |

All examples use made-up values. Never paste real personal data into issues, tests or examples.
