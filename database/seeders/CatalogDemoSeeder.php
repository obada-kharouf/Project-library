<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Seeder;

class CatalogDemoSeeder extends Seeder
{
    public function run(): void
    {
        $category = Category::firstOrCreate(['name' => 'علوم']);
        foreach (['مقدمة في الضوء', 'السماء في الليل'] as $title) {
            Book::firstOrCreate(['category_id' => $category->id, 'title' => $title, 'author' => 'فريق المكتبة'],
                ['quantity' => 3, 'price' => '8.50', 'description' => 'كتاب تجريبي لعرض دورة الاستعارة.']);
        }
    }
}
