<?php

namespace App\Actions\Catalog;

use App\Models\Category;

class CreateCategoryAction
{
    /** @param array{key: string, ar: string, en: string} $data */
    public function __invoke(array $data): Category
    {
        return Category::create($data);
    }
}
