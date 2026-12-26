<?php

use Dedoc\Scramble\SecurityDocumentation\MiddlewareAuthSecurityStrategy;

// Uniquement les options différentes des valeurs par défaut de Scramble
return [
    'info' => [
        'version' => env('API_VERSION', '1.0.0'),
        'description' => "API de gestion de prêts d'équipement.",
    ],

    'ui' => [
        'title' => 'Equipment Loans API',
    ],

    // Les routes protégées par « auth:* » sont documentées comme exigeant un jeton Bearer
    'security_strategy' => MiddlewareAuthSecurityStrategy::class,
];
