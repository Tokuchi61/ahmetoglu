<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Slide;
use App\Services\ResponsiveImageService;
use App\Settings\BrandingSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('logo küçültülür orijinali korunur ve içerik değiştiğinde adres yenilenir', function () {
    $disk = Storage::fake('public');
    $file = UploadedFile::fake()->image('logo.png', 2172, 724);
    $disk->put('site-branding/logo.png', file_get_contents($file->getRealPath()));
    $original = $disk->get('site-branding/logo.png');
    $branding = app(BrandingSettings::class);
    $branding->site_logo = 'site-branding/logo.png';

    $image = $branding->imageSources('site_logo');

    $outputs = array_values(array_filter($disk->files('images/optimized'), fn (string $path): bool => str_ends_with($path, '.webp')));
    expect($outputs)->toHaveCount(3);
    foreach ($outputs as $path) {
        $dimensions = getimagesize($disk->path($path));
        expect($dimensions[0])->toBeIn([216, 432, 648]);
        expect($dimensions[2])->toBe(IMAGETYPE_WEBP);
        expect($dimensions[0] / $dimensions[1])->toBe(3);
        expect($disk->size($path))->toBeLessThan(strlen($original));
    }
    expect($disk->get('site-branding/logo.png'))->toBe($original);
    expect($image['srcset'])->toContain('216w', '432w', '648w');
    expect($branding->imageSources('site_logo'))->toEqual($image);
    expect($disk->files('images/optimized'))->toHaveCount(4);
    $replacement = UploadedFile::fake()->image('replacement.png', 1200, 400);
    $disk->put('site-branding/logo.png', file_get_contents($replacement->getRealPath()));
    expect($branding->imageSources('site_logo')['src'])->not->toBe($image['src']);
});

test('küçük görsel büyütülmez ve desteklenmeyen kaynak özgün adrese döner', function () {
    $disk = Storage::fake('public');
    $file = UploadedFile::fake()->image('small.png', 90, 30);
    $disk->put('small.png', file_get_contents($file->getRealPath()));
    $disk->put('invalid.png', 'invalid');
    $service = app(ResponsiveImageService::class);

    $image = $service->make($disk->path('small.png'), '/small.png', [216, 432, 648]);

    expect($image['srcset'])->toEndWith('90w');
    expect($disk->files('images/optimized'))->toHaveCount(1);
    expect($service->make($disk->path('invalid.png'), '/invalid.png', [216]))
        ->toEqual(['src' => '/invalid.png', 'srcset' => '', 'width' => 0, 'height' => 0]);
    expect($service->make($disk->path('missing.png'), '/missing.png', [216])['src'])->toBe('/missing.png');
});

test('ana görsel ön yüklemesi mobil ve masaüstü kaynaklarıyla eşleşir', function () {
    Storage::fake('public');
    $slide = Slide::factory()->create(['is_active' => true, 'sort_order' => 0]);
    $image = $slide->backgroundImage();

    $response = $this->get(route('home'))->assertOk();

    $response->assertSee('imagesrcset="'.e($image['srcset']).'"', false)
        ->assertSee('srcset="'.e($image['srcset']).'" sizes="100vw"', false)
        ->assertSee('loading="eager" fetchpriority="high"', false);
    expect(substr_count($response->getContent(), 'rel="preload" as="image"'))->toBe(1);
});

test('ürün listesinin ön yüklemesi kartın küçük görsel kaynaklarıyla eşleşir', function () {
    Storage::fake('public');
    Storage::fake('product_images');
    $category = Category::factory()->create(['is_active' => true]);
    $product = Product::factory()->create(['category_id' => $category->id, 'is_active' => true]);
    $product->addMedia(public_path('images/home/catalog-sample.webp'))->preservingOriginal()->toMediaCollection('gallery');
    $image = $product->fresh()->coverImage();

    $response = $this->get(route('product.index'))->assertOk();

    $response->assertSee('imagesrcset="'.e($image['srcset']).'"', false)
        ->assertSee('srcset="'.e($image['srcset']).'"', false)
        ->assertSee('180w', false)->assertSee('360w', false);
});

test('mevcut görseller kuyruk veya dış süreç başlatmadan hazırlanır', function () {
    $disk = Storage::fake('public');

    $this->artisan('images:optimize')->assertSuccessful();

    expect($disk->files('images/optimized'))->not->toBeEmpty();
});

