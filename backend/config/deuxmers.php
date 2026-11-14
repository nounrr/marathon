<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Langues prises en charge
    |--------------------------------------------------------------------------
    | fr (par défaut), ar, ary (darija en écriture arabe), en, es.
    */
    'locales' => ['fr', 'ar', 'ary', 'en', 'es'],

    'rtl_locales' => ['ar', 'ary'],

    'default_locale' => 'fr',

    'timezone' => 'Africa/Casablanca',

    'currency' => 'MAD',

    /*
    | Compte super admin créé par le seeder (valeurs lues dans .env).
    */
    'super_admin' => [
        'name' => env('SUPER_ADMIN_NAME', 'Super Admin'),
        'email' => env('SUPER_ADMIN_EMAIL'),
        'password' => env('SUPER_ADMIN_PASSWORD'),
    ],

];
