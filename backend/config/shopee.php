<?php

return [
    'partner_id' => env('SHOPEE_PARTNER_ID'),
    'partner_key' => env('SHOPEE_PARTNER_KEY'),
    'shop_id' => env('SHOPEE_SHOP_ID'),
    'main_account_id' => env('SHOPEE_MAIN_ACCOUNT_ID'),
    'use_sandbox' => (bool) env('SHOPEE_USE_SANDBOX', false),
    'redirect_url' => env('SHOPEE_REDIRECT_URL'),
    'timeout' => env('SHOPEE_TIMEOUT', 30),
];
