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

];
