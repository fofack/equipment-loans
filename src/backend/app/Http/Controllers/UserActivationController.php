<?php

namespace App\Http\Controllers;

use App\Http\Requests\Members\ActivateAccountRequest;
use App\Services\MembershipService;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response as ApiResponse;
use Illuminate\Http\Response;

#[Group('Authentification')]
class UserActivationController extends Controller
{
    /**
     * Activer son compte
     *
     * Le membre invité choisit son mot de passe ; il peut ensuite se connecter.
     */
    #[ApiResponse(410, "Lien d'activation invalide, expiré ou déjà utilisé")]
    public function __invoke(ActivateAccountRequest $request, MembershipService $membership): Response
    {
        $membership->activate($request->validated('token'), $request->validated('password'));

        return response()->noContent();
    }
}
