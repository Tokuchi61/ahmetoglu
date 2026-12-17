<?php

namespace App\Http\Controllers;

use App\Http\Requests\Product\ProductFilterRequest;
use App\Services\ProductService;
use Illuminate\Contracts\View\View;

class ProductController extends Controller
{
    public function index(ProductFilterRequest $request, ProductService $products): View
    {
        return view('product.index', $products->getListing($request->validated()));
    }

    public function show(string $slug, ProductService $products): View
    {
        return view('product.show', $products->getDetail($slug));
    }
}
