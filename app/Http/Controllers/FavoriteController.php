<?php

namespace App\Http\Controllers;

use App\Actions\Favorites\AddFavoriteAction;
use App\Actions\Favorites\ListFavoritesAction;
use App\Actions\Favorites\RemoveFavoriteAction;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class FavoriteController extends Controller
{
    public function index(Request $request, ListFavoritesAction $action)
    {
        return BookResource::collection($action($request->user()));
    }

    public function store(Request $request, Book $book, AddFavoriteAction $action): Response
    {
        $action($request->user(), $book);

        return response()->noContent();
    }

    public function destroy(Request $request, Book $book, RemoveFavoriteAction $action): Response
    {
        $action($request->user(), $book);

        return response()->noContent();
    }
}
