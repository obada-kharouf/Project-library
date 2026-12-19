<?php

namespace App\Actions\Catalog;

use App\Models\Book;

class ShowBookAction
{
    public function __invoke(Book $book): Book
    {
        $book->load('category');
        $related = Book::with('category')
            ->where('category_id', $book->category_id)
            ->whereKeyNot($book->id)
            ->orderBy('id')
            ->limit(6)
            ->get();

        return $book->setRelation('related', $related);
    }
}
