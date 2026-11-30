<?php

namespace App\Enums;

enum DeliveryType: string
{
    case Physical = 'physical';
    case Online = 'online';
    case Hybrid = 'hybrid';
}
