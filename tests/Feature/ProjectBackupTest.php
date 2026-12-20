<?php

use App\Services\BackupInventoryService;
use App\Services\DataBackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('proje yedeği gizli dosyaları vendor ve yayın ağacını kapsar kendi arşivlerini dışlar', function () {
    foreach (['local', 'public', 'product_images', 'category_images', 'product_documents'] as $disk) {
        Storage::fake($disk);
    }
    $base = base_path();
    $root = Storage::disk('local')->path('project-fixture');
    foreach ([
        '.env' => 'APP_ENV=production',
        'vendor/autoload.php' => '<?php',
        'public/index.php' => '<?php',
        'public/.htaccess' => 'RewriteEngine On',
        'app/Example.php' => '<?php',
        'storage/app/private/backup/old.zip' => 'eski yedek',
        'storage/app/private/.backup-staging/partial.zip' => 'geçici',
        'storage/logs/laravel.log' => 'günlük',
    ] as $file => $content) {
        File::ensureDirectoryExists(dirname($root.'/'.$file));
        File::put($root.'/'.$file, $content);
    }
    app()->setBasePath($root);
    try {
        $filename = app(DataBackupService::class)->create(['project'], 'Proje yedeği');
        $path = Storage::disk('local')->path('backup/'.$filename);
        $manifest = app(BackupInventoryService::class)->verifyArchive($path);
        expect($manifest['files'])->toHaveKeys([
            'public_html/.env', 'public_html/vendor/autoload.php', 'public_html/public/index.php',
            'public_html/public/.htaccess', 'public_html/app/Example.php',
        ]);
        expect(array_keys($manifest['files']))->toHaveCount(5);
    } finally {
        app()->setBasePath($base);
    }
});
