<?php

namespace App\Domain\Account\Enums;

enum UserRole: string
{
    case Customer = 'customer';
    case Admin = 'admin';
}
