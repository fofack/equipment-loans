<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserActivation extends Model
{
    public const VALIDITY_DAYS = 7;

    protected $fillable = [
        'user_id',
        'activation_token_hash',
        'activation_token_expires_at',
    ];

    protected $hidden = [
        'activation_token_hash',
    ];

    protected $casts = [
        'activation_token_expires_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Seule l'empreinte est enregistrée : une fuite de la base ne révèle aucun lien utilisable.
     */
    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public function isExpired(): bool
    {
        return $this->activation_token_expires_at->isPast();
    }
}
