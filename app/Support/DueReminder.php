<?php

namespace App\Support;

use App\Models\OrderItem;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

final class DueReminder
{
    public const TIME = '09:00';

    public const DAYS = [1, 3];

    public static function onShipment(OrderItem $item, int $userId, string $title, CarbonInterface $shippedAt): void
    {
        if ($shippedAt->format('H:i') < self::TIME) {
            return;
        }

        foreach (self::DAYS as $days) {
            if ($item->return_date === $shippedAt->copy()->addDays($days)->toDateString()) {
                self::record($item, $userId, $title, $days);
            }
        }
    }

    public static function record(OrderItem $item, int $userId, string $title, int $days): void
    {
        DB::table('library_notifications')->insertOrIgnore([
            'user_id' => $userId,
            'event_key' => "due:{$item->id}:{$days}",
            'created_at' => now(),
            'data' => json_encode([
                'type' => 'due_reminder',
                'book_id' => $item->book_id,
                'title' => $title,
                'order_id' => $item->order_id,
                'due_date' => $item->return_date,
                'days_remaining' => $days,
            ], JSON_THROW_ON_ERROR),
        ]);
    }
}
