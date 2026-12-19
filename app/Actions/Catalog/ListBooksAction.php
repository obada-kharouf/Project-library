<?php

namespace App\Actions\Catalog;

use App\Models\Book;
use Illuminate\Database\Eloquent\Collection;

class ListBooksAction
{
    /** @param array{search?: ?string, category?: ?string, sort?: ?string} $filters */
    public function __invoke(array $filters): Collection
    {
        return Book::with('category')
            ->search($filters['search'] ?? null)
            ->inCategory($filters['category'] ?? null)
            ->sortBy($filters['sort'] ?? null)
            ->get();
    }
}
