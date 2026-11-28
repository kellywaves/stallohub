<?php

declare(strict_types=1);

/*
 * The one provider new online payments go through: "moolre" or "paystack" (any case). Left empty,
 * MOOLRE_ENABLED=true still means Moolre, so existing installs keep working; otherwise online
 * payments are off. An unknown value is logged at boot (WarnAboutUnknownPaymentProvider).
 */
$paymentProvider = mb_strtolower(mb_trim((string) env('PAYMENT_PROVIDER'))) ?: (env('MOOLRE_ENABLED') ? 'moolre' : null);

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // 'arkesel' sends real texts; 'log' writes them to the log and the SMS catcher inbox (/sms-catcher).
    'sms' => [
        'driver' => env('SMS_DRIVER', 'arkesel'),
        // Cedis per prepaid credit; one credit sends one SMS segment to one recipient.
        'credit_price' => (string) env('SMS_CREDIT_PRICE', '0.05'),
        // Broadcast texts sent per minute, so Arkesel is never flooded.
        'broadcast_per_minute' => (int) env('SMS_BROADCAST_PER_MINUTE', 300),
    ],

    'arkesel' => [
        'key' => env('ARKESEL_API_KEY'),
        'sender_id' => env('ARKESEL_SENDER_ID', 'StalloHub'),
        'url' => env('ARKESEL_URL', 'https://sms.arkesel.com/api/v2/sms/send'),
    ],

    // Online payments: customers pay into the platform's Moolre wallet; businesses request payouts.
    'moolre' => [
        'enabled' => $paymentProvider === 'moolre',
        'base_url' => env('MOOLRE_BASE_URL', 'https://api.moolre.com'),
        'user' => env('MOOLRE_API_USER'),
        'public_key' => env('MOOLRE_PUBLIC_KEY'),
        // Payouts (transfers) need the private key; collections only the public one.
        'private_key' => env('MOOLRE_PRIVATE_KEY'),
        'webhook_secret' => env('MOOLRE_WEBHOOK_SECRET'),
        'account_number' => env('MOOLRE_ACCOUNT_NUMBER'),

        // Moolre needs an email for every payment link; customers without one get an address on this domain.
        'customer_email_domain' => env('MOOLRE_CUSTOMER_EMAIL_DOMAIN', 'customers.stallohub.com'),

        // Moolre's charge on each payment (percent) and on each payout (cedis); deducted from the vendor's payout.
        'fee_percent' => (float) env('MOOLRE_FEE_PERCENT', 0),
        'transfer_fee' => (string) env('MOOLRE_TRANSFER_FEE', '0'),
    ],

    'payments' => [
        'provider' => $paymentProvider,
    ],

    // Online payments through Paystack, when PAYMENT_PROVIDER=paystack.
    'paystack' => [
        'enabled' => $paymentProvider === 'paystack',
        'secret_key' => env('PAYSTACK_SECRET_KEY'),
        'public_key' => env('PAYSTACK_PUBLIC_KEY'),
        'base_url' => env('PAYSTACK_BASE_URL', 'https://api.paystack.co'),

        // Paystack's charge on each payment (percent) and on each payout (cedis); deducted from the vendor's payout.
        'fee_percent' => (float) env('PAYSTACK_FEE_PERCENT', 0),
        'transfer_fee' => (string) env('PAYSTACK_TRANSFER_FEE', '0'),
    ],

    'payouts' => [
        // Share of each online payment the platform keeps; the rest can be requested as a payout.
        'commission_percent' => (float) env('PLATFORM_COMMISSION_PERCENT', 0),

        // Days after delivery the customer has to report a missing order before the vendor is paid.
        'release_after_days' => (int) env('PAYOUT_RELEASE_AFTER_DAYS', 3),
    ],

    // Linked from the footer of the emails the app sends.
    'social' => [
        'twitter' => env('SOCIAL_TWITTER_URL') ?: 'https://x.com',
        'instagram' => env('SOCIAL_INSTAGRAM_URL') ?: 'https://www.instagram.com',
    ],

];
