<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('reset removes old products and media and builds the demo catalog without changing accounts', function () {
    config(['media-library.image_generators' => []]);
    Storage::fake('category_images');
    Storage::fake('product_images');
    Storage::fake('product_documents');
    $user = User::factory()->create();
    $category = Category::factory()->create();
    $old = Product::factory()->create();
    $old->update(['category_id' => ($category)->id]);
    $media = $old->addMedia(UploadedFile::fake()->image('old.png'))->toMediaCollection('gallery');
    $oldPath = $media->getPathRelativeToRoot();
    $uuid = $old->uuid;
    $this->artisan('catalog:reset-demo')->assertExitCode(0);
    expect(Product::withTrashed()->where('uuid', $uuid)->exists())->toBeFalse();
    Storage::disk('product_images')->assertMissing($oldPath);
    $this->assertDatabaseCount('products', 200);
    $this->assertDatabaseCount('categories', 20);
    $this->assertDatabaseHas('users', ['id' => $user->id]);
});
