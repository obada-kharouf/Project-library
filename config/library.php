<?php

return [
    // Bank account readers transfer to (GET /api/payment-info).
    'payment' => [
        'bank_name' => env('PAYMENT_BANK_NAME', ''),
        'account_number' => env('PAYMENT_ACCOUNT_NUMBER', ''),
        'account_holder' => env('PAYMENT_ACCOUNT_HOLDER', ''),
    ],
];
