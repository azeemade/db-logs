<?php

return [
    'enabled' => env('DB_LOGS_ENABLED', true),
    'table_name' => env('DB_LOGS_TABLE', 'db_logs'),

    // Inbound (User Requests)
    'inbound' => [
        'enabled' => true,
        // Options: 'all', 'errors_only' (non-2xx), 'none'
        'log_level' => 'errors_only',
        'exclude_paths' => ['api/health', 'nova*', 'telescope*'],
    ],

    // Outbound (HTTP Client)
    'outbound' => [
        'enabled' => true,
        // Options: 'all', 'errors_only', 'success_only'
        'log_level' => 'all',
        'exclude_urls' => [],
    ],

    // Data Retention
    'pruning' => [
        'enabled' => true,
        'days' => 60,
    ],

    // Encryption
    'encryption' => [
        'enabled' => true,
        // Fields to automatically encrypt in logs (recursive search in JSON)
        'sensitive_fields' => ['password', 'password_confirmation', 'ssn', 'credit_card', 'pin', 'secret'],
    ],

    // Dashboard security
    'dashboard' => [
        'path' => 'db-logs',
        'middleware' => ['web'],
    ],

    // API Access
    'api_passkey' => env('DB_LOGS_API_PASSKEY', 'secret-passkey'),
];
