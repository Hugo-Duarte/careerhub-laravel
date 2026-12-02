<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Demo user
    |--------------------------------------------------------------------------
    |
    | Credentials for the single MVP account, created explicitly with
    | `php artisan db:seed --class=DemoUserSeeder` in local and testing
    | environments only. There are deliberately no default values: supply
    | them through the git-ignored .env file (ADR 0005).
    |
    */

    'demo_user' => [
        'name' => env('DEMO_USER_NAME'),
        'email' => env('DEMO_USER_EMAIL'),
        'password' => env('DEMO_USER_PASSWORD'),
    ],

];
