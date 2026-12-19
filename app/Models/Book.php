<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    protected $fillable = [
        'category_id', 'title', 'title_ar', 'author', 'author_ar', 'cover', 'desc_ar', 'desc_en',
        'price', 'stock', 'rating', 'pages', 'year', 'publisher_en', 'publisher_ar',
    ];

    protected $casts = [
        'price' => 'integer', 'stock' => 'integer', 'pages' => 'integer', 'year' => 'integer', 'rating' => 'decimal:1',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeSearch(Builder $query, ?string $term): void
    {
        if ($term === null || $term === '') {
            return;
        }
        $like = '%'.$term.'%';
        $query->where(fn (Builder $q) => $q->where('title', 'like', $like)
            ->orWhere('title_ar', 'like', $like)
            ->orWhere('author', 'like', $like)
            ->orWhere('author_ar', 'like', $like)
            ->orWhereHas('category', fn (Builder $c) => $c->where('ar', 'like', $like)->orWhere('en', 'like', $like)));
    }

    public function scopeInCategory(Builder $query, ?string $key): void
    {
        if ($key !== null && $key !== '') {
            $query->whereHas('category', fn (Builder $c) => $c->where('key', $key));
        }
    }

    public function scopeSortBy(Builder $query, ?string $sort): void
    {
        match ($sort) {
            'newest' => $query->orderByDesc('year'),
            'topRated' => $query->orderByDesc('rating'),
            default => null,
        };
        $query->orderBy('id');
    }
}
