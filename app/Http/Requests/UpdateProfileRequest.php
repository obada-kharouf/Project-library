<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function rules(): array
    {
        return ['name' => ['sometimes', 'required', 'string', 'max:255']];
    }
}
