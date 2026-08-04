<?php

namespace App\Enums;

enum NvqfSystemStatus: string
{
    case Active = 'Active';
    case UnderDevelopment = 'Under Development';
    case Pending = 'Pending';
}
