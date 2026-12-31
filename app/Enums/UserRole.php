<?php

namespace App\Enums;

enum UserRole: string
{
    case Driver = 'driver';
    case Company = 'company';
    case Admin = 'admin';
}
