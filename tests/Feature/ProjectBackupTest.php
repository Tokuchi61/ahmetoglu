<?php

use App\Filament\Pages\ManageDataFiles;
use App\Models\Role;
use App\Models\User;
use App\Services\BackupHistory;
use App\Services\BackupInventoryService;
use App\Services\DataBackupService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('yedek türü tek seçimle doğru kapsamı kuyruğa alır', function (string $mode, array $scopes) {
    Storage::fake('local');
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $user = User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web'));
    $this->actingAs($user);
    Livewire::test(ManageDataFiles::class)
        ->fillForm(['name' => 'Deneme', 'mode' => $mode], 'backupForm')
        ->call('createBackup')->assertHasNoErrors();
    expect(array_values(app(BackupHistory::class)->all())[0]['scopes'])->toBe($scopes);
})->with([
    ['full', ['project', 'database']],
    ['project', ['project']],
    ['database', ['database']],
    ['image_folder', ['image_folder']],
]);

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
