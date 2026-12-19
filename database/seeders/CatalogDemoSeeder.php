<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Seeder;

class CatalogDemoSeeder extends Seeder
{
    public function run(): void
    {
        $science = Category::updateOrCreate(['key' => 'science'], ['ar' => 'علوم', 'en' => 'Science']);
        $novels = Category::updateOrCreate(['key' => 'novels'], ['ar' => 'روايات', 'en' => 'Novels']);

        $books = [
            [$science, 'Introduction to Light', 'مقدمة في الضوء', 'Library Team', 'فريق المكتبة', 8500, 3, 4.5, 220, 2019],
            [$science, 'The Night Sky', 'السماء في الليل', 'Library Team', 'فريق المكتبة', 9000, 2, 4.0, 180, 2021],
            [$novels, 'The Old Garden', 'الحديقة القديمة', 'Sample Author', 'مؤلف تجريبي', 7000, 5, 3.5, 310, 2015],
            [$novels, 'Winter Letters', 'رسائل الشتاء', 'Sample Author', 'مؤلف تجريبي', 6500, 0, 4.8, 275, 2023],
        ];
        foreach ($books as [$category, $title, $titleAr, $author, $authorAr, $price, $stock, $rating, $pages, $year]) {
            Book::updateOrCreate(['category_id' => $category->id, 'title' => $title], [
                'title_ar' => $titleAr, 'author' => $author, 'author_ar' => $authorAr, 'cover' => null,
                'desc_ar' => 'كتاب تجريبي لعرض الكتالوج.', 'desc_en' => 'A sample book to demo the catalog.',
                'price' => $price, 'stock' => $stock, 'rating' => $rating, 'pages' => $pages, 'year' => $year,
                'publisher_en' => 'Demo Press', 'publisher_ar' => 'دار العرض',
            ]);
        }
    }
}
