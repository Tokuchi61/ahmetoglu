<?php

namespace App\Models;

use App\Models\Concerns\HasCatalogMedia;
use App\Models\Concerns\HasCatalogSlug;
use App\Services\CategoryTreeService;
use App\Services\Seo\SeoService;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;

class Product extends Model implements HasMedia
{
    use HasCatalogMedia, HasCatalogSlug, SoftDeletes;

    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    protected $attributes = ['is_active' => true, 'short_description' => null];

    protected $fillable = ['name', 'slug', 'product_code', 'short_description', 'description', 'is_featured', 'is_active', 'sort_order', 'meta_title', 'meta_description', 'focus_keyword', 'og_title', 'og_description', 'og_image_alt', 'canonical_url', 'is_indexable', 'is_followable', 'use_title_suffix', 'custom_social'];

    protected function casts(): array
    {
        return ['is_indexable' => 'integer', 'is_followable' => 'integer', 'use_title_suffix' => 'boolean', 'custom_social' => 'boolean', 'is_featured' => 'boolean', 'is_active' => 'boolean', 'sort_order' => 'integer'];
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

    protected function shortDescription(): Attribute
    {
        return Attribute::get(function (?string $value): ?string {
            if (filled($value)) {
                return $value;
            }

            $html = preg_replace('~</(?:p|div|li|h[1-6]|blockquote)>|<br\s*/?>~i', ' ', $this->description ?? '');
            $text = Str::squish(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

            return $text === '' ? null : Str::limit($text, 200, '…', preserveWords: true);
        });
    }

    public function cardSummary(): ?string
    {
        $summary = $this->short_description;
        if (blank($summary)) {
            return null;
        }

        if (blank($this->getRawOriginal('short_description'))) {
            $body = preg_replace('~^\s*<h([1-6])\b[^>]*>.*?</h\1>\s*~is', '', $this->description ?? '');
            $summary = Str::limit(SeoService::plain($body), 200, '…', preserveWords: true);
        }

        $title = preg_quote(Str::squish($this->name), '~');
        $summary = preg_replace('~^'.$title.'(?:\s*[:–—.·-]\s*|\s+|$)~iu', '', Str::squish($summary));

        return filled($summary) ? $summary : null;
    }

    public function coverMedia(): MorphOne
    {
        return $this->morphOne($this->getMediaModel(), 'model')
            ->where('collection_name', 'gallery')
            ->orderBy('order_column')->orderBy('id')->limit(1);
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
            if (blank($product->product_code)) {
                $product->product_code = null;
            }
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

    public function scopePubliclyVisible(Builder $query, ?CategoryTreeService $tree = null, ?int $branch = null, bool $probeByProduct = false): Builder
    {
        $ids = ($tree ?? app(CategoryTreeService::class))->ids($branch);

        $links = DB::table('category_product')
            ->select('product_id')->whereIntegerInRaw('category_id', $ids);

        $query->where('products.is_active', true);

        if ($probeByProduct) {
            return $query->where(
                $links->select(DB::raw('1'))->whereColumn('product_id', 'products.id')->limit(1),
                '=',
                1
            );
        }

        return $query->whereIn('products.id', $links);
    }
}