test('şeffaf boşluk temizlenir logo oranı ve orijinal dosya korunur', function () {
    $disk = Storage::fake('public');
    $source = imagecreatetruecolor(800, 600);
    imagealphablending($source, false);
    imagesavealpha($source, true);
    imagefill($source, 0, 0, imagecolorallocatealpha($source, 0, 0, 0, 127));
    imagefilledrectangle($source, 300, 250, 499, 349, imagecolorallocate($source, 255, 0, 0));
    $disk->makeDirectory('test');
    imagepng($source, $disk->path('test/logo.png'));
    $original = $disk->get('test/logo.png');
    $service = app(ResponsiveImageService::class);

    $logo = $service->make($disk->path('test/logo.png'), '/logo.png', [112, 360, 720], 'logo');

    expect($logo['width'])->toBe(200)->and($logo['height'])->toBe(100);
    expect($logo['srcset'])->toContain('112w', '200w')->not->toContain('360w', '720w');
    expect($disk->get('test/logo.png'))->toBe($original);
    $files = $disk->files('images/optimized');
    expect($service->make($disk->path('test/logo.png'), '/logo.png', [112, 360, 720], 'logo'))->toBe($logo);
    expect($disk->files('images/optimized'))->toBe($files);
});

test('dikey ürün kırpılmaz beyaz zemin korunur ve her kullanım ayrı boyutlanır', function () {
    $disk = Storage::fake('public');
    $source = imagecreatetruecolor(300, 900);
    imagefill($source, 0, 0, imagecolorallocate($source, 255, 255, 255));
    imagefilledrectangle($source, 100, 0, 199, 899, imagecolorallocate($source, 255, 0, 0));
    imagepng($source, $disk->path('portrait.png'));
    $original = $disk->get('portrait.png');
    $service = app(ResponsiveImageService::class);
    $card = $service->make($disk->path('portrait.png'), '/portrait.png', [180, 480], 'product-card');
    $preview = $service->make($disk->path('portrait.png'), '/portrait.png', [88, 176], 'product-preview');
    $gallery = $service->make($disk->path('portrait.png'), '/portrait.png', [640, 1400], 'product-gallery');

    expect([$card['width'], $card['height']])->toBe([480, 480]);
    expect([$preview['width'], $preview['height']])->toBe([176, 176]);
    expect($gallery['width'] / $gallery['height'])->toBeGreaterThan(1.27)->toBeLessThan(1.28);
    expect($card['src'])->not->toBe($preview['src'])->not->toBe($gallery['src']);
    $path = parse_url($card['src'], PHP_URL_PATH);
    $canvas = imagecreatefromwebp($disk->path(substr($path, strpos($path, 'images/optimized/'))));
    $center = imagecolorsforindex($canvas, imagecolorat($canvas, 240, 240));
    $top = imagecolorsforindex($canvas, imagecolorat($canvas, 240, 25));
    $white = imagecolorsforindex($canvas, imagecolorat($canvas, 180, 240));
    $edge = imagecolorsforindex($canvas, imagecolorat($canvas, 0, 0));
    expect($center['red'])->toBeGreaterThan(240)->and($center['green'])->toBeLessThan(20);
    expect($top['red'])->toBeGreaterThan(240)->and($top['green'])->toBeLessThan(20);
    expect($white['red'])->toBeGreaterThan(240)->and($white['green'])->toBeGreaterThan(240);
    expect($edge['alpha'])->toBe(127);
    expect($disk->get('portrait.png'))->toBe($original);
});

test('aynı kaynak farklı logo ölçülerinde ayrı önbellek kullanır ve eksik dosya yeniden üretilir', function () {
    $disk = Storage::fake('public');
    $file = UploadedFile::fake()->image('logo.png', 1000, 500);
    $disk->put('logo.png', file_get_contents($file->getRealPath()));
    $service = app(ResponsiveImageService::class);
    $small = $service->make($disk->path('logo.png'), '/logo.png', [112], 'logo');
    $large = $service->make($disk->path('logo.png'), '/logo.png', [648], 'logo');
    expect($small['srcset'])->toEndWith('112w')->and($large['srcset'])->toEndWith('648w');
    foreach ($disk->files('images/optimized') as $path) {
        if (str_ends_with($path, '.webp')) {
            $disk->delete($path);
        }
    }
    expect($service->make($disk->path('logo.png'), '/logo.png', [648], 'logo'))->toBe($large);
    expect(array_filter($disk->files('images/optimized'), fn (string $path): bool => str_ends_with($path, '.webp')))->toHaveCount(1);
});

test('telefon fotoğrafının EXIF yönü türevde düzeltilir orijinal korunur', function () {
    $disk = Storage::fake('public');
    $source = imagecreatetruecolor(80, 40);
    imagejpeg($source, $disk->path('rotated.jpg'));
    $jpeg = $disk->get('rotated.jpg');
    $exif = "Exif\0\0II".pack('vV', 42, 8).pack('v', 1).pack('vvVV', 0x0112, 3, 1, 6).pack('V', 0);
    $original = substr($jpeg, 0, 2)."\xff\xe1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);
    $disk->put('rotated.jpg', $original);

    $image = app(ResponsiveImageService::class)->make($disk->path('rotated.jpg'), '/rotated.jpg', [80], 'logo');

    expect([$image['width'], $image['height']])->toBe([40, 80]);
    expect($disk->get('rotated.jpg'))->toBe($original);
});
