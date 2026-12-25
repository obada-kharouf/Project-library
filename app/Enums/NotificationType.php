<?php

namespace App\Enums;

enum NotificationType: string
{
    case Welcome = 'welcome';
    case NewOrder = 'new_order';
    case Ship = 'ship';
    case Recv = 'recv';
    case Pay = 'pay';
    case Due = 'due';
}
