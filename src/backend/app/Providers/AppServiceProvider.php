<?php

namespace App\Providers;

use App\Models\User;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\Response;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Enregistre les services de l'application.
     */
    public function register(): void
    {
        //
    }

    /**
     * Initialise les services de l'application.
     */
    public function boot(): void
    {
        // Sous /api pour que Nginx les transmette au backend
        Scramble::configure()
            ->expose(ui: 'api/documentation', document: 'api/docs.json')
            ->withDocumentTransformers($this->documentErrorsWithoutMessage(...))
            ->routes(fn (Route $route) => Str::startsWith($route->uri, 'api/')
                && ! in_array($route->uri, ['api/documentation', 'api/docs.json'], true));

        Gate::define('manage-members', fn (User $user) => $user->isManager());

        // bcrypt ignore tout ce qui dépasse 72 octets
        Password::defaults(fn () => Password::min(8)->max(72)->letters()->numbers());

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)
            ->by(strtolower((string) $request->input('email')).'|'.$request->ip()));

        // Un jeton cesse de fonctionner dès que son propriétaire n'est plus actif
        Sanctum::authenticateAccessTokensUsing(
            fn (PersonalAccessToken $token, bool $isValid) => $isValid && $token->tokenable?->isActive() === true
        );
    }

    /**
     * Scramble suppose que chaque erreur contient un message : la documentation doit refléter bootstrap/app.php.
     */
    private function documentErrorsWithoutMessage(OpenApi $openApi): void
    {
        $responses = collect($openApi->paths)
            ->flatMap(fn ($path) => array_values($path->operations))
            ->flatMap(fn ($operation) => array_values($operation->responses))
            ->concat(array_values($openApi->components->responses))
            ->filter(fn ($response) => $response instanceof Response && (int) $response->code >= 400);

        foreach ($responses as $response) {
            if ((int) $response->code === 422) {
                $body = $response->getContent('application/json')->type;
                unset($body->properties['message']);
                $body->setRequired(['errors']);
            } else {
                $response->content = [];
            }
        }
    }
}
