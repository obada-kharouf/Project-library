<?php

namespace App\Console\Commands;

use App\Models\OrderItem;
use App\Support\DueReminder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RemindBorrowers extends Command
{
    protected $signature = 'library:remind';

    protected $description = 'Record reminders one and three days before each outstanding book is due';

    public function handle(): int
    {
        $today = today()->toImmutable();
        foreach (DueReminder::DAYS as $days) {
            $query = DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->join('books', 'books.id', '=', 'order_items.book_id')->whereNotNull('shipped_at')
                ->whereNull('returned_at')->where('return_date', $today->addDays($days)->toDateString())
                ->select('order_items.id', 'orders.user_id', 'books.title');
            foreach ($query->lazyById(200, 'order_items.id', 'id') as $row) {
                DB::transaction(function () use ($row, $days) {
                    $item = OrderItem::whereKey($row->id)->lockForUpdate()->firstOrFail();
                    if (! $item->returned_at) {
                        DueReminder::record($item, $row->user_id, $row->title, $days);
                    }
                });
            }
        }

        return self::SUCCESS;
    }
}
