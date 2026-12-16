<?php

namespace App\Models;

use App\Models\Concerns\HasCatalogMedia;
use App\Models\Concerns\HasCatalogSlug;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\HasMedia;

class Product extends Model implements HasMedia
{
    use HasCatalogMedia, HasCatalogSlug, SoftDeletes;

    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    protected $fillable = ['name', 'slug', 'product_code', 'short_description', 'description', 'is_featured', 'is_active', 'sort_order', 'meta_title', 'meta_description'];

    protected function casts(): array
    {
        return ['is_featured' => 'boolean', 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function specifications(): HasMany
    {
        return $this->hasMany(ProductAttribute::class)->orderBy('sort_order');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function relatedProducts(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'related_products', 'product_id', 'related_product_id');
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
            if (! $product->exists) {
                $product->created_by = auth()->id();
            }
            $product->updated_by = auth()->id();
            if ($product->isDirty('description')) {
                $product->description = Page::sanitizeContent($product->description ?? '');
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

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('products.is_active', true)->whereHas('categories', fn (Builder $categories): Builder => $categories->whereIn('categories.id', Category::publiclyVisibleIds()));
    }

    /** @param array<array{name: string, value: string}> $existing @return array<array{name: string, value: string}> */
    public static function specificationsFromTemplate(AttributeTemplate $template, array $existing = [], bool $confirmed = false): array
    {
        if ($template->trashed() || ! $template->is_active || ($existing !== [] && ! $confirmed)) {
            throw ValidationException::withMessages(['specifications' => 'Mevcut özellikleri değiştirmek için onay verin ve yayındaki bir şablon seçin.']);
        }

        return AttributeTemplate::normalizeSpecifications($template->specifications ?? []);
    }
}
