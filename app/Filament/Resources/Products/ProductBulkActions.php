<?php

namespace App\Filament\Resources\Products;

use App\Models\Category;
use App\Models\Product;
use App\Services\CategoryTreeService;
use App\Services\Seo\SeoAnalysisService;
use App\Services\Seo\SeoService;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Collection as Products;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class ProductBulkActions
{
    public static function group(): BulkActionGroup
    {
        $actions = [];
        foreach (['activate' => 'Aktifleştir', 'deactivate' => 'Pasifleştir', 'feature' => 'Öne çıkar', 'unfeature' => 'Öne çıkarmayı kaldır', 'attach' => 'Kategori ekle', 'detach' => 'Kategori kaldır', 'sort' => 'Sıralamayı düzenle', 'seo' => 'SEO kontrolü'] as $key => $label) {
            $permission = $key === 'seo' ? 'products.view' : 'products.update';
            $actions[] = BulkAction::make($key)->label($label)->visible(fn (): bool => Gate::allows('products.bulkUpdate') && Gate::allows($permission))->requiresConfirmation()
                ->schema(match ($key) {
                    'attach','detach' => [Select::make('category')->label('Kategori')->options(fn (): array => Category::parentOptions())->searchable()->required()],
                    'sort' => [TextInput::make('start')->label('Başlangıç sırası')->helperText('Ürünlere kayıt numarasına göre artan sıra verilir.')->integer()->minValue(0)->maxValue(999999)->required()],
                    default => [],
                })->action(fn (Collection $records, array $data) => self::execute($key, $records, $data))->deselectRecordsAfterCompletion();
        }

        return BulkActionGroup::make($actions)->label('Toplu işlemler');
    }

    /** @param Collection<int,Product> $records
     * @param array{category?:int,start?:int} $data */
    private static function execute(string $key, Collection $records, array $data): void
    {
        Gate::authorize('products.bulkUpdate');
        if ($key === 'seo') {
            self::audit($records);

            return;
        }
        DB::transaction(function () use ($key, $records, $data): void {
            $products = Product::withTrashed()->whereKey($records->pluck('id')->all())->orderBy('id')->lockForUpdate()->get();
            $category = in_array($key, ['attach', 'detach'], true) ? Category::findOrFail($data['category']) : null;
            foreach ($products as $index => $product) {
                Gate::authorize('update', $product);
                if ($product->trashed()) {
                    abort(403);
                }
                if ($category) {
                    if ($key === 'attach') {
                        $product->categories()->syncWithoutDetaching([$category->id]);
                    } else {
                        if (! $product->categories()->where('categories.id', '!=', $category->id)->exists()) {
                            throw ValidationException::withMessages(['category' => 'Her üründe en az bir kategori kalmalıdır.']);
                        }
                        $product->categories()->detach($category->id);
                    }
                    $product->touch();
                } else {
                    $product->update(match ($key) {
                        'activate','deactivate' => ['is_active' => $key === 'activate'],
                        'feature','unfeature' => ['is_featured' => $key === 'feature'],
                        'sort' => ['sort_order' => $data['start'] + $index],
                    });
                }
            }
        });
        Notification::make()->title($records->count().' ürün güncellendi')->success()->send();
    }

    /** @param Collection<int,Product> $records */
    private static function audit(Collection $records): void
    {
        $results = [];
        $seo = app(SeoService::class);
        $analysis = app(SeoAnalysisService::class);
        $visible = (new CategoryTreeService)->ids();
        (new Products($records->all()))->load([
            'media',
            'categories' => fn ($query) => $query->whereIntegerInRaw('categories.id', $visible)->orderBy('categories.id')->select('categories.id', 'categories.name'),
        ]);
        foreach ($records as $product) {
            Gate::authorize('view', $product);
            $data = $product->getAttributes();
            $data['category_name'] = $product->categories->first()?->name;
            $result = $analysis->analyze($seo->resolve('product', $data, $product), $data);
            $results[] = $product->name.' ('.$result['score'].'/100) '.implode(' ', $result['warnings']);
        }
        Notification::make()->title('SEO kontrolü · '.count($results).' ürün')->body(implode(' • ', $results))->persistent()->send();
    }
}
