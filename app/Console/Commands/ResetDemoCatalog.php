<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductTransfer;
use App\Services\DataBackupService;
use Database\Seeders\ProductCatalogSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

#[Signature('catalog:reset-demo {--backup : Silmeden önce SQL ve dosya yedeği oluştur}')]
#[Description('Yerel katalog verisini temizleyip 20 kategori ve 200 örnek ürün oluşturur.')]
class ResetDemoCatalog extends Command
{
    private const MERGED_MIGRATIONS = [
        '2026_12_16_150352_add_soft_deletes_to_authorization_tables',
        '2026_12_16_160532_add_navigation_visibility_to_pages_table',
        '2026_12_16_184550_remove_catalog_attribute_templates_and_definitions',
        '2026_12_16_185017_update_product_code_and_active_defaults_on_products_table',
        '2026_12_16_185149_merge_product_covers_into_gallery',
        '2026_12_18_175924_add_seo_fields_to_public_content',
        '2026_12_19_060826_add_catalog_order_index_to_products_table',
        '2026_12_19_072226_distribute_catalog_revisions',
        '2026_12_19_115141_add_cover_path_to_catalogs_table',
        '2026_12_19_120000_add_show_on_home_to_references_table',
        '2026_12_19_142125_add_catalog_seo_fields',
        '2026_12_19_194712_add_catalog_identity_to_products_and_media',
    ];

    public function handle(DataBackupService $backup): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('Örnek katalog sıfırlaması yalnızca yerel ve test ortamında kullanılabilir.');

            return self::FAILURE;
        }
        if (ProductTransfer::query()->whereIn('status', ['pending', 'running'])->exists()
            || DB::table('product_transfer_media')->whereIn('status', ['pending', 'running'])->exists()) {
            $this->error('Önce devam eden ürün aktarımlarını tamamlayın.');

            return self::FAILURE;
        }
        if ($this->option('backup')) {
            $this->info('Koruma yedeği · '.$backup->create(['database', 'images', 'files'], 'Katalog yenileme öncesi'));
        }
        Cache::store('file')->lock('catalog-data-integrity', 3600)->block(15, function (): void {
            foreach (Product::withTrashed()->lazyById(100) as $product) {
                $product->forceDelete();
            }
            while (Category::withTrashed()->exists()) {
                $leaves = Category::withTrashed()->whereDoesntHave('children', fn ($query) => $query->withTrashed())->get();
                if ($leaves->isEmpty()) {
                    throw new RuntimeException('Kategori ağacında döngü var. Önce üst kategori ilişkilerini düzeltin.');
                }
                $leaves->each->forceDelete();
            }
            if ($this->call('db:seed', ['--class' => ProductCatalogSeeder::class, '--no-interaction' => true]) !== self::SUCCESS) {
                throw new RuntimeException('Örnek katalog oluşturulamadı. Koruma yedeğini ve hata kaydını kontrol edin.');
            }
            DB::table('migrations')->whereIn('migration', self::MERGED_MIGRATIONS)->delete();
            DB::table('migrations')->where('migration', '2026_12_19_070929_optimize_catalog_reads')
                ->update(['migration' => '2026_12_19_070929_create_catalog_totals_table']);
        });
        $this->info('Örnek katalog oluşturuldu · '.Category::count().' kategori, '.Product::count().' ürün.');

        return self::SUCCESS;
    }
}
