<?php

namespace App\Actions\Favorites;

use App\Models\Book;
use App\Models\User;

class AddFavoriteAction
{
    public function __invoke(User $user, Book $book): void
    {
        $user->favoriteBooks()->syncWithoutDetaching([$book->id]);
    }
}
