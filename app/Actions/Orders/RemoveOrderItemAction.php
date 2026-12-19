<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class RemoveOrderItemAction
{
    public function __invoke(Order $order, OrderItem $item): Order
    {
        return DB::transaction(function () use ($order, $item) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            if ($order->status !== OrderStatus::Preparing) {
                throw new ConflictHttpException(__('Items can be removed only from preparing orders.'));
            }
            $line = $order->items()->lockForUpdate()->findOrFail($item->id);
            if ($order->items()->count() === 1) {
                throw new ConflictHttpException(__('The last item of an order cannot be removed.'));
            }
            $line->delete();
            $order->update(['total' => $order->items()->sum('price')]);

            return $order->load('items', 'user');
        }, 3);
    }
}
