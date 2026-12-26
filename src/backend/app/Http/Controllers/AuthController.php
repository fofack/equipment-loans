<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response as ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

#[Group('Authentification', 'Connexion et compte courant')]
class AuthController extends Controller
{
    /**
     * Se connecter
     *
     * Limité à 5 tentatives par minute pour une même adresse courriel et une même adresse IP.
     */
    #[ApiResponse(200, 'Connexion réussie')]
    #[ApiResponse(401, 'Identifiants incorrects')]
    #[ApiResponse(403, 'Compte désactivé')]
    #[ApiResponse(429, 'Trop de tentatives')]
    public function login(LoginRequest $request)
    {
        $user = User::where('email', Str::lower($request->validated('email')))->first();
        $password = $request->validated('password');

        if (! $user?->password) {
            // Même coût qu'une vraie vérification : le temps de réponse ne révèle pas les comptes existants
            Hash::make($password);
        }

        if (! $user || ! Hash::check($password, $user->password)) {
            abort(Response::HTTP_UNAUTHORIZED);
        }

        if (! $user->isActive()) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $token = $user->createToken('api', expiresAt: now()->addMinutes(config('sanctum.expiration')));

        return response()->json(['data' => [
            /** @var string */
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            /**
             * @var string
             *
             * @format date-time
             */
            'expires_at' => $token->accessToken->expires_at,
            'user' => new UserResource($user),
        ]]);
    }

    /**
     * Afficher l'utilisateur connecté
     */
    public function me(Request $request)
    {
        return new UserResource($request->user());
    }

    /**
     * Changer son mot de passe
     *
     * Déconnecte les autres appareils ; le jeton utilisé reste valide.
     */
    public function changePassword(ChangePasswordRequest $request)
    {
        $user = $request->user();

        $password = $request->validated('password');
        $user->update(['password' => Hash::make($password)]);
        $user->tokens()->whereKeyNot($user->currentAccessToken()->getKey())->delete();

        return response()->noContent();
    }

    /**
     * Se déconnecter
     *
     * Révoque uniquement le jeton utilisé pour la requête.
     */
    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
