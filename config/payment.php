<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Payment Gateway
    |--------------------------------------------------------------------------
    |
    | Supported: "billplz", "simulated", "fake"
    |
    */
    'default' => env('PAYMENT_PROVIDER') ?: env('PAYMENT_GATEWAY', 'billplz'),
    'company_test_checkout' => (bool) env('COMPANY_STRIPE_TEST_CHECKOUT', false),
    'live_enabled' => (bool) env('PAYMENT_LIVE_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Payment Environment Mode
    |--------------------------------------------------------------------------
    |
    | "sandbox"   : Safe sandbox mode using Billplz sandbox API
    | "simulated" : Internal simulated payment transitions without network calls
    | "live"      : Real monetary transactions (strictly guarded)
    |
    */
    'mode' => env('PAYMENT_MODE', env('APP_ENV') === 'production' ? 'disabled' : 'sandbox'),
    'sandbox_mode' => env('PAYMENT_MODE', env('APP_ENV') === 'production' ? 'disabled' : 'sandbox') === 'sandbox',

    /*
    |--------------------------------------------------------------------------
    | Strict Security Mode
    |--------------------------------------------------------------------------
    |
    | When true, prevents "live" mode from ever being activated in non-production
    | environments, throwing a runtime exception if misconfigured.
    |
    */
    'strict_mode' => (bool) env('PAYMENT_STRICT_MODE', true),

    /*
    |--------------------------------------------------------------------------
    | External Payment Feature Flag
    |--------------------------------------------------------------------------
    |
    | Master toggle enabling external gateway checkout flows.
    |
    */
    'external_payments_enabled' => (bool) env('EXTERNAL_PAYMENTS_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Gateways Configuration
    |--------------------------------------------------------------------------
    */
    'gateways' => [
        'stripe' => [
            'mode' => env('STRIPE_MODE', 'test'),
            'key' => env('STRIPE_KEY', ''),
            'secret' => env('STRIPE_SECRET', ''),
            'webhook_secret' => env('STRIPE_WEBHOOK_SECRET', ''),
            'webhook_tolerance' => 300,
            'checkout_minutes' => 31,
            'max_amount_cents' => 99999999,
        ],
        'billplz' => [
            'mode' => env('BILLPLZ_MODE', 'sandbox'),
            'api_key' => env('BILLPLZ_API_KEY', ''),
            'collection_id' => env('BILLPLZ_COLLECTION_ID', ''),
            'x_signature_key' => env('BILLPLZ_X_SIGNATURE_KEY', ''),
            'sandbox_url' => env('BILLPLZ_SANDBOX_URL', 'https://www.billplz-sandbox.com/api/'),
            'production_url' => env('BILLPLZ_PRODUCTION_URL', 'https://www.billplz.com/api/'),
            'base_url' => env('BILLPLZ_MODE', 'sandbox') === 'sandbox'
                ? env('BILLPLZ_SANDBOX_URL', 'https://www.billplz-sandbox.com/api/')
                : env('BILLPLZ_PRODUCTION_URL', 'https://www.billplz.com/api/'),
            'timeout_seconds' => (int) env('BILLPLZ_TIMEOUT', 15),
            'retry_attempts' => (int) env('BILLPLZ_RETRIES', 2),
            // Payment Order collection for refunds if configured
            'po_collection_id' => env('BILLPLZ_PO_COLLECTION_ID', ''),
        ],
        'simulated' => [
            'enabled' => (bool) env('SIMULATED_PAYMENT_ENABLED', env('APP_ENV') !== 'production'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Malaysian Tax Configuration (SST & e-Invoice Readiness)
    |--------------------------------------------------------------------------
    |
    | Configurable financial fields for Malaysian sales and service tax.
    | Defaults to 0% / unregistered unless company finance provides credentials.
    |
    */
    'tax' => [
        'sst_registered' => (bool) env('TAX_SST_REGISTERED', false),
        'sst_rate_percent' => (float) env('TAX_SST_RATE', 0.0),
        'sst_number' => env('TAX_SST_NUMBER', ''),
        'einvoice_ready' => (bool) env('TAX_EINVOICE_READY', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Official Receipt Settings
    |--------------------------------------------------------------------------
    |
    | Approved company details rendered on generated PDF payment receipts.
    |
    */
    'receipts' => [
        'prefix' => env('RECEIPT_PREFIX', 'RCP-'),
        'company_name' => env('RECEIPT_COMPANY_NAME', 'MIROS Training Portal'),
        'company_reg_no' => env('RECEIPT_COMPANY_REG_NO', ''),
        'company_address' => env('RECEIPT_COMPANY_ADDRESS', ''),
        'company_phone' => env('RECEIPT_COMPANY_PHONE', ''),
        'company_email' => env('RECEIPT_COMPANY_EMAIL', ''),
        'watermark_sandbox' => 'TEST RECEIPT — NOT VALID FOR PAYMENT',
    ],
];
