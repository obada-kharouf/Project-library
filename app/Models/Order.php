<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;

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
}
