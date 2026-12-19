<?php

namespace App\Http\Resources;

use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => 'RF-'.$this->id,
            'address' => $this->address,
            'payment_method' => $this->payment_method->value,
            'payment_status' => $this->payment_status->value,
            'status' => $this->status->value,
            'total' => $this->total,
            'has_payment_proof' => $this->payment_proof !== null,
            'items' => $this->items->map(fn (OrderItem $item) => [
                'id' => $item->id,
                'book_id' => $item->book_id,
                'title' => $item->title,
                'title_ar' => $item->title_ar,
                'cover' => $item->cover ? asset('storage/'.$item->cover) : null,
                'price' => $item->price,
                'return_date' => $item->return_date,
                'returned_at' => $item->returned_at?->toIso8601String(),
            ])->all(),
            'created_at' => $this->created_at->toIso8601String(),
            'received_at' => $this->received_at?->toIso8601String(),
        ];
    }
}
