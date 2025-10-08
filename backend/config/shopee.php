<?php

$profile = env('SHOPEE_ENV');
if ($profile === null) {
    $profile = env('SHOPEE_USE_SANDBOX', false) ? 'sandbox' : 'production';
}

$profile = strtolower((string) $profile) === 'sandbox' ? 'sandbox' : 'production';

$suffix = strtoupper($profile); // SANDBOX | PRODUCTION

$envOrProfile = static function (string $baseKey, $default = null) use ($suffix) {
    $profileKey = $baseKey . '_' . $suffix; // e.g. SHOPEE_PARTNER_ID_SANDBOX
    $value = env($profileKey);
    if ($value !== null && $value !== '') {
        return $value;
    }
    $fallback = env($baseKey, $default);
    return $fallback;
};

return [
    // Selected profile: sandbox | production
    'env' => $profile,

    // Credentials and identifiers (prefer profile-specific vars, fallback to generic)
    'partner_id' => $envOrProfile('SHOPEE_PARTNER_ID'),
    'partner_key' => $envOrProfile('SHOPEE_PARTNER_KEY'),
    'shop_id' => $envOrProfile('SHOPEE_SHOP_ID'),
    'main_account_id' => $envOrProfile('SHOPEE_MAIN_ACCOUNT_ID'),

    // Host selection
    'use_sandbox' => $profile === 'sandbox',

    // OAuth redirect URL (profile-aware)
    'redirect_url' => $envOrProfile('SHOPEE_REDIRECT_URL'),

    // HTTP client timeout
    'timeout' => env('SHOPEE_TIMEOUT', 30),
];
