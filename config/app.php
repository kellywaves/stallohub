<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'Laravel'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. The timezone
    | is set to "UTC" by default as it is suitable for most use cases.
    |
    */

    'timezone' => 'UTC',

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', '')),
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache", "array"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Support
    |--------------------------------------------------------------------------
    |
    | Where shoppers and businesses reach StalloHub. Shown on the help, legal and
    | order pages, in the site footer, and in the dashboard.
    |
    */

    'support_email' => env('SUPPORT_EMAIL', 'stallohub@proton.me'),

    /*
    |--------------------------------------------------------------------------
    | Monthly Subscription
    |--------------------------------------------------------------------------
    |
    | Businesses pay a monthly fee by mobile money to the account below,
    | with their shop name as the reference, outside the app. The details
    | are printed in the application messages and on the site so an
    | agent's call never comes as a surprise. A store whose fee is more
    | than grace_days overdue is paused until a payment is recorded.
    |
    */

    'subscription' => [
        'monthly_fee' => env('SUBSCRIPTION_MONTHLY_FEE', '50'),
        'currency' => 'GHS',
        'grace_days' => (int) env('SUBSCRIPTION_GRACE_DAYS', 14),
        'pay_to_number' => env('SUBSCRIPTION_PAY_TO_NUMBER', '0592348450'),
        'pay_to_name' => env('SUBSCRIPTION_PAY_TO_NAME', 'Osei Junior Kyeremeh'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Super Admin
    |--------------------------------------------------------------------------
    |
    | Credentials for the super admin account created by the user seeder.
    |
    */

    'super_admin' => [
        'email' => env('SUPER_ADMIN_EMAIL', 'superadmin@zestcourier.com'),
        'name' => env('SUPER_ADMIN_NAME', 'Super Admin'),
        'phone' => env('SUPER_ADMIN_PHONE', '+233200000000'),
        'password' => env('SUPER_ADMIN_PASSWORD', 'password'),
    ],

];
