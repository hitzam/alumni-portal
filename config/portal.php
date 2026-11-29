<?php

return [
    // Shown in the footer and in emails to members.
    'contact_email' => env('PORTAL_CONTACT_EMAIL'),

    // First admin account, created by `php artisan db:seed --class=AdminSeeder`.
    'admin' => [
        'name' => env('PORTAL_ADMIN_NAME', 'Portal Admin'),
        'email' => env('PORTAL_ADMIN_EMAIL'),
        'password' => env('PORTAL_ADMIN_PASSWORD'),
    ],
];
