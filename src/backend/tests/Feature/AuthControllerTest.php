<?php

namespace Tests\Feature;

use App\Models\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    /** Simule un nouveau client HTTP : l'utilisateur de la requête précédente doit être oublié. */
    private function withApiToken(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    }

    private function tokenFor(User $user): string
    {
        return $user->createToken('test', expiresAt: now()->addHour())->plainTextToken;
    }

    public function test_login_avec_identifiants_valides_retourne_un_jeton_valide_avec_le_code_200(): void
    {
        $this->freezeSecond();
        $user = User::factory()->manager()->create();

        $response = $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.expires_at', now()->addMinutes(config('sanctum.expiration'))->toJSON())
            ->assertJsonPath('data.user.role', 'Manager')
            ->assertJsonMissingPath('data.user.password');

        $this->withApiToken($response->json('data.token'))
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertExactJson(['data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => 'Manager',
                'status' => 'active',
            ]]);
    }

    public function test_login_avec_identifiants_invalide_retourne_une_reponse_401(): void
    {
        $user = User::factory()->create();

        $wrong = $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertUnauthorized();
        $unknown = $this->postJson('/api/auth/login', ['email' => 'unknown@example.com', 'password' => 'wrong'])
            ->assertUnauthorized();

        $this->assertSame($wrong->getContent(), $unknown->getContent());
        $this->assertDatabaseEmpty('personal_access_tokens');
    }

    public function test_login_avec_compte_desactive_ne_peut_pas_se_connecter(): void
    {
        $invited = User::factory()->invited()->create();
        $disabled = User::factory()->disabled()->create();

        // Un membre invité n'a pas encore de mot de passe : rien ne révèle que son compte existe
        $this->postJson('/api/auth/login', ['email' => $invited->email, 'password' => 'password'])
            ->assertUnauthorized();
        $this->postJson('/api/auth/login', ['email' => $disabled->email, 'password' => 'password'])
            ->assertForbidden();

        $this->assertDatabaseEmpty('personal_access_tokens');
    }

    public function test_login_avec_email_en_majuscules_retourne_une_reponse_avec_le_code_200(): void
    {
        User::factory()->create(['email' => 'Awa@Example.com']);

        $this->postJson('/api/auth/login', ['email' => 'AWA@example.com', 'password' => 'password'])->assertOk();
    }

    public function test_login_avec_donnees_invalides_retourne_une_reponse_avec_un_code_422(): void
    {
        $this->postJson('/api/auth/login', ['email' => 'invalid'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_login_avec_trop_de_tentatives_retourne_une_reponse_avec_le_code_429(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $ignored) {
            $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'wrong'])
                ->assertUnauthorized();
        }

        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'password'])
            ->assertTooManyRequests();
    }

    public function test_login_avec_routes_protegees_exigent_un_jeton(): void
    {
        foreach ([['GET', 'me'], ['PUT', 'password'], ['POST', 'logout']] as [$method, $path]) {
            // Volontairement sans en-tête « Accept: application/json »
            $this->call($method, "/api/auth/$path")
                ->assertUnauthorized()
                ->assertHeader('Content-Type', 'application/json');
        }
    }

    public function test_login_avec_jeton_expires_est_rejete(): void
    {
        $token = $this->tokenFor(User::factory()->create());

        $this->travel(61)->minutes();

        $this->withApiToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_me_avec_le_compte_desactive_ne_retourne_pas_une_reponse_avec_le_code_200(): void
    {
        $user = User::factory()->create();
        $token = $this->tokenFor($user);
        $this->withApiToken($token)->getJson('/api/auth/me')->assertOk();

        $user->update(['status' => UserStatus::DISABLED]);

        $this->withApiToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_logout_revoque_le_jeton_actuel(): void
    {
        $user = User::factory()->create();
        $current = $this->tokenFor($user);
        $other = $this->tokenFor($user);

        $this->withApiToken($current)->postJson('/api/auth/logout')->assertNoContent();

        $this->withApiToken($current)->getJson('/api/auth/me')->assertUnauthorized();
        $this->withApiToken($other)->getJson('/api/auth/me')->assertOk();
    }

    public function test_change_password_retourne_une_reponse_avec_le_code_204(): void
    {
        $user = User::factory()->create();
        $current = $this->tokenFor($user);
        $other = $this->tokenFor($user);

        $this->withApiToken($current)->putJson('/api/auth/password', [
            'current_password' => 'password',
            'password' => 'nouveau123',
            'password_confirmation' => 'nouveau123',
        ])->assertNoContent();

        $this->assertTrue(Hash::check('nouveau123', $user->fresh()->password));
        $this->withApiToken($current)->getJson('/api/auth/me')->assertOk();
        $this->withApiToken($other)->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_change_password_avec_mot_de_passe_incorrect_retourne_une_reponse_avec_le_code_422(): void
    {
        $user = User::factory()->create();

        $this->withApiToken($this->tokenFor($user))->putJson('/api/auth/password', [
            'current_password' => 'wrong',
            'password' => 'nouveau123',
            'password_confirmation' => 'nouveau123',
        ])->assertJsonValidationErrors(['current_password']);

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }
}
