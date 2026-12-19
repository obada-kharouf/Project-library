<?php

namespace App\Actions\Catalog;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class CreateBookAction
{
    public function __invoke(array $data, ?UploadedFile $cover): Book
    {
        $data['category_id'] = Category::where('key', $data['category'])->value('id');
        unset($data['category'], $data['cover']);
        // Null optional fields are dropped so the column defaults apply; 0 is kept.
        $data = array_filter($data, fn ($v) => $v !== null);
        $path = $cover?->store('covers', 'public');

        try {
            return DB::transaction(fn () => Book::create($data + ['cover' => $path])->refresh()->load('category'));
        } catch (Throwable $e) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            throw $e;
        }
    }
}
