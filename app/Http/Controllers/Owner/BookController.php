<?php

namespace App\Http\Controllers\Owner;

use App\Actions\Catalog\CreateBookAction;
use App\Actions\Catalog\ListBooksAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\BookIndexRequest;
use App\Http\Requests\Owner\StoreBookRequest;
use App\Http\Resources\BookResource;

class BookController extends Controller
{
    public function index(BookIndexRequest $request, ListBooksAction $action)
    {
        return BookResource::collection($action($request->validated()));
    }

    public function store(StoreBookRequest $request, CreateBookAction $action)
    {
        $book = $action($request->validated(), $request->file('cover'));

        return (new BookResource($book))->response()->setStatusCode(201);
    }
}
