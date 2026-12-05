<?php

namespace App\Console\Commands;

use App\Models\OrderItem;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RemindBorrowers extends Command
{
    protected $signature = 'library:remind';

    protected $description = 'Record reminders one and three days before each outstanding book is due';

    public function handle(): int
    {
        $today = today()->toImmutable();
        foreach ([1, 3] as $days) {
            $query = DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->join('books', 'books.id', '=', 'order_items.book_id')->whereNotNull('shipped_at')
                ->whereNull('returned_at')->where('due_date', $today->addDays($days)->toDateString())
                ->select('order_items.id', 'orders.user_id', 'book_id', 'books.title', 'due_date', 'order_id');
            foreach ($query->lazyById(200, 'order_items.id', 'id') as $row) {
                DB::transaction(function () use ($row, $days) {
                    if (OrderItem::whereKey($row->id)->lockForUpdate()->firstOrFail()->returned_at) {
                        return;
                    }
                    DB::table('library_notifications')->insertOrIgnore(['user_id' => $row->user_id,
                        'event_key' => "due:{$row->id}:{$days}", 'created_at' => now(), 'data' => json_encode([
                            'type' => 'due_reminder', 'book_id' => $row->book_id, 'title' => $row->title, 'order_id' => $row->order_id,
                            'due_date' => $row->due_date, 'days_remaining' => $days])]);
                });
            }
        }

        return self::SUCCESS;
    }
}
