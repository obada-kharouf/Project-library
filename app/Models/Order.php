<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Order extends Model
{
    protected $attributes = ['status' => OrderStatus::Preparing->value, 'payment_status' => PaymentStatus::Unpaid->value];

    protected $fillable = ['user_id', 'address', 'payment_method', 'payment_proof', 'total'];

    protected $casts = [
        'user_id' => 'integer',
        'total' => 'integer',
        'status' => OrderStatus::class,
        'payment_method' => PaymentMethod::class,
        'payment_status' => PaymentStatus::class,
        'shipped_at' => 'datetime',
        'received_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Orders created between the two dates (Y-m-d, both days included); a missing date leaves that side open. */
    public function scopeCreatedBetween(Builder $query, ?string $from, ?string $to): void
    {
        $query->when($from, fn ($q) => $q->where('orders.created_at', '>=', Carbon::parse($from)->startOfDay()))
            ->when($to, fn ($q) => $q->where('orders.created_at', '<', Carbon::parse($to)->addDay()->startOfDay()));
    }
}
