<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

class StoreCategoryRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'key' => ['required', 'string', 'alpha_dash', 'max:50', 'unique:categories,key'],
            'ar' => ['required', 'string', 'max:255'],
            'en' => ['required', 'string', 'max:255'],
        ];
    }
}
