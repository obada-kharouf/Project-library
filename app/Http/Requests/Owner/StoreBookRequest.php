<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'exists:categories,key'],
            'price' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'desc_ar' => ['required', 'string', 'max:10000'],
            'title_ar' => ['nullable', 'string', 'max:255'],
            'author_ar' => ['nullable', 'string', 'max:255'],
            'desc_en' => ['nullable', 'string', 'max:10000'],
            'cover' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
            'pages' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'year' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'rating' => ['nullable', 'numeric', 'between:0,5', 'decimal:0,1'],
            'publisher_en' => ['nullable', 'string', 'max:255'],
            'publisher_ar' => ['nullable', 'string', 'max:255'],
        ];
    }
}
