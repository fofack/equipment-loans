<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // API seulement : un visiteur reçoit une erreur 401, pas une redirection vers une page de connexion
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : '/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Une erreur ne renvoie que son code HTTP, avec la liste des champs refusés pour une erreur 422
        $exceptions->respond(function (Response $response, Throwable $e) {
            // En développement, le détail d'une erreur 500 reste visible
            if (! $response instanceof JsonResponse || ($response->isServerError() && config('app.debug'))) {
                return $response;
            }

            return $response->setData($e instanceof ValidationException ? ['errors' => $e->errors()] : new stdClass);
        });
    })->create();
