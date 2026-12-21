# Security Policy

## Supported versions

| Version | Supported |
|---|---|
| 0.1.x | Yes |

## Reporting a vulnerability

Please **do not** open a public issue for security problems, and never include real personal data in a report.

Report privately through GitHub: open the repository's **Security** tab and choose **Report a vulnerability** (private vulnerability reporting). You will get an acknowledgement within a few days and a fix or mitigation plan as soon as the issue is confirmed.

Useful things to include: the Veil, PHP and Laravel versions, a minimal reproduction with **generated** values, and the impact you expect.

## Scope

In scope, for example:

- personal data that reaches an AI provider or a log despite being in a supported format and enabled type
- placeholders that `unmask()` resolves from the wrong vault
- vault contents readable or writable by someone who should not have access

Missed detections of formats Veil does not claim to support (names, addresses, free text) are feature requests, not vulnerabilities.

## Hardening notes

- Keep `vault.encrypt` on (default) so cached mappings are encrypted with your `APP_KEY`.
- Use a vault id per conversation and call `Veil::forget()` when a conversation is deleted.
- Keep `vault.ttl` as short as your conversations allow.
