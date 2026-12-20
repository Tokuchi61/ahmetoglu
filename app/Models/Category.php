<?php

namespace App\Models;

use App\Models\Concerns\HasCatalogMedia;
use App\Models\Concerns\HasCatalogSlug;
use App\Services\CategoryTreeService;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Shetabit\Visitor\Traits\Visitable;
use Spatie\MediaLibrary\HasMedia;

class Category extends Model implements HasMedia
{
    use HasCatalogMedia, HasCatalogSlug, SoftDeletes;

    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    use Visitable;

    protected $fillable = ['parent_id', 'name', 'slug', 'description', 'is_active', 'sort_order', 'meta_title', 'meta_description', 'focus_keyword', 'og_title', 'og_description', 'og_image_alt', 'canonical_url', 'is_indexable', 'is_followable', 'use_title_suffix', 'custom_social'];

    protected function casts(): array
    {
        return ['is_indexable' => 'integer', 'is_followable' => 'integer', 'use_title_suffix' => 'boolean', 'custom_social' => 'boolean', 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id')->withTrashed();
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** Serialize hierarchy writes so concurrent parent changes cannot create a cycle. */
    public function save(array $options = []): bool
    {
        if (! $this->isDirty('parent_id') || $this->parent_id === null) {
            return parent::save($options);
        }

        return DB::transaction(function () use ($options): bool {
            $parents = static::withTrashed()->lockForUpdate()->pluck('parent_id', 'id')->all();
            $cursor = $this->parent_id;
            $visited = [];
            while ($cursor !== null) {
                if ((int) $cursor === (int) $this->getKey() || isset($visited[$cursor]) || ! array_key_exists($cursor, $parents)) {
                    throw ValidationException::withMessages(['parent_id' => 'Üst kategori seçimi döngü oluşturamaz ve geçerli bir kategori olmalıdır.']);
                }
                $visited[$cursor] = true;
                $cursor = $parents[$cursor];
            }

            return parent::save($options);
        }, 3);
    }

    protected static function booted(): void
    {
        static::deleting(function (Category $category): void {
            if ($category->isForceDeleting() && $category->products()->withTrashed()->exists()) {
                throw ValidationException::withMessages(['category' => 'Ürünleri bulunan kategori kalıcı olarak silinemez. Önce ürünleri başka kategoriye taşıyın.']);
            }
            if ($category->isForceDeleting() && $category->children()->withTrashed()->exists()) {
                throw ValidationException::withMessages(['category' => 'Alt kategorileri bulunan kategori kalıcı olarak silinemez. Önce alt kategorileri taşıyın veya kaldırın.']);
            }
        });
    }

    /** @return array<int> */
    public static function publiclyVisibleIds(): array
    {
        return app(CategoryTreeService::class)->ids();
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->whereIn('categories.id', static::publiclyVisibleIds());
    }

    /** @return array<int> */
    public function visibleBranchIds(): array
    {
        return $this->exists ? app(CategoryTreeService::class)->ids($this->getKey()) : [];
    }

    /** @return array<int, string> */
    public static function parentOptions(?int $exclude = null): array
    {
        $all = static::query()->orderBy('sort_order')->orderBy('name')->toBase()->get(['id', 'parent_id', 'name'])->keyBy('id');
        $options = [];
        foreach ($all as $category) {
            $names = [];
            $cursor = $category;
            $visited = [];
            $allowed = true;
            while ($cursor !== null) {
                if ($cursor->id === $exclude || isset($visited[$cursor->id])) {
                    $allowed = false;
                    break;
                }
                $visited[$cursor->id] = true;
                array_unshift($names, $cursor->name);
                $cursor = $all->get($cursor->parent_id);
            }
            if ($allowed) {
                $options[$category->id] = implode(' / ', $names);
            }
        }

        return $options;
    }
}
