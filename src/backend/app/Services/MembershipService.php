<?php

namespace App\Services;

use App\Models\Enums\UserRole;
use App\Models\Enums\UserStatus;
use App\Models\User;
use App\Models\UserActivation;
use App\Notifications\MemberInvitation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\GoneHttpException;

/**
 * Cycle de vie d'un membre : invitation, activation, désactivation.
 */
class MembershipService
{
    public function invite(string $name, string $email): User
    {
        return DB::transaction(function () use ($name, $email) {
            $member = User::create([
                'name' => $name,
                'email' => $email,
                'status' => UserStatus::INVITED,
                'role' => UserRole::MEMBER,
            ]);

            $this->sendActivationLink($member);

            return $member;
        });
    }

    /**
     * Envoie un nouveau lien ; le précédent cesse de fonctionner.
     */
    public function resendInvitation(User $member): void
    {
        DB::transaction(function () use ($member) {
            $member = User::lockForUpdate()->findOrFail($member->id);

            if ($member->status !== UserStatus::INVITED) {
                throw new ConflictHttpException;
            }

            $this->sendActivationLink($member);
        });
    }

    public function activate(string $token, string $password): User
    {
        return DB::transaction(function () use ($token, $password) {
            // Le verrou garantit qu'un lien ne sert qu'une fois, même avec deux requêtes simultanées
            $activation = UserActivation::where('activation_token_hash', UserActivation::hashToken($token))
                ->lockForUpdate()
                ->first();

            if (! $activation || $activation->isExpired()) {
                throw new GoneHttpException;
            }

            $member = $activation->user;
            // Avoir reçu le lien prouve que l'adresse courriel est la bonne
            $member->forceFill([
                'password' => $password,
                'status' => UserStatus::ACTIVE,
                'email_verified_at' => now(),
            ])->save();
            $activation->delete();

            return $member;
        });
    }

    /**
     * Le compte est conservé, avec son historique de prêts.
     */
    public function deactivate(User $member): User
    {
        return DB::transaction(function () use ($member) {
            $member = User::lockForUpdate()->findOrFail($member->id);

            // Le compte d'un responsable ne peut pas être désactivé, ni celui d'un membre qui n'a pas tout rendu
            if ($member->isManager() || $member->hasUnreturnedLoans()) {
                throw new ConflictHttpException;
            }

            $member->update(['status' => UserStatus::DISABLED]);
            $member->userActivation()->delete();
            $member->tokens()->delete();

            return $member;
        });
    }

    /**
     * Appelée dans une transaction : si l'envoi du courriel échoue, rien n'est enregistré.
     */
    private function sendActivationLink(User $member): void
    {
        $token = Str::random(64);

        $member->userActivation()->updateOrCreate([], [
            'activation_token_hash' => UserActivation::hashToken($token),
            'activation_token_expires_at' => now()->addDays(UserActivation::VALIDITY_DAYS),
        ]);

        $member->notify(new MemberInvitation($token));
    }
}
