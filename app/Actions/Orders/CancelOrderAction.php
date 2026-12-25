<?php

namespace App\Actions\Orders;

use App\Enums\NotificationType;
use App\Enums\OrderStatus;
use App\Models\AppNotification;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class CancelOrderAction
{
    public function __invoke(Order $order): void
    {
        $proof = DB::transaction(function () use ($order) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            if ($order->status !== OrderStatus::Preparing) {
                throw new ConflictHttpException(__('Only preparing orders can be cancelled.'));
            }
            AppNotification::where('type', NotificationType::NewOrder)->where('data->order_id', $order->id)->delete();
            $order->items()->delete();
            $order->delete();

            return $order->payment_proof;
        }, 3);

        if ($proof) {
            Storage::disk('public')->delete($proof);
        }
    }
}
