<?php

namespace App\Http\Controllers;

use App\Actions\Catalog\ListBooksAction;
use App\Actions\Catalog\ShowBookAction;
use App\Http\Requests\BookIndexRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;

class BookController extends Controller
{
    public function index(BookIndexRequest $request, ListBooksAction $action)
    {
        return BookResource::collection($action($request->validated()));
    }

    public function show(Book $book, ShowBookAction $action)
    {
        return new BookResource($action($book));
    }
}
