<?php

namespace App\Models\Enums;

enum UserStatus: string
{
    case INVITED = 'invited';
    case ACTIVE = 'active';
    case DISABLED = 'disabled';
}
