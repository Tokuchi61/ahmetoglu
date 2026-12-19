<?php

namespace App\Actions;

use App\Models\Product;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\FileAdder;
use Throwable;

final class CopyProduct
{
    public function handle(Product $source): Product
    {
        Gate::authorize('view', $source);
        Gate::authorize('create', Product::class);
        abort_if($source->trashed(), 403);

        return DB::transaction(function () use ($source): Product {
            $copy = new Product(array_intersect_key($source->getAttributes(), array_flip($source->getFillable())));
            $copy->fill(['name' => Str::substr($source->name, 0, 245).' (Kopya)', 'is_active' => false, 'slug' => null, 'product_code' => null, 'canonical_url' => null])->save();
            $copy->categories()->sync($source->categories()->allRelatedIds());
            $copy->relatedProducts()->sync($source->relatedProducts()->allRelatedIds());
            $copy->specifications()->createMany($source->specifications->map(fn ($item): array => $item->only(['name', 'value', 'sort_order'])));
            try {
                foreach ($source->media as $media) {
                    $media->copy($copy, $media->collection_name, $media->disk, fileAdderCallback: fn (FileAdder $adder): FileAdder => $adder
                        ->withCustomProperties(Arr::except($media->custom_properties, ['import_source'])));
                }
            } catch (Throwable $error) {
                $copy->media()->get()->each->delete();
                throw $error;
            }

            return $copy->unsetRelations();
        });
    }
}
