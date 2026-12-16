<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class CatalogController extends Controller
{
    public function index(?string $slug = null): View
    {
        $category = $slug === null ? null : Category::publiclyVisible()->where('slug', $slug)->firstOrFail();
        $categories = Category::publiclyVisible()->where('parent_id', $category?->id)->orderBy('sort_order')->orderBy('name')->get();
        $products = Product::publiclyVisible()->with('media')->when($category, fn (Builder $query): Builder => $query->whereHas('categories', fn (Builder $query): Builder => $query->whereIn('categories.id', $category->visibleBranchIds())))->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('id')->paginate(12);

        return view('catalog', ['category' => $category, 'categories' => $categories, 'products' => $products, 'title' => $category?->name ?? 'Ürünler', 'description' => $category?->description ?: 'Ürün gruplarımızı ve teknik özelliklerini inceleyin.']);
    }

    public function show(string $slug): View
    {
        $product = Product::publiclyVisible()->with(['media', 'specifications'])->where('slug', $slug)->firstOrFail();
        $categories = $product->categories()->publiclyVisible()->get();
        $products = $product->relatedProducts()->publiclyVisible()->with('media')->orderBy('sort_order')->get();

        return view('catalog', ['product' => $product, 'categories' => $categories, 'products' => $products, 'title' => $product->meta_title ?: $product->name, 'description' => $product->meta_description ?: ($product->short_description ?: $product->name), 'content' => Page::sanitizeContent($product->description ?? '')]);
    }
}
