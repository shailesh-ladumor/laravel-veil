# Supported identifiers

How to read the tables:

- **Accepted forms**: the formats found in text. Separators shown are the ones allowed.
- **Score**: confidence without / with a context word nearby (see [Configuration](configuration.md#min_confidence)). "context required" means nothing is reported without a context word.
- **Example**: made-up values that pass the checks. Use them in your own tests.

Every check digit algorithm is ported from [python-stdnum](https://github.com/arthurdejong/python-stdnum) or the official specification; the source is cited in each detector's code.

## Global

| Type | Accepted forms | Check | Score | Example |
|---|---|---|---|---|
| `EMAIL` | `name@domain.tld` | Pragmatic RFC 5322 pattern, length limits | 0.95 | `jane.doe@example.com` |
| `CREDIT_CARD` | 12–19 digits; groups split by spaces or dashes | Luhn, known IIN ranges and lengths | 0.95 / 1.0 | `4111 1111 1111 1111` |
| `IBAN` | Country, check digits, BBAN; compact or in groups of 4 | Length per country (SWIFT registry), ISO 7064 Mod 97-10 | 0.95 / 1.0 | `DE28 6910 3889 0340 7816 97` |
| `IP_ADDRESS` (off by default) | IPv4, IPv6 | `filter_var` | 0.7 / 0.85 | `192.0.2.44` |
| `SECRET` (`secrets`) | API keys, tokens, private keys, passwords; see below | Published prefix and length, or a label next to the value | 0.85–1.0 | `DB_PASSWORD=<SECRET_1>` |

Card schemes recognised: Visa, Mastercard (incl. 2-series), American Express, Discover, JCB, Diners Club, UnionPay, RuPay, Mir, Maestro.

### Secrets

Keys pasted into a prompt or written to a log. Every match is typed `SECRET`, so the model sees `<SECRET_1>`. Turn it on with `secrets` in `global` (it is in the default config since v0.5; add it to a config you published earlier).

| Found by its format (0.95) | Found by its label (0.85–0.95) |
|---|---|
| Anthropic `sk-ant-…`, OpenAI `sk-…` / `sk-proj-…` | AWS secret access key after `aws_secret_access_key` |
| Stripe `sk_live_…`, `rk_live_…`, `whsec_…` (and `_test_`) | `Authorization: Bearer …` |
| AWS access key ID `AKIA…` / `ASIA…` | The password in `scheme://user:password@host` (0.9) |
| GitHub `ghp_…`, `gho_…`, `ghs_…`, `github_pat_…`; GitLab `glpat-…` | A value after `password`, `secret`, `token`, `api_key`, `access_key` or `private_key` in `.env`, JSON, YAML or a query string, e.g. `DB_PASSWORD=…`, `"client_secret": "…"` |
| Slack `xoxb-…` / `xoxp-…` and webhook URLs; Google `AIza…` | |
| Hugging Face `hf_…`, Groq `gsk_…`, xAI `xai-…` | |
| SendGrid `SG.….…`, npm `npm_…`, Shopify `shpat_…` | |
| The Laravel `APP_KEY` (`base64:…`), JSON Web Tokens (`eyJ….eyJ….…`) | |
| PEM and PGP private key blocks, `-----BEGIN … PRIVATE KEY-----` to `-----END …-----` (1.0) | |

Only the value is masked: `DB_PASSWORD=<SECRET_1>`, `mysql://app:<SECRET_1>@db/app`. A labelled value needs at least 8 characters and a digit or a symbol, so prose such as "password: forgotten" is left alone, and references such as `${DB_PASSWORD}` are skipped. `Veil::isValid('SECRET', $value)` and the `veil:secret` rule accept only keys with a known format.

Generic high-entropy strings without a prefix or a label are not detected: they collide with hashes, IDs and file names. Add your own key format with a [custom pattern](configuration.md#patterns).

### Your own identifiers

Customer IDs, employee codes or any other format of your app: add a regex to [`patterns`](configuration.md#patterns) and it is masked like a built-in type, as `<CUSTOMER_ID_1>`.

## India (`IN`)

| Type | Accepted forms | Check | Score | Example |
|---|---|---|---|---|
| `IN_AADHAAR` | `XXXXXXXXXXXX`, `XXXX XXXX XXXX`, `XXXX-XXXX-XXXX` | 12 digits, first 2–9, not a palindrome, Verhoeff | 0.95 / 1.0 | `3486 1770 0978` |
| `IN_PAN` | `AAAAA9999A` (upper case) | 4th letter is a holder type (A B C F G H J K L P T), digits not `0000` | 0.7 / 0.85 | `ABCPE1234F` |
| `IN_GSTIN` | 15 characters | State code, embedded valid PAN, `Z` in position 14, Luhn mod 36 | 0.95 / 1.0 | `27ABCPE1234F6Z6` |
| `IN_UPI` | `handle@psp` | Known PSP handle (okhdfcbank, ybl, paytm, upi, …) **or** a context word | 0.9 / 0.85 | `ravi.k@okhdfcbank` |
| `IN_IFSC` | `AAAA0XXXXXX` | Format | 0.6 / 0.85 | `ABCD0123456` |
| `IN_MOBILE` | `+91`, `0091`, `91 ` or `0` prefix optional; `98765 43210`, `98765-43210`, `987 654 3210` | 10 digits starting 6–9 | 0.7 / 0.85 (bare 10 digits: 0.5) | `+91 90000 00000` |
| `IN_VOTER_ID` | `AAA9999999` | Luhn over the digits | context required (1.0) | `GNX4428736` |
| `IN_PASSPORT` | `A9999999`, `A 9999999` (upper case) | Format only, digits not `0000000` | context required (0.85) | `passport A1234567` |
| `IN_DRIVING_LICENCE` | `SS RR YYYY NNNNNNN` with optional spaces or dashes: `MH1420110012345`, `MH14 20110012345`, `MH-14-2011-0012345` | Known state code, RTO not `00`, year 1950 to this year, serial not `0000000` | 0.7 / 0.85 | `MH14 20110012345` |

There is no check digit in passport and driving licence numbers, so a passport number is only masked next to a word such as "passport", and only the national licence format is detected (older state-specific formats are not). A vehicle number such as `MH 12 AB 1234` is never taken for a licence.

The masked Aadhaar form `XXXX XXXX 1234` is never detected again. A PAN inside a GSTIN is reported as the GSTIN only. An e-mail address (with a dotted domain) is never reported as a UPI ID.

## United States (`US`)

| Type | Accepted forms | Check | Score | Example |
|---|---|---|---|---|
| `US_SSN` | `AAA-GG-SSSS`; `AAA GG SSSS` or 9 digits need context | Area not 000, 666 or 9xx; group not 00; serial not 0000; known sample numbers rejected | 0.7 / 0.85 | `123-45-6789` |
| `US_ITIN` | `9XX-GG-XXXX`; without dashes needs context | Group 50–65, 70–88, 90–92 or 94–99 (IRS); advertising block 987-65-432x rejected | 0.7 / 0.85 | `919-59-2169` |
| `US_EIN` | `NN-NNNNNNN` or 9 digits | Prefix assigned by the IRS | context required (0.85) | `06-8978843` |
| `US_PHONE` | `(415) 555-0132`, `415-555-0132`, `415.555.0132`, `+1 415 555 0132`, `+14155550132` | NANP: area code and exchange start 2–9, not N11 | 0.7 / 0.85 (bare 10 digits: 0.5) | `(415) 555-0132` |

## Germany (`DE`)

| Type | Accepted forms | Check | Score | Example |
|---|---|---|---|---|
| `DE_TAX_ID` | 11 digits; `NN NNN NNN NNN` or `/` groups | First digit not 0; in the first 10 digits exactly one digit appears 2 or 3 times; ISO 7064 Mod 11,10 | 0.95 / 1.0 | `88735496204` |
| `DE_VAT` | `DE` + 9 digits; `DE 741 815 917` | First digit not 0, ISO 7064 Mod 11,10 | 0.95 / 1.0 | `DE741815917` |
| `DE_PHONE` | `+49 30 12345678`, `+49 (0)30 1234567`, `0049 …`, `0151 23456789`, `030/1234567` | National number of 6–11 digits | 0.7 for +49 or mobile (015x–017x) / 0.85; other national numbers 0.5 | `+49 151 23456789` |

## United Kingdom (`GB`)

| Type | Accepted forms | Check | Score | Example |
|---|---|---|---|---|
| `GB_NINO` | `AB123456C`, `AB 12 34 56 C` (upper case) | Prefix letters allowed by HMRC (no D, F, I, Q, U, V; second letter not O; not BG, GB, KN, NK, NT, TN, ZZ), suffix A–D | 0.7 / 0.85 | `AB 12 34 56 C` |
| `GB_UTR` | 10 digits; `12345 67890`; optional trailing `K` | First digit is a check digit over the other nine | context required (1.0) | `UTR 1955839661` |
| `GB_SORT_CODE` | `12-34-56`, `12 34 56`, `123456` | Format, not `000000` | context required (0.85) | `sort code 12-34-56` |
| `GB_PHONE` | `+44 7700 900123`, `+44 (0)20 7946 0018`, `0044 …`, `07700 900123`, `(020) 7946 0018` | Mobile `07` + 9 digits; `02`/`03` + 8; `01` + 7–8 | 0.7 for +44, mobiles or a bracketed area code / 0.85; other national numbers 0.5 | `+44 7700 900123` |

## Brazil (`BR`)

| Type | Accepted forms | Check | Score | Example |
|---|---|---|---|---|
| `BR_CPF` | `000.000.000-00` or 11 digits | Two mod 11 check digits, not one repeated digit | 0.95 / 1.0 | `123.456.789-09` |
| `BR_CNPJ` | `00.000.000/0000-00` or 14 characters; the first 12 may be letters (alphanumeric CNPJ, from July 2026) | Two mod 11 check digits (letters count as ASCII − 48) | 0.95 / 1.0; alphanumeric without dots or slash: context required | `11.222.333/0001-81`, `12.ABC.345/01DE-35` |
| `BR_PIX` | Random Pix key (UUID), any case | UUID format | context required (0.85) | `pix 123e4567-e89b-42d3-a456-426614174000` |
| `BR_PHONE` | `+55 11 91234-5678`, `(11) 91234-5678`, `(011) …`, `21 3456-7890` | Area code without 0; mobile `9` + 8 digits, landline 8 digits starting 2–5 | 0.7 / 0.85; bare digits 0.5 | `(11) 91234-5678` |

Pix keys that are a CPF, CNPJ or e-mail address are found by those detectors. A CNPJ is reported as the CNPJ only, never as a CPF inside it.

## Indonesia (`ID`)

| Type | Accepted forms | Check | Score | Example |
|---|---|---|---|---|
| `ID_NIK` | 16 digits | Province code, regency and district not `00`, birth date `DDMMYY` (day + 40 for women), serial not `0000` | context required (0.85) | `NIK 3201014101900001` |
| `ID_NPWP` | `01.234.567.8-901.000`, 15 digits, or 16 digits with a leading `0` | Luhn check in the 9th digit | 0.95 / 1.0; without dots: context required | `01.234.567.4-901.000` |
| `ID_PHONE` | `+62 812-3456-7890`, `0062 …`, `0812 3456 7890` | Mobile: `8` + 8–11 digits (landlines are not detected) | 0.7 / 0.85 | `0812 3456 7890` |

There is no check digit in a NIK, and some 16-digit NIKs also pass the card check: those are still masked, but labelled `CREDIT_CARD`. Individuals now use their NIK as NPWP; that form is found as `ID_NIK`.

## France (`FR`)

| Type | Accepted forms | Check | Score | Example |
|---|---|---|---|---|
| `FR_NIR` | 15 characters, `1 85 05 78 006 084 36` or compact; department `2A`/`2B` | First digit 1, 2, 3, 4, 7 or 8; key = 97 − (number mod 97), with 2A/2B as 19/18 | 0.95 / 1.0 | `2 95 10 99 126 111 93` |
| `FR_SIREN` | 9 digits, `732 829 320` | Luhn | context required (1.0) | `SIREN 732 829 320` |
| `FR_SIRET` | 14 digits, `732 829 320 00074` | Luhn over the SIREN and the whole number (La Poste: digit sum mod 5) | context required (1.0) | `SIRET 732 829 320 00074` |
| `FR_PHONE` | `06 12 34 56 78`, `06.12.34.56.78`, `0612345678`, `+33 6 12 34 56 78`, `+33 (0)1 23 45 67 89` | 9 digits after the 0, first 1–7 or 9 (no 08 numbers); one kind of separator | 0.7 for +33, mobiles or separated pairs / 0.85; bare landline digits 0.5 | `06 12 34 56 78` |

A SIRET is reported as the SIRET only, never as the SIREN inside it.

## Netherlands (`NL`)

| Type | Accepted forms | Check | Score | Example |
|---|---|---|---|---|
| `NL_BSN` | `123456782`, `1234.56.782`, `123 456 782` | 11-proof | context required (1.0) | `BSN 123456782` |
| `NL_KVK` | 8 digits | Format | context required (0.85) | `KvK 12345678` |
| `NL_PHONE` | `06-12345678`, `06 1234 5678`, `+31 6 12345678`, `020-123 4567` | Mobile `06`, geographic or `084`–`088`; no 0800/090x | 0.7 for +31 or mobiles / 0.85; other national numbers 0.5 | `+31 6 12345678` |

## Turkey (`TR`)

| Type | Accepted forms | Check | Score | Example |
|---|---|---|---|---|
| `TR_TCKN` | 11 digits, first not 0 | Two check digits | 0.95 / 1.0 | `10000000146` |
| `TR_VKN` | 10 digits | Check digit | context required (1.0) | `VKN 4540536920` |
| `TR_PHONE` | `0532 123 45 67`, `(0532) 123 45 67`, `+90 532 123 45 67` | 10 digits after the 0, area or mobile code 2xx–5xx or 850 | 0.7 for +90 or mobiles / 0.85; landlines 0.5 | `0532 123 45 67` |

## Australia (`AU`)

| Type | Accepted forms | Check | Score | Example |
|---|---|---|---|---|
| `AU_TFN` | 9 digits, `123 456 782` (8-digit TFNs are not detected) | Weighted sum mod 11 | context required (1.0) | `TFN 123 456 782` |
| `AU_ABN` | `51 824 753 556`, or 11 digits | Weighted sum mod 89 | 0.95 / 1.0; without spaces: context required | `51 824 753 556` |
| `AU_MEDICARE` | `2123 45670 1`, optional IRN (`2123 45670 1/1`) | First digit 2–6, check digit in 9th place | context required (1.0) | `Medicare 2123 45670 1` |
| `AU_PHONE` | `0412 345 678`, `(02) 9876 5432`, `+61 412 345 678`, `+61 (0)2 9876 5432` | Mobile `04` or area code 02, 03, 07, 08 + 8 digits | 0.7 for +61, mobiles or a bracketed area code / 0.85; other landlines 0.5 | `0412 345 678` |

## Spain (`ES`)

| Type | Accepted forms | Check | Score | Example |
|---|---|---|---|---|
| `ES_DNI` | `12345678Z`, `12.345.678-Z`, lower-case letter | Letter = number mod 23 | 0.95 / 1.0 | `12345678Z` |
| `ES_NIE` | `X1234567L`, `X-1234567-L` (X, Y or Z) | Same letter rule, with X/Y/Z as 0/1/2 | 0.95 / 1.0 | `X1234567L` |
| `ES_CIF` | `B12345674`, `Q2826000H` | Luhn digit, or as a letter for some organisation types | context required (1.0) | `CIF B12345674` |
| `ES_PHONE` | `+34 612 345 678`, `0034 …`, `612 34 56 78`, `91 123 45 67` | 9 digits starting 6–9; no 80x/90x | 0.7 for +34 / 0.85; national numbers 0.5 | `+34 612 345 678` |

Spanish numbers have no trunk 0, so a national number looks like any 9-digit number and needs a context word.

## Italy (`IT`)

| Type | Accepted forms | Check | Score | Example |
|---|---|---|---|---|
| `IT_CODICE_FISCALE` | 16 characters, any case, omocodia letters allowed | Check letter, month letter, day 1–31 or 41–71 | 0.95 / 1.0 | `RSSMRA85T10A562S` |
| `IT_PARTITA_IVA` | 11 digits, or `IT` + 11 digits | Luhn, tax office 001–100, 120, 121, 888, 999 | 0.95 / 1.0; without `IT`: context required | `IT00743110157` |
| `IT_PHONE` | `+39 312 345 6789`, `312 345 6789`, `06 1234 5678`, `+39 06 1234 5678` | Mobile `3` + 8–9 digits, or landline `0` + 5–10 digits | 0.7 for +39 / 0.85; national with separators 0.6; bare digits 0.5 | `+39 312 345 6789` |

## Canada (`CA`)

| Type | Accepted forms | Check | Score | Example |
|---|---|---|---|---|
| `CA_SIN` | `130 692 544`, `130-692-544`, 9 digits | Luhn, first digit not 0 or 8 | context required (1.0) | `SIN 130 692 544` |
| `CA_BN` | `123456782 RT0001`, or 9 digits | Luhn | 0.95 / 1.0; without a program account: context required | `123456782 RT0001` |
| `CA_PHONE` | `(416) 555-0123`, `416-555-0123`, `+1 604 555 0123` | NANP number with a Canadian area code | 0.7 / 0.85; bare 10 digits 0.5 | `(416) 555-0123` |

With the US pack also on, a Canadian number gets the type of whichever pack comes first in `countries`.

## Mexico (`MX`)

| Type | Accepted forms | Check | Score | Example |
|---|---|---|---|---|
| `MX_CURP` | 18 characters | Check digit, birth date, state code | 0.95 / 1.0 | `BOXW310820HNERXN09` |
| `MX_RFC` | 13 characters (person) or 12 (company) | Date; check digit raises the score | 0.95 / 1.0 with a correct check digit, else 0.6 / 0.85 | `GODE561231GR8` |
| `MX_PHONE` | `+52 55 1234 5678`, `+52 1 55 …`, `0052 …`, `55 1234 5678` | 10 digits | 0.7 for +52 / 0.85; national numbers 0.5 | `+52 55 1234 5678` |

Some older RFCs carry a wrong check digit, so a valid date is enough for an RFC to count.

## Default context words

Matched case-insensitively, as whole words, within about 40 characters before or after a value. Override per type with [`context_words`](configuration.md#context_words).

| Type | Words |
|---|---|
| `CREDIT_CARD` | card, credit card, debit card, card number, cc, visa, mastercard, amex, rupay, kreditkarte, karte, कार्ड |
| `IBAN` | iban, account, bank account, konto, kontonummer, bankverbindung, खाता |
| `IP_ADDRESS` | ip, ip address, ipv4, ipv6, IP-Adresse, host, client |
| `IN_AADHAAR` | aadhaar, aadhar, adhaar, uidai, uid, आधार, ஆதார், ఆధార్, আধার, આધાર |
| `IN_PAN` | pan, pan card, pan no, permanent account number, income tax, पैन, पैन कार्ड, स्थायी खाता संख्या |
| `IN_GSTIN` | gst, gstin, gst no, gst number, gstn, जीएसटी |
| `IN_UPI` | upi, upi id, vpa, gpay, google pay, phonepe, paytm, bhim, यूपीआई |
| `IN_IFSC` | ifsc, ifsc code, ifs code, branch code, आईएफएससी |
| `IN_MOBILE` | mobile, mob, phone, ph, cell, contact, call, whatsapp, sms, tel, मोबाइल, फ़ोन, फोन, संपर्क |
| `IN_VOTER_ID` | voter, voter id, voter card, epic, epic no, election card, electoral, मतदाता, वोटर, मतदाता पहचान पत्र |
| `IN_PASSPORT` | passport, passport no, passport number, पासपोर्ट, पासपोर्ट नंबर |
| `IN_DRIVING_LICENCE` | driving licence, driving license, licence, license, licence no, license no, dl, dl no, dl number, ड्राइविंग लाइसेंस, लाइसेंस |
| `US_SSN` | ssn, social security, social security number, social security no, ss#, ss #, ssn# |
| `US_ITIN` | itin, taxpayer identification, individual taxpayer, tin, tax id |
| `US_EIN` | ein, fein, employer identification, employer id, federal tax id, tax id, tin, irs number |
| `US_PHONE` | phone, tel, telephone, cell, mobile, call, text, sms, fax, contact, ph |
| `DE_TAX_ID` | steuer-id, steuerid, steuer-idnr, steuer id, idnr, steueridentifikationsnummer, identifikationsnummer, steuerliche identifikationsnummer, tax id, tin |
| `DE_VAT` | ust-idnr, ust-id, ustid, ust id, umsatzsteuer-identifikationsnummer, umsatzsteuer, vat, vat id, vat number |
| `DE_PHONE` | telefon, tel, tel., telefonnummer, rufnummer, handy, mobil, mobilnummer, fax, phone, mobile, call, kontakt, erreichbar |
| `GB_NINO` | national insurance, national insurance number, ni number, ni no, nino, nin |
| `GB_UTR` | utr, unique taxpayer reference, taxpayer reference, self assessment, tax reference, hmrc |
| `GB_SORT_CODE` | sort code, sort-code, sortcode, sort no |
| `BR_CPF` | cpf, cadastro de pessoas físicas, cadastro de pessoa física, cadastro de pessoas fisicas |
| `BR_CNPJ` | cnpj, cadastro nacional da pessoa jurídica, cadastro nacional da pessoa juridica |
| `BR_PIX` | pix, chave pix, chave aleatória, chave aleatoria, chave |
| `ID_NIK` | nik, nomor induk kependudukan, ktp, e-ktp, no ktp, nomor ktp, kartu tanda penduduk |
| `ID_NPWP` | npwp, nomor pokok wajib pajak, wajib pajak, nomor pajak |
| `GB_PHONE` | phone, tel, telephone, mobile, mob, call, ring, text, sms, contact, whatsapp, landline |
| `BR_PHONE` | telefone, tel, fone, celular, cel, whatsapp, zap, contato, ligar, ligue, phone, mobile |
| `ID_PHONE` | telepon, telp, tlp, hp, no hp, nomor hp, ponsel, handphone, wa, whatsapp, hubungi, kontak, phone, mobile |
| `FR_NIR` | nir, numéro de sécurité sociale, numero de securite sociale, sécurité sociale, securite sociale, sécu, insee, numéro insee, carte vitale, n° ss, social security |
| `FR_SIREN` | siren, n° siren, numéro siren, numero siren, rcs |
| `FR_SIRET` | siret, n° siret, numéro siret, numero siret |
| `NL_BSN` | bsn, burgerservicenummer, burger service nummer, sofinummer, sofi-nummer, citizen service number |
| `NL_KVK` | kvk, kvk-nummer, kvk nummer, kvknummer, kamer van koophandel, handelsregister, chamber of commerce |
| `TR_TCKN` | tc kimlik, t.c. kimlik, tc kimlik no, kimlik no, kimlik numarası, kimlik numarasi, tckn, tc no, t.c. no, nüfus, turkish id |
| `TR_VKN` | vkn, vergi kimlik, vergi kimlik no, vergi no, vergi numarası, vergi numarasi, tax id, tax number |
| `AU_TFN` | tfn, tax file number, tax file no, tax file |
| `AU_ABN` | abn, australian business number, business number |
| `AU_MEDICARE` | medicare, medicare card, medicare number, medicare no |
| `FR_PHONE` | téléphone, telephone, tél, tel, portable, mobile, fixe, numéro, numero, appeler, appelez, joindre, contact, whatsapp, phone |
| `NL_PHONE` | telefoon, telefoonnummer, tel, mobiel, mobiele nummer, gsm, bellen, bel, whatsapp, contact, phone, mobile |
| `TR_PHONE` | telefon, tel, cep, cep telefonu, gsm, numara, numarası, numarasi, ara, arayın, arayin, iletişim, iletisim, whatsapp, phone, mobile |
| `AU_PHONE` | phone, ph, tel, telephone, mobile, mob, call, ring, text, sms, contact, whatsapp, landline |
| `ES_DNI` | dni, nif, documento nacional de identidad, documento de identidad, número de identificación fiscal, numero de identificacion fiscal, national id |
| `ES_NIE` | nie, nif, número de identidad de extranjero, numero de identidad de extranjero, tarjeta de residencia, residence card, foreigner id |
| `ES_CIF` | cif, nif, código de identificación fiscal, codigo de identificacion fiscal, empresa, sociedad, razón social, razon social, company, tax id, vat |
| `ES_PHONE` | teléfono, telefono, tel, tlf, tfno, móvil, movil, celular, fijo, llamar, llámame, llamame, contacto, whatsapp, phone, mobile |
| `IT_CODICE_FISCALE` | codice fiscale, cod. fiscale, cod. fisc., c.f., cf, tessera sanitaria, fiscal code, tax code |
| `IT_PARTITA_IVA` | partita iva, p.iva, p. iva, p.i., piva, iva, vat, vat number, codice fiscale |
| `IT_PHONE` | telefono, tel, cellulare, cell, numero, fisso, chiamare, chiamami, contatto, whatsapp, phone, mobile |
| `CA_SIN` | sin, social insurance number, social insurance no, nas, numéro d'assurance sociale, numero d'assurance sociale, assurance sociale |
| `CA_BN` | bn, business number, business no, gst, hst, gst/hst, gst number, hst number, cra, numéro d'entreprise, numero d'entreprise, tps, tvh |
| `CA_PHONE` | phone, tel, telephone, téléphone, cell, cellulaire, mobile, call, text, sms, fax, contact, ph |
| `MX_CURP` | curp, clave única de registro de población, clave unica de registro de poblacion, clave única, clave unica |
| `MX_RFC` | rfc, registro federal de contribuyentes, clave rfc, sat, homoclave, tax id |
| `MX_PHONE` | teléfono, telefono, tel, celular, cel, móvil, movil, whatsapp, llamar, llámame, llamame, contacto, phone, mobile |

## When findings overlap

The longer value wins; on equal length the higher score wins. So a GSTIN beats the PAN inside it, an IBAN beats the digit runs inside it, and a card number beats any phone-like digits inside it.
