<?php

namespace App\Actions\Favorites;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class ListFavoritesAction
{
    public function __invoke(User $user): Collection
    {
        return $user->favoriteBooks()->with('category')->orderBy('books.id')->get();
    }
}
