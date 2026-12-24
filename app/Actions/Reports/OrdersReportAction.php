<?php

namespace App\Actions\Reports;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;

class OrdersReportAction
{
    public function __invoke(?string $from, ?string $to): array
    {
        $count = fn (string $column) => Order::query()->createdBetween($from, $to)
            ->selectRaw("$column, count(*) as aggregate")->groupBy($column)->toBase()->pluck('aggregate', $column);
        $byStatus = $count('status');
        $byPayment = $count('payment_status');

        return [
            'from' => $from,
            'to' => $to,
            'total' => (int) $byStatus->sum(),
            'by_status' => collect(OrderStatus::cases())->mapWithKeys(fn ($s) => [$s->value => (int) ($byStatus[$s->value] ?? 0)]),
            'by_payment_status' => collect(PaymentStatus::cases())->mapWithKeys(fn ($s) => [$s->value => (int) ($byPayment[$s->value] ?? 0)]),
        ];
    }
}
