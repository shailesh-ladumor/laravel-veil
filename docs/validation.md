# Validation

Every detector with a strict validator is also a validation rule. Rules check the format and the check digit only. They don't need context words and they work for every pack, enabled or not.

## String rules

The rule is `veil:` followed by the type, written either way:

| Written as | Type |
|---|---|
| `veil:in.pan` | `IN_PAN` |
| `veil:in.driving_licence` | `IN_DRIVING_LICENCE` |
| `veil:de.tax_id` or `veil:de.tax-id` | `DE_TAX_ID` |
| `veil:iban` | `IBAN` |
| `veil:IN_GSTIN` | `IN_GSTIN` |

```php
$request->validate([
    'pan'      => ['required', 'veil:in.pan'],
    'aadhaar'  => ['required', 'veil:in.aadhaar'],
    'gstin'    => ['nullable', 'veil:in.gstin'],
    'ifsc'     => ['required', 'veil:in.ifsc'],
    'dl'       => ['nullable', 'veil:in.driving_licence'],
    'passport' => ['nullable', 'veil:in.passport'],
    'ssn'      => ['required', 'veil:us.ssn'],
    'ein'      => ['nullable', 'veil:us.ein'],
    'tax_id'   => ['required', 'veil:de.tax_id'],
    'vat_id'   => ['nullable', 'veil:de.vat'],
    'iban'     => ['required', 'veil:iban'],
    'card'     => ['required', 'veil:credit_card'],
]);
```

Values may contain the usual separators: `2345 6789 0124`, `DE 741 815 917`, `4111-1111-1111-1111`.

## Rule object

```php
use Ladumor\Veil\Rules\VeilRule;

$request->validate([
    'pan' => ['required', new VeilRule('IN_PAN')],
]);
```

## In a form request

```php
class StoreCustomerRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'pan'  => ['required', 'veil:in.pan', 'unique:customers,pan'],
            'gstin' => ['nullable', 'veil:in.gstin'],
        ];
    }
}
```

## Messages

```
The pan field must be a valid PAN.
Das Feld vat id muss eine gültige Umsatzsteuer-Identifikationsnummer sein.
```

English and German ship with the package. To change a message or add a language, publish the translations:

```bash
php artisan vendor:publish --tag="veil-translations"
```

Then edit `lang/vendor/veil/{locale}/validation.php`:

```php
return [
    'invalid' => 'The :attribute field must be a valid :type.',
    'types' => [
        'IN_PAN' => 'PAN',
        // ...
    ],
];
```

You can also override the message per field as usual:

```php
$request->validate(
    ['pan' => 'veil:in.pan'],
    ['pan.veil' => 'Please check your PAN.'],
);
```

## Outside validation

```php
Veil::isValid('IN_PAN', 'ABCPE1234F'); // true
```
