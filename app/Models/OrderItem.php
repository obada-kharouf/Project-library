<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['book_id', 'due_date', 'quantity', 'price'];

    protected $casts = ['price' => 'decimal:2'];

    public function book()
    {
        return $this->belongsTo(Book::class);
    }
}
