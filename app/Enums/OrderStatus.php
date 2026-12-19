<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Preparing = 'preparing';
    case Shipped = 'shipped';
    case Received = 'received';

    public function next(): ?self
    {
        return match ($this) {
            self::Preparing => self::Shipped,
            self::Shipped => self::Received,
            self::Received => null,
        };
    }
}
