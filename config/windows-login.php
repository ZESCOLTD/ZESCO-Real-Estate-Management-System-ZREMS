<?php

return [
    'enabled' => (bool) env('WINDOWS_LOGIN_ENABLED', false),
    'ca_file' => env('LDAP_CA_FILE'),

    'ldap' => [
        'hosts' => array_values(array_filter(array_map('trim', explode(',', (string) env('LDAP_HOST', ''))))),
        'base_dn' => env('LDAP_BASE_DN', ''),
        'username' => env('LDAP_USERNAME', ''),
        'password' => env('LDAP_PASSWORD', ''),
        'port' => (int) env('LDAP_PORT', 636),
        'timeout' => (int) env('LDAP_TIMEOUT', 5),
        'use_tls' => (bool) env('LDAP_TLS', true),
        'use_starttls' => (bool) env('LDAP_STARTTLS', false),
        'follow_referrals' => false,
    ],
];
