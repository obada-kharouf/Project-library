<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    protected $fillable = ['category_id', 'title', 'author', 'price', 'quantity', 'description'];

    protected $casts = ['price' => 'decimal:2', 'quantity' => 'integer'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
