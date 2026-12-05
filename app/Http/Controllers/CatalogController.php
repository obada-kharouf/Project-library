<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function categories(Request $request)
    {
        $data = $request->validate(['search' => 'nullable|string|max:255']);

        return Category::where('name', 'like', '%'.($data['search'] ?? '').'%')->orderBy('name')->paginate(50);
    }

    public function books(Request $request)
    {
        $data = $request->validate(['search' => 'nullable|string|max:255', 'category_id' => 'nullable|integer|exists:categories,id']);
        $books = Book::with('category')->where('quantity', '>', 0);
        if (isset($data['category_id'])) {
            $books->where('category_id', $data['category_id']);
        }
        if (isset($data['search'])) {
            $term = '%'.$data['search'].'%';
            $books->where(fn ($q) => $q->where('title', 'like', $term)->orWhere('author', 'like', $term));
        }

        return $books->orderBy('id')->paginate(50);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['title' => 'required|string|max:255', 'author' => 'required|string|max:255',
            'category_id' => 'required|integer|exists:categories,id', 'quantity' => 'required|integer|min:0|max:1000000',
            'price' => 'required|numeric|decimal:0,2|min:0|max:9999999999.99', 'description' => 'required|string|max:10000']);

        return response()->json(Book::create($data)->load('category'), 201);
    }
}
