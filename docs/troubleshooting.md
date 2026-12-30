# Tuning and troubleshooting

Start every investigation with `scan()`, which shows what was found and how sure Veil is:

```php
php artisan tinker
> Veil::scan('Order 9876543210 shipped')
= []
> config(['veil.min_confidence' => 0.4]); app()->forgetInstance(\Ladumor\Veil\Veil::class);
> collect(Veil::scan('Order 9876543210 shipped'))->map->toArray()
= [["type" => "IN_MOBILE", "value" => "9876543210", "start" => 6, "end" => 16, "confidence" => 0.5]]
```

## A value was not masked

Start with `veil:scan`: it shows what was found, the score of each finding and the masked text. `--min=0` also shows findings below `min_confidence`, and `--country` tries other packs without changing your config.

```bash
php artisan veil:scan "Call me on 98765 43210" --min=0
```

1. **Is its country enabled?** Check `countries` in `config/veil.php`. E-mail, cards and IBANs are global.
2. **Is it a supported type?** Names, street addresses and dates of birth are not detected. Indian passport numbers need a word such as "passport" nearby, and only the national driving licence format is detected. See [Supported identifiers](identifiers.md).
3. **Does the check digit pass?** Typos make a number invalid, and Veil only masks valid ones. Test it: `Veil::isValid('IN_AADHAAR', '…')`.
4. **Is the score too low?** Some types need a context word, and bare 10-digit phone numbers score 0.5. Add the words your users actually write:

   ```php
   'context_words' => [
       'IN_MOBILE' => ['mobile', 'phone', 'whatsapp', 'number', 'नंबर', 'નંબર'],
   ],
   ```

   Or lower `min_confidence`.
5. **Unusual format?** For example a lower-case PAN (`abcpe1234f`) or an Aadhaar split as `2345-6789 0124` (mixed separators) is not matched on purpose. Normalise the input before masking if your users write it that way.
6. **Is the type disabled?** Check `disabled_types`.
7. **Is it on the allow-list?** Check `allow` and `allow_patterns`; `veil:scan` lists what they kept.
8. **Is it your own format?** Customer IDs, ticket numbers and similar are not known to Veil. Add a regex to [`patterns`](configuration.md#patterns).

## Something harmless was masked

- A value you always want kept, such as your support address or a test card: add it to [`allow`](configuration.md#allow-allow_patterns), or a regex to `allow_patterns`.
- Order, invoice or tracking numbers that happen to pass a check digit (about 1 in 10 random numbers of the right length pass a single check digit). Disable the type, or require context by raising `min_confidence` above the type's score without context (see the score column in [Supported identifiers](identifiers.md)).
- Turn off countries you don't need. Each pack adds formats that can collide with your own numbering.

## The model's reply still contains placeholders

- **Different vault id.** `unmask()` must use the same vault as `mask()`. With the AI middleware, the vault is the one you passed to `MaskPersonalData`.
- **The vault expired.** The default lifetime is one hour after the last write. Raise `vault.ttl` for long conversations.
- **The `array` driver across requests.** It only lives for the current request. Use the `cache` driver in production.
- **Different cache store between web and queue.** Both must share the store in `vault.store` (or the default store).
- **The model invented a placeholder** (`<IN_PAN_3>` when there were only two). Unknown placeholders are left as they are, on purpose. Instruct the model to copy placeholders exactly:

  ```
  Some values are replaced by placeholders such as <IN_PAN_1>. Copy them exactly as written.
  ```

- **Streaming.** Turn on `restoreResponse` in the middleware, or use `Veil::unmaskStream()`; see [Laravel AI SDK](laravel-ai.md#streaming).

## "No country pack is registered for [XX]"

A code in `countries` has no entry in `packs`. Add the pack class, or remove the code.

## Performance

Detection is a handful of regular expressions per enabled detector, linear in the text length. Masking a typical chat message takes well under a millisecond. With the `cache` vault, each `mask()` call reads the vault once and writes once per **new** value.
