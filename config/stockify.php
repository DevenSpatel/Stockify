<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Single Administrator Provisioning
    |--------------------------------------------------------------------------
    |
    | Used exclusively by the AdminSeeder to provision the single admin
    | account from environment configuration without hardcoding secrets.
    |
    */

    'admin' => [
        'name' => env('ADMIN_NAME', 'Stockify Administrator'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Currency & Monetary Formatting
    |--------------------------------------------------------------------------
    |
    | Defines the application currency and Indian numbering system locale
    | used across catalog pricing, valuation metrics, and report exports.
    |
    */

    'currency' => [
        'code' => 'INR',
        'symbol' => '₹',
        'locale' => 'en_IN',
    ],

];
