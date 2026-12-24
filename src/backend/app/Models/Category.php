<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = [
        'name_fr',
        'name_en',
        'description_fr',
        'description_en',
    ];

    public function equipments()
    {
        return $this->hasMany(Equipment::class);
    }
}
