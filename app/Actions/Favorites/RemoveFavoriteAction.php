<?php

namespace App\Actions\Favorites;

use App\Models\Book;
use App\Models\User;

class RemoveFavoriteAction
{
    public function __invoke(User $user, Book $book): void
    {
        $user->favoriteBooks()->detach($book->id);
    }
}
