<?php

// config for Nawasara/GooglePeople
return [
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect_uri' => env('GOOGLE_REDIRECT_URI'),
        'scope' => 'https://www.googleapis.com/auth/contacts https://www.googleapis.com/auth/userinfo.profile https://www.googleapis.com/auth/userinfo.email openid',
        'auth_endpoint' => env('GOOGLE_AUTH_ENDPOINT'),
        'token_endpoint' => env('GOOGLE_TOKEN_ENDPOINT'),
        'create_contact_endpoint' => env('GOOGLE_PEOPLE_CREATE_CONTACT'),
        'account_email' => env('GOOGLE_ACCOUNT_EMAIL'),
    ],
];
