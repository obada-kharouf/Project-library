<?php

namespace App\Http\Controllers\Owner;

use App\Actions\Catalog\CreateCategoryAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StoreCategoryRequest;
use App\Http\Resources\CategoryResource;

class CategoryController extends Controller
{
    public function store(StoreCategoryRequest $request, CreateCategoryAction $action)
    {
        return (new CategoryResource($action($request->validated())))->response()->setStatusCode(201);
    }
}
