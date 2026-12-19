<?php

namespace App\Services;

use App\Models\Category;
use App\Settings\ProductSettings;
use Illuminate\Database\Eloquent\Collection;

final class CategoryService
{
    public function __construct(private readonly ProductListingService $listing) {}

    /** @return Collection<int,Category> */
    public function getRootCategories(?CategoryTreeService $tree = null): Collection
    {
        return Category::where('is_active', true)->whereNull('parent_id')->when(! app(ProductSettings::class)->show_empty_categories, fn ($query) => $query->whereIntegerInRaw('id', ($tree ?? new CategoryTreeService)->ids()))->with('media')->orderBy('sort_order')->orderBy('name')->orderBy('id')->limit(6)->get();
    }

    /**
     * @param  array{q:string,sort:string,per_page:int,category_page:int,page?:int}  $filters
     * @return array<string,mixed>
     */
    public function getDetail(string $slug, array $filters): array
    {
        $tree = new CategoryTreeService($slug);
        $category = $tree->bySlug($slug);
        abort_if($category === null, 404);

        return $this->listing->build($tree, $filters, $category);
    }
}
