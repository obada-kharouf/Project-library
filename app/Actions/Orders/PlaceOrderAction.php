<?php

namespace App\Actions\Orders;

use App\Enums\NotificationType;
use App\Enums\UserRole;
use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class PlaceOrderAction
{
    public function __invoke(User $user, array $data): Order
    {
        return DB::transaction(function () use ($user, $data) {
            $books = Book::findMany(array_column($data['items'], 'book_id'))->keyBy('id');
            $items = [];
            foreach ($data['items'] as $line) {
                $book = $books[$line['book_id']];
                if ($book->stock < 1) {
                    throw new ConflictHttpException(__('":title" is out of stock.', ['title' => $book->title]));
                }
                $items[] = [
                    'book_id' => $book->id,
                    'title' => $book->title,
                    'title_ar' => $book->title_ar,
                    'cover' => $book->cover,
                    'price' => $book->price,
                    'return_date' => $line['return_date'],
                ];
            }

            $order = Order::create([
                'user_id' => $user->id,
                'address' => $data['address'],
                'payment_method' => $data['payment_method'],
                'total' => array_sum(array_column($items, 'price')),
            ]);
            $order->items()->createMany($items);
            foreach (User::where('role', UserRole::Owner)->get() as $owner) {
                $owner->appNotifications()->create([
                    'type' => NotificationType::NewOrder,
                    'data' => ['order_id' => $order->id, 'name' => $user->name],
                ]);
            }

            return $order->load('items');
        });
    }
}
