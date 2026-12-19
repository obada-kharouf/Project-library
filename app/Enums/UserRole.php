<?php

namespace App\Enums;

enum UserRole: string
{
    case Reader = 'reader';
    case Owner = 'owner';
}
