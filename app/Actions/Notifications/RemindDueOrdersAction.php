<?php

namespace App\Actions\Notifications;

use App\Enums\NotificationType;
use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class RemindDueOrdersAction
{
    private const DAYS_BEFORE = 3;

    /** One notification per order per day, from 3 days before the return date until the due books are returned. */
    public function __invoke(): void
    {
        $today = today()->toDateString();
        $dueItems = fn ($query) => $query->whereNull('returned_at')
            ->where('return_date', '<=', today()->addDays(self::DAYS_BEFORE)->toDateString());

        $orders = Order::where('status', OrderStatus::Received)->whereHas('items', $dueItems);
        foreach ($orders->lazyById(200) as $row) {
            DB::transaction(function () use ($row, $today, $dueItems) {
                // Returning an item takes the same lock, so check the items again after getting it.
                $order = Order::with('user')->lockForUpdate()->findOrFail($row->id);
                $date = $order->items()->where($dueItems)->min('return_date');
                if ($date === null) {
                    return;
                }
                $order->user->appNotifications()->firstOrCreate(['event_key' => "due:{$order->id}:{$today}"], [
                    'type' => NotificationType::Due,
                    'data' => ['order_id' => $order->id, 'date' => $date, 'overdue' => $date < $today],
                ]);
            }, 3);
        }
    }
}
