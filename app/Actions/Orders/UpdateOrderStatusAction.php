<?php

namespace App\Actions\Orders;

use App\Enums\NotificationType;
use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateOrderStatusAction
{
    public function __construct(private ShipOrderAction $ship) {}

    public function __invoke(Order $order, OrderStatus $target): Order
    {
        return DB::transaction(function () use ($order, $target) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            if ($order->status->next() !== $target) {
                throw ValidationException::withMessages(['status' => __('Invalid transition.')]);
            }

            if ($target === OrderStatus::Shipped) {
                ($this->ship)($order);
            } else {
                $order->received_at = now();
            }
            $order->status = $target;
            $order->save();
            $order->user->appNotifications()->create([
                'type' => $target === OrderStatus::Shipped ? NotificationType::Ship : NotificationType::Recv,
                'data' => ['order_id' => $order->id],
            ]);

            return $order->load('items', 'user');
        }, 3);
    }
}
