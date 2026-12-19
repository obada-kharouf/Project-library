<?php

namespace App\Http\Requests\Owner;

use App\Enums\PaymentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderPaymentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'payment_status' => ['required', Rule::in([PaymentStatus::Paid->value])],
        ];
    }
}
