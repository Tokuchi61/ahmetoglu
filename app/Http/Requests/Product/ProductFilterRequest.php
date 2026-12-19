<?php

namespace App\Http\Requests\Product;

use App\Services\ProductListingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductFilterRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $search = $this->query('q');
        $sort = $this->query('sort');
        $size = $this->integer('per_page', 12);
        $page = filter_var($this->query('page'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => intdiv(PHP_INT_MAX, max(ProductListingService::SIZES))],
        ]);
        $this->merge([
            'page' => $page ?: 1,
            'q' => is_string($search) ? Str::substr(Str::squish($search), 0, 100) : '',
            'sort' => is_string($sort) && isset(ProductListingService::SORTS[$sort]) ? $sort : 'catalog',
            'per_page' => in_array($size, ProductListingService::SIZES, true) ? $size : 12,
            'category_page' => max(0, $this->integer('category_page')),
        ]);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'q' => ['string', 'max:100'],
            'sort' => [Rule::in(array_keys(ProductListingService::SORTS))],
            'per_page' => [Rule::in(ProductListingService::SIZES)],
            'page' => ['integer', 'min:1'],
            'category_page' => ['integer', 'min:0'],
        ];
    }
}
