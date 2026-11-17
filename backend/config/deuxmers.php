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
    | Lien profond de l'app mobile (retour après paiement).
    */
    'app_scheme' => env('APP_MOBILE_SCHEME', 'deuxmers'),

    /*
    | Règles métier configurables.
    */
    'reservation_minutes' => (int) env('RESERVATION_MINUTES', 20),
    'waitlist_hours' => (int) env('WAITLIST_HOURS', 48),
    'certificate_reminder_days' => [30, 14, 7],
    'signed_url_minutes' => 10,
    'qr_ttl_days' => 365,
    'points_per_shift' => (int) env('VOLUNTEER_POINTS_PER_SHIFT', 10),
    'shifts_per_free_bib' => (int) env('VOLUNTEER_SHIFTS_PER_FREE_BIB', 2),
    'retention' => [
        'certificates_months' => (int) env('RETENTION_CERTIFICATES_MONTHS', 3),
        'chat_months' => (int) env('RETENTION_CHAT_MONTHS', 6),
        'group_channel_archive_days' => 30,
    ],

    'payment' => [
        'gateway' => env('PAYMENT_GATEWAY', 'fake'),
        'cmi' => [
            'client_id' => env('CMI_CLIENT_ID'),
            'store_key' => env('CMI_STORE_KEY'),
            'gateway_url' => env('CMI_GATEWAY_URL', 'https://testpayment.cmi.co.ma/fim/est3Dgate'),
        ],
    ],

    /*
    | Compte super admin créé par le seeder (valeurs lues dans .env).
    */
    // Mot de passe des comptes du seeder de démonstration (jamais en production).
    'demo_password' => env('DEMO_PASSWORD', 'password'),

    'super_admin' => [
        'name' => env('SUPER_ADMIN_NAME', 'Super Admin'),
        'email' => env('SUPER_ADMIN_EMAIL'),
        'password' => env('SUPER_ADMIN_PASSWORD'),
    ],

];
