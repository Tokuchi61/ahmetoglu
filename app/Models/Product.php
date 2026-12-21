<?php

namespace App\Models;

use App\Models\Concerns\HasCatalogMedia;
use App\Models\Concerns\HasCatalogSlug;
use App\Services\CategoryTreeService;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Shetabit\Visitor\Traits\Visitable;
use Spatie\MediaLibrary\HasMedia;

class Product extends Model implements HasMedia
{
    use HasCatalogMedia, HasCatalogSlug, SoftDeletes;

    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    use Visitable;

    protected $attributes = ['is_active' => true, 'specifications' => '[]'];

    protected $fillable = ['category_id', 'specifications', 'name', 'slug', 'product_code', 'description', 'is_featured', 'is_active', 'sort_order', 'meta_title', 'meta_description', 'focus_keyword', 'og_title', 'og_description', 'og_image_alt', 'canonical_url', 'is_indexable', 'is_followable', 'use_title_suffix', 'custom_social'];

    protected function casts(): array
    {
        return ['specifications' => 'array', 'category_id' => 'integer', 'is_indexable' => 'integer', 'is_followable' => 'integer', 'use_title_suffix' => 'boolean', 'custom_social' => 'boolean', 'is_featured' => 'boolean', 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public static function suggestSlug(?string $name): ?string
    {
        if (blank($name)) {
            return null;
        }

        $product = new self(['name' => $name]);
        $product->generateSlug();

        return $product->slug;
    }

    public function coverMedia(): MorphOne
    {
        return $this->morphOne($this->getMediaModel(), 'model')
            ->where('collection_name', 'gallery')
            ->orderBy('order_column')->orderBy('id')->limit(1);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by')->withTrashed();
    }

    public function deleter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by')->withTrashed();
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product): void {
            if ($product->isDirty('specifications')) {
                validator(['specifications' => $product->specifications], [
                    'specifications' => ['nullable', 'array', 'list', 'max:100'],
                    'specifications.*.name' => ['required', 'string', 'max:100'],
                    'specifications.*.value' => ['required', 'string', 'max:500'],
                    'specifications.*.sort_order' => ['sometimes', 'integer', 'min:0'],
                ])->validate();
            }
            if (! $product->exists && blank($product->uuid)) {
                $product->uuid = (string) Str::uuid();
            }
            if (! Str::isUuid($product->uuid) || ($product->exists && $product->isDirty('uuid'))) {
                throw ValidationException::withMessages(['uuid' => 'Ürünün kalıcı kimliği geçersiz veya değiştirilmiş.']);
            }
            if (! $product->exists) {
                $product->created_by = auth()->id();
            }
            $product->updated_by = auth()->id();
            if (blank($product->product_code)) {
                $product->product_code = null;
            }
            if ($product->isDirty('description') && $product->description !== null) {
                $product->description = Page::sanitizeContent($product->description);
            }
        });
        static::deleting(function (Product $product): void {
            if (! $product->isForceDeleting()) {
                $product->forceFill(['deleted_by' => auth()->id(), 'updated_by' => auth()->id()])->saveQuietly();
            }
        });
        static::restoring(function (Product $product): void {
            $product->deleted_by = null;
            $product->updated_by = auth()->id();
        });
    }

    public function scopePubliclyVisible(Builder $query, ?CategoryTreeService $tree = null, ?int $branch = null): Builder
    {
        $ids = ($tree ?? app(CategoryTreeService::class))->ids($branch);

        return $query->where('products.is_active', true)->whereIntegerInRaw('products.category_id', $ids);
    }
}
