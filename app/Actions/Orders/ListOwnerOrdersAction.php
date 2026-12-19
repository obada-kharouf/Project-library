<?php

namespace App\Actions\Orders;

use App\Models\Order;
use Illuminate\Database\Eloquent\Collection;

class ListOwnerOrdersAction
{
    public function __invoke(?string $status): Collection
    {
        return Order::with('items', 'user')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest('id')
            ->get();
    }
}
