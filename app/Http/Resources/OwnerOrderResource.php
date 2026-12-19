<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

class OwnerOrderResource extends OrderResource
{
    public function toArray(Request $request): array
    {
        return parent::toArray($request) + [
            'user_name' => $this->user->name,
            'user_phone' => $this->user->phone,
            'payment_proof_url' => $this->payment_proof ? asset('storage/'.$this->payment_proof) : null,
        ];
    }
}
