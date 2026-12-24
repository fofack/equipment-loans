<?php

namespace App\Models;

use App\Models\Enums\EquipmentStatus;
use Illuminate\Database\Eloquent\Model;

class Equipment extends Model
{
    protected $fillable = [
        'name',
        'inventory_number',
        'description',
        'image',
        'status',
        'category_id',
    ];

    protected $casts = [
        'status' => EquipmentStatus::class,
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
