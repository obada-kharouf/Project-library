<?php

namespace App\Actions\Orders;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class UploadPaymentProofAction
{
    public function __invoke(Order $order, UploadedFile $proof): Order
    {
        $path = $proof->store('proofs', 'public');

        try {
            [$order, $old] = DB::transaction(function () use ($order, $path) {
                $order = Order::lockForUpdate()->findOrFail($order->id);
                if ($order->payment_method !== PaymentMethod::Transfer || $order->payment_status !== PaymentStatus::Unpaid) {
                    throw ValidationException::withMessages(['proof' => __('A payment proof is accepted only for an unpaid transfer order.')]);
                }
                $old = $order->payment_proof;
                $order->update(['payment_proof' => $path]);

                return [$order->load('items'), $old];
            }, 3);
        } catch (Throwable $e) {
            Storage::disk('public')->delete($path);
            throw $e;
        }

        if ($old) {
            Storage::disk('public')->delete($old);
        }

        return $order;
    }
}
