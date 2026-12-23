<?php

declare(strict_types=1);

return [
    'invalid' => 'The :attribute field must be a valid :type.',

    'types' => [
        'EMAIL' => 'e-mail address',
        'CREDIT_CARD' => 'card number',
        'IBAN' => 'IBAN',
        'IP_ADDRESS' => 'IP address',
        'IN_AADHAAR' => 'Aadhaar number',
        'IN_PAN' => 'PAN',
        'IN_GSTIN' => 'GSTIN',
        'IN_UPI' => 'UPI ID',
        'IN_IFSC' => 'IFSC code',
        'IN_MOBILE' => 'Indian mobile number',
        'IN_VOTER_ID' => 'voter ID (EPIC) number',
        'IN_PASSPORT' => 'passport number',
        'IN_DRIVING_LICENCE' => 'driving licence number',
        'US_SSN' => 'Social Security number',
        'US_ITIN' => 'ITIN',
        'US_EIN' => 'EIN',
        'US_PHONE' => 'US phone number',
        'DE_TAX_ID' => 'tax identification number (Steuer-IdNr.)',
        'DE_VAT' => 'VAT ID (USt-IdNr.)',
        'DE_PHONE' => 'German phone number',
        'GB_NINO' => 'National Insurance number',
        'GB_UTR' => 'Unique Taxpayer Reference (UTR)',
        'GB_SORT_CODE' => 'sort code',
        'BR_CPF' => 'CPF',
        'BR_CNPJ' => 'CNPJ',
        'BR_PIX' => 'Pix key',
        'ID_NIK' => 'NIK',
        'ID_NPWP' => 'NPWP',
    ],
];
