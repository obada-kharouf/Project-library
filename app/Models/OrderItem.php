<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['book_id', 'title', 'title_ar', 'cover', 'price', 'return_date'];

    protected $casts = ['book_id' => 'integer', 'price' => 'integer', 'returned_at' => 'datetime'];

    public function book()
    {
        return $this->belongsTo(Book::class);
    }
}
