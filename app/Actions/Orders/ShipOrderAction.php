<?php

namespace App\Actions\Orders;

use App\Models\Book;
use App\Models\Order;
use App\Support\DueReminder;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ShipOrderAction
{
    /** Runs inside the transaction of UpdateOrderStatusAction, which holds the lock on the order. */
    public function __invoke(Order $order): void
    {
        $items = $order->items()->orderBy('book_id')->get();
        $books = Book::whereKey($items->pluck('book_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $shippedAt = now();

        // Verify every item before touching any stock.
        foreach ($items as $item) {
            if ($item->return_date <= $shippedAt->toDateString()) {
                throw new ConflictHttpException(__('The return date of ":title" must be after the shipping date.', ['title' => $item->title]));
            }
            if ($books[$item->book_id]->stock < 1) {
                throw new ConflictHttpException(__('":title" is out of stock.', ['title' => $item->title]));
            }
        }

        foreach ($items as $item) {
            $book = $books[$item->book_id];
            $book->decrement('stock');
            DueReminder::onShipment($item, $order->user_id, $book->title, $shippedAt);
        }
        $order->shipped_at = $shippedAt;
    }
}
