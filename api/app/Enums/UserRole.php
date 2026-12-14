<?php

namespace App\Enums;

enum UserRole: int
{
    case STAFF = 1;
    case MANAGER = 2;
    case CUSTOMER = 3;
}