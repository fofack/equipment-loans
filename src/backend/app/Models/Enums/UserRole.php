<?php

namespace App\Models\Enums;

enum UserRole: string
{
    case MANAGER = 'Manager';
    case MEMBER = 'Member';
}
