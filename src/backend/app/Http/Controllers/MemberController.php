<?php

namespace App\Http\Controllers;

use App\Http\Requests\Members\InviteMemberRequest;
use App\Http\Resources\UserResource;
use App\Models\Enums\UserRole;
use App\Models\User;
use App\Services\MembershipService;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response as ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

#[Group('Membres', 'Gestion des membres par le responsable')]
class MemberController extends Controller
{
    public function __construct(private readonly MembershipService $membership) {}

    /**
     * Lister les membres
     */
    #[ApiResponse(403, 'Réservé au responsable')]
    public function index(): AnonymousResourceCollection
    {
        return UserResource::collection(
            User::where('role', UserRole::MEMBER)->orderBy('name')->orderBy('id')->paginate(20)
        );
    }

    /**
     * Inviter un membre
     *
     * Crée un compte inactif et envoie par courriel un lien d'activation valable 7 jours, utilisable une seule fois.
     */
    #[ApiResponse(201, 'Membre invité')]
    #[ApiResponse(403, 'Réservé au responsable')]
    public function store(InviteMemberRequest $request): JsonResponse
    {
        $member = $this->membership->invite($request->validated('name'), $request->validated('email'));

        return (new UserResource($member))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Renvoyer l'invitation
     *
     * Envoie un nouveau lien valable 7 jours ; le précédent cesse de fonctionner.
     */
    #[ApiResponse(403, 'Réservé au responsable')]
    #[ApiResponse(409, "Le compte n'est pas en attente d'activation")]
    public function resendInvitation(User $member): Response
    {
        $this->membership->resendInvitation($member);

        return response()->noContent();
    }

    /**
     * Désactiver un membre
     *
     * Possible seulement si le membre a tout rendu. Son historique de prêts est conservé.
     */
    #[ApiResponse(403, 'Réservé au responsable')]
    #[ApiResponse(409, 'Matériel non rendu, ou compte de responsable')]
    public function deactivate(User $member): UserResource
    {
        return new UserResource($this->membership->deactivate($member));
    }
}
