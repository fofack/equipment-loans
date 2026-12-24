<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserActivation extends Model
{
    protected $fillable = [
        'user_id',
        'activation_token_hash',
        'activation_token_expires_at',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
