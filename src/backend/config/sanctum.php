<?php

use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Laravel\Sanctum\Http\Middleware\AuthenticateSession;
use Laravel\Sanctum\Sanctum;

return [

    /*
    |--------------------------------------------------------------------------
    | Domaines avec session
    |--------------------------------------------------------------------------
    |
    | Les requêtes venant de ces domaines sont authentifiées par cookie de
    | session. On y met en général les domaines locaux et de production du
    | frontend qui utilise l'API.
    |
    */

    'stateful' => explode(',', env('SANCTUM_STATEFUL_DOMAINS', sprintf(
        '%s%s',
        'localhost,localhost:3000,127.0.0.1,127.0.0.1:8000,::1',
        Sanctum::currentApplicationUrlWithPort(),
        // Sanctum::currentRequestHost(),
    ))),

    /*
    |--------------------------------------------------------------------------
    | Guards de Sanctum
    |--------------------------------------------------------------------------
    |
    | Guards essayés en premier pour authentifier une requête. Si aucun ne
    | convient, Sanctum utilise le jeton Bearer présent dans la requête.
    |
    */

    'guard' => ['web'],

    /*
    |--------------------------------------------------------------------------
    | Expiration en minutes
    |--------------------------------------------------------------------------
    |
    | Durée de validité d'un jeton, en minutes. Elle s'applique en plus de
    | l'attribut « expires_at » du jeton. Les sessions ne sont pas concernées.
    |
    */

    'expiration' => (int) env('SANCTUM_EXPIRATION', 480),

    /*
    |--------------------------------------------------------------------------
    | Préfixe des jetons
    |--------------------------------------------------------------------------
    |
    | Un préfixe permet aux plateformes comme GitHub de détecter les jetons
    | publiés par erreur dans un dépôt et d'avertir leur propriétaire.
    |
    | Voir : https://docs.github.com/en/code-security/secret-scanning/about-secret-scanning
    |
    */

    'token_prefix' => env('SANCTUM_TOKEN_PREFIX', ''),

    /*
    |--------------------------------------------------------------------------
    | Middleware de Sanctum
    |--------------------------------------------------------------------------
    |
    | Middleware utilisés par Sanctum pour authentifier le frontend par
    | session. Ils peuvent être remplacés au besoin.
    |
    */

    'middleware' => [
        'authenticate_session' => AuthenticateSession::class,
        'encrypt_cookies' => EncryptCookies::class,
        'validate_csrf_token' => ValidateCsrfToken::class,
    ],

];
