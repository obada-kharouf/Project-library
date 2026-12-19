<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ReturnOrderItemAction
{
    public function __invoke(Order $order, OrderItem $item): Order
    {
        return DB::transaction(function () use ($order, $item) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            if ($order->status !== OrderStatus::Received) {
                throw new ConflictHttpException(__('Confirm delivery first.'));
            }
            $line = $order->items()->lockForUpdate()->findOrFail($item->id);
            if (! $line->returned_at) {
                Book::whereKey($line->book_id)->increment('stock');
                $line->returned_at = now();
                $line->save();
            }

            return $order->load('items', 'user');
        }, 3);
    }
}
