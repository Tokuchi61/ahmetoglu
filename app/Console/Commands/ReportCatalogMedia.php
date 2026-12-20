<?php

namespace App\Console\Commands;

use App\Models\CatalogMedia;
use App\Models\Product;
use App\Services\CatalogIdentityService;
use App\Services\ManagedFileService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\Support\PathGenerator\PathGeneratorFactory;

#[Signature('catalog:media-report')]
#[Description('Ürün ve kategori görsellerindeki eksik dosyaları ve kayıtsız medya klasörlerini silmeden raporlar.')]
final class ReportCatalogMedia extends Command
{
    public function handle(): int
    {
        $issues = 0;
        $identity = app(CatalogIdentityService::class);
        foreach (CatalogMedia::query()->lazyById(200) as $media) {
            if (! Storage::disk($media->disk)->exists($media->getPathRelativeToRoot())) {
                continue;
            }
            try {
                $type = Relation::getMorphedModel($media->model_type) ?? $media->model_type;
                $ownerQuery = is_subclass_of($type, Model::class) ? $type::query() : null;
                if ($ownerQuery && in_array(SoftDeletes::class, class_uses_recursive($type), true)) {
                    $ownerQuery->withTrashed();
                }
                $owner = $ownerQuery?->find($media->model_id);
                if (! $owner) {
                    throw ValidationException::withMessages(['media' => 'Medyanın içerik kaydı bulunamadı.']);
                }
                if ($owner instanceof Product) {
                    $identity->reference($owner, $media);
                } elseif (! $media->original_checksum || $identity->checksum($media->disk, $media->getPathRelativeToRoot()) !== $media->original_checksum) {
                    throw ValidationException::withMessages(['media' => 'Dosya özeti uyuşmuyor veya ilk kayıt eksik.']);
                }
                foreach (array_keys(array_filter($media->generated_conversions ?? [])) as $conversion) {
                    if (! Storage::disk($media->conversions_disk ?: $media->disk)->exists($media->getPathRelativeToRoot($conversion))) {
                        $issues++;
                        $this->warn("Eksik dönüşüm · {$media->uuid}/{$conversion}");
                    }
                }
            } catch (ValidationException $exception) {
                $issues++;
                $this->warn("Medya {$media->uuid} · ".$exception->validator->errors()->first());
            }
        }
        foreach (['product_images', 'category_images', 'product_documents', 'public'] as $disk) {
            $storage = Storage::disk($disk);
            $known = [];
            foreach (CatalogMedia::query()->where(fn ($query) => $query->where('disk', $disk)->orWhere('conversions_disk', $disk))->lazyById(500) as $row) {
                $directory = rtrim(PathGeneratorFactory::create($row)->getPath($row), '/');
                $known[$directory] = true;
                if ($row->disk === $disk && (basename(str_replace('\\', '/', $row->file_name)) !== $row->file_name || ! $storage->exists($directory.'/'.$row->file_name))) {
                    $issues++;
                    $this->warn("Eksik asıl dosya · $disk/$directory");
                }
            }
            foreach ($storage->directories() as $owner) {
                if (! ctype_digit($owner)) {
                    continue;
                }
                if (isset($known[$owner])) {
                    continue;
                }
                if ($disk === 'public') {
                    $issues++;
                    $this->warn("Kayıtsız medya klasörü · $disk/$owner");

                    continue;
                }
                foreach ($storage->directories($owner) as $directory) {
                    if (ctype_digit(basename($directory)) && ! isset($known[$directory])) {
                        $issues++;
                        $this->warn("Kayıtsız medya klasörü · $disk/$directory");
                    }
                }
            }
        }
        $files = app(ManagedFileService::class);
        foreach (['local' => ['catalog-pdfs'], 'public' => ['catalog-covers', 'reference-logos', 'site-branding', 'seo']] as $disk => $folders) {
            foreach ($folders as $folder) {
                foreach (Storage::disk($disk)->allFiles($folder) as $path) {
                    if (! $files->isReferenced($disk, $path)) {
                        $issues++;
                        $this->warn("Kullanılmayan içerik dosyası · $disk/$path");
                    }
                }
            }
        }
        $this->info("Bulgu sayısı · $issues. Hiçbir dosya değiştirilmedi.");

        return self::SUCCESS;
    }
}
