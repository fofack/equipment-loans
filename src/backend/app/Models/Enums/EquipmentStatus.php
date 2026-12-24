<?php

namespace App\Models\Enums;

enum EquipmentStatus: string
{
    case AVAILABLE = 'available';
    case MAINTENANCE = 'maintenance';
    case RETIRED = 'retired';
}
