<?php

namespace App\Http\Controllers;

use App\Http\Requests\Product\ProductFilterRequest;
use App\Services\CategoryService;
use Illuminate\Contracts\View\View;

class CategoryController extends Controller
{
    public function show(ProductFilterRequest $request, string $slug, CategoryService $categories): View
    {
        return view('category.show', $categories->getDetail($slug, $request->validated()));
    }
}
