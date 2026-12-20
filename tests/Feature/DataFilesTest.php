<?php

use App\Filament\Pages\ManageDataFiles;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\BackupHistory;
use App\Services\DataBackupService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $local = Storage::fake('local');
    $public = Storage::fake('public');
    Storage::fake('product_images');
    Storage::fake('category_images');
    Storage::fake('product_documents');
    config([
        'backup.backup.temporary_directory' => $local->path('.backup-temp'),
        'backup.backup.source.files.relative_path' => dirname($public->path('')),
    ]);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

test('only a super administrator can list private data files', function () {
    $disk = Storage::disk('local');
    $disk->put('backup/site.zip', 'backup');
    $disk->put('import/products.csv', 'import');
    $disk->put('export/products.xlsx', 'export');
    $disk->put('import/private.txt', 'unrelated file');

    $url = ManageDataFiles::getUrl();
    $this->get($url)->assertRedirect();

    $editor = User::factory()->create();
    $editor->givePermissionTo(Permission::findOrCreate('panel.access', 'web'));
    $this->actingAs($editor)->get($url)->assertForbidden();

    $editor->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web'));
    $this->get($url)->assertOk()
        ->assertSeeHtml('role="tablist"')->assertSeeHtml('fi-sc-tabs-tablist')
        ->assertSeeHtml('fi-ta-table-stacked-on-mobile')->assertSee('site.zip')->assertDontSee('products.csv');
    $this->get($url.'?sekme=import')->assertOk()->assertSee('products.csv')->assertDontSee('private.txt');
    $this->get($url.'?sekme=export')->assertOk()->assertSee('products.xlsx');
});

test('a selected backup contains only the requested uploads and stays on the private disk', function (string $scope, string $included, string $excluded) {
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web'));
    $this->actingAs($user);

    Storage::disk('public')->put('images/item.webp', 'image');
    Storage::disk('local')->put('catalog-pdfs/catalog.pdf', 'document');
    Storage::disk('local')->put('import/products.csv', 'private data');

    Livewire::test(ManageDataFiles::class)->assertSeeHtml('wire:submit="createBackup"')->fillForm([
        'name' => 'Deneme',
        'scopes' => [$scope],
    ], 'backupForm')->call('createBackup')->assertHasNoErrors()->assertNotified('Yedek kuyruğa alındı');

    $disk = Storage::disk('local');
    expect($disk->files('backup'))->toBeEmpty();
    expect(array_values(app(BackupHistory::class)->all())[0]['status'])->toBe('pending');
    $this->artisan('queue:work', [
        'connection' => 'manual-backups', '--queue' => 'manual-backups',
        '--memory' => 512, '--stop-when-empty' => true,
    ])->assertSuccessful();
    $files = $disk->files('backup');
    expect($files)->toHaveCount(1)
        ->and($files[0])->toMatch('/^backup\/\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2}_deneme_[a-z0-9]{8}\.zip$/');
    $filename = basename($files[0]);
    $record = app(BackupHistory::class)->all()[$filename];
    expect($record['status'])->toBe('completed')->and($record['bytes'])->toBe($disk->size($files[0]))
        ->and($record['checksum'])->toBe(hash_file('sha256', $disk->path($files[0])));
    $url = route('admin.data-files.backup', $filename);
    $this->get($url)->assertDownload($filename);
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();

    $archive = new ZipArchive;
    expect($archive->open($disk->path($files[0])))->toBeTrue();
    try {
        $entries = collect(range(0, $archive->numFiles - 1))
            ->map(fn (int $index): string => basename(str_replace('\\', '/', $archive->getNameIndex($index))));
        expect($entries->all())->toContain($included)->not->toContain($excluded, 'products.csv');
    } finally {
        $archive->close();
    }

    expect(Storage::disk('public')->files('backup'))->toBeEmpty();
})->with([
    'images' => ['images', 'item.webp', 'catalog.pdf'],
    'documents' => ['files', 'catalog.pdf', 'item.webp'],
]);

test('a full backup includes a SQL dump and uploaded files', function () {
    $binaryPath = config('database.connections.mysql.dump.dump_binary_path');
    if ($binaryPath === '') {
        $this->markTestSkipped('DB_DUMP_BINARY_PATH is required for the dump integration test.');
    }

    Storage::disk('public')->put('images/item.webp', 'image');
    Storage::disk('local')->put('catalog-pdfs/catalog.pdf', 'document');

    $name = app(DataBackupService::class)->create(['database', 'images', 'files'], 'Tam yedek');
    $archive = new ZipArchive;
    expect($archive->open(Storage::disk('local')->path('backup/'.$name)))->toBeTrue();
    try {
        $entries = collect(range(0, $archive->numFiles - 1))
            ->map(fn (int $index): string => basename(str_replace('\\', '/', $archive->getNameIndex($index))));
        expect($entries->all())->toContain('item.webp', 'catalog.pdf');
        expect($entries->contains(fn (string $entry): bool => str_ends_with($entry, '.sql')))->toBeTrue();
    } finally {
        $archive->close();
    }
});
