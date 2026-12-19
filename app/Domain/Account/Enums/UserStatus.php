<?php

namespace App\Domain\Account\Enums;

enum UserStatus: string
{
    case Active = 'active';
    case Locked = 'locked';
}
