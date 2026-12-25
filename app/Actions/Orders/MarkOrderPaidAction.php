<?php

namespace App\Actions\Orders;

use App\Enums\NotificationType;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MarkOrderPaidAction
{
    public function __invoke(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            if ($order->payment_status !== PaymentStatus::Unpaid) {
                throw ValidationException::withMessages(['payment_status' => __('Only an unpaid order can be marked as paid.')]);
            }
            $order->payment_status = PaymentStatus::Paid;
            $order->save();
            $order->user->appNotifications()->create(['type' => NotificationType::Pay, 'data' => ['order_id' => $order->id]]);

            return $order->load('items', 'user');
        }, 3);
    }
}
