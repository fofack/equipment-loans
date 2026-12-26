<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class ErrorResponseTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string, int}> */
    public static function erreurs(): array
    {
        return [
            'non connecté' => ['/api/auth/me', 401],
            'accès interdit' => ['/api/test/interdit', 403],
            'route inconnue' => ['/api/inconnue', 404],
            'modèle introuvable' => ['/api/test/modele', 404],
            'mauvaise méthode' => ['/api/auth/login', 405],
            'conflit' => ['/api/test/conflit', 409],
            'erreur serveur' => ['/api/test/panne', 500],
        ];
    }

    #[DataProvider('erreurs')]
    public function test_erreur_retourne_uniquement_le_code(string $uri, int $code): void
    {
        config(['app.debug' => false]);
        Route::prefix('api/test')->group(function () {
            Route::get('interdit', fn () => throw new AuthorizationException);
            Route::get('modele', fn () => User::findOrFail(999));
            Route::get('conflit', fn () => abort(409, 'Message interne'));
            Route::get('panne', fn () => throw new RuntimeException('Détail secret'));
        });

        $response = $this->getJson($uri)->assertStatus($code);

        $this->assertSame('{}', $response->getContent());
    }

    public function test_erreur_de_validation_retourne_les_champs_refuses_sans_message(): void
    {
        $this->postJson('/api/auth/login')
            ->assertUnprocessable()
            ->assertExactJson(['errors' => [
                'email' => ['validation.required'],
                'password' => ['validation.required'],
            ]]);
    }
}
