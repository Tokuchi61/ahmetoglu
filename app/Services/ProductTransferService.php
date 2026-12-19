<?php

namespace App\Services;

use App\Jobs\ProcessProductTransfer;
use App\Models\Product;
use App\Models\ProductTransfer;
use App\Models\User;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use RuntimeException;
use Throwable;
use ZipArchive;

class ProductTransferService
{
    public const FORMATS = ['xlsx' => 'Excel (.xlsx)', 'csv' => 'CSV (.csv)'];

    public const MAX_FILE_KILOBYTES = 10240;

    /** @return array<string, string> */
    public function files(string $directory): array
    {
        $extensions = $directory === 'backup' ? ['zip'] : array_keys(self::FORMATS);

        return collect(Storage::disk('local')->files($directory))
            ->filter(fn (string $path): bool => in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), $extensions, true))
            ->filter(fn (string $path): bool => $this->privateFile($directory, basename($path)) !== null)
            ->mapWithKeys(fn (string $path): array => [basename($path) => basename($path)])
            ->sortDesc()
            ->all();
    }

    public function privateFile(string $directory, string $filename): ?string
    {
        if (! in_array($directory, ['backup', 'import', 'export'], true)
            || $filename === '' || strpbrk($filename, "/\\:\0") !== false) {
            return null;
        }

        $disk = Storage::disk('local');
        $folder = $disk->path($directory);
        $root = realpath($folder);
        $candidate = $disk->path($directory.'/'.$filename);
        $resolved = realpath($candidate);

        return $root !== false && $resolved !== false && ! is_link($folder) && ! is_link($candidate)
            && dirname($resolved) === $root && is_file($resolved) ? $resolved : null;
    }

    public function queueImport(User $user, ?UploadedFile $upload, ?string $filename): ProductTransfer
    {
        $disk = Storage::disk('local');
        $name = $upload ? $upload->getClientOriginalName() : ($filename ?? '');
        $format = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $path = $upload ? $upload->getRealPath() : $this->privateFile('import', $name);

        if (! isset(self::FORMATS[$format]) || ! $path || ! is_file($path) || filesize($path) > self::MAX_FILE_KILOBYTES * 1024) {
            throw ValidationException::withMessages(['file' => '10 MB veya daha küçük bir XLSX ya da CSV dosyası seçin.']);
        }

        $identifier = (string) Str::uuid();
        $snapshot = "import/.processing/{$identifier}.{$format}";
        $uploadedPath = null;

        try {
            if ($upload) {
                $base = Str::limit(Str::slug(pathinfo($name, PATHINFO_FILENAME)), 70, '') ?: 'urunler';
                $name = "{$base}_{$identifier}.{$format}";
                $uploadedPath = $upload->storeAs('import', $name, ['disk' => 'local', 'visibility' => 'private']);
                if (! $uploadedPath) {
                    throw new RuntimeException('İçe aktarma dosyası kaydedilemedi.');
                }
            }

            if (! $disk->copy($uploadedPath ?: "import/{$name}", $snapshot)) {
                throw new RuntimeException('İçe aktarma dosyasının çalışma kopyası oluşturulamadı.');
            }

            return $this->queue($user, 'import', $format, $name, $snapshot);
        } catch (Throwable $exception) {
            $disk->delete(array_filter([$snapshot, $uploadedPath]));

            throw $exception;
        }
    }

    public function queueExport(User $user, string $format, int $limit, int $afterProductId): ProductTransfer
    {
        validator(
            ['format' => $format, 'limit' => $limit, 'after' => $afterProductId],
            ['format' => ['required', 'in:xlsx,csv'], 'limit' => ['integer', 'between:1,'.ProductTransfer::MAX_ROWS], 'after' => ['integer', 'min:0']],
        )->validate();

        $filename = 'urunler_'.now('Europe/Istanbul')->format('Y-m-d_H-i-s').'_'.Str::lower(Str::random(8)).'.'.$format;

        return $this->queue($user, 'export', $format, $filename, 'export/'.$filename, $limit, $afterProductId);
    }

    private function queue(User $user, string $direction, string $format, string $filename, string $path, int $limit = ProductTransfer::MAX_ROWS, int $afterProductId = 0): ProductTransfer
    {
        return DB::transaction(function () use ($user, $direction, $format, $filename, $path, $limit, $afterProductId): ProductTransfer {
            $transfer = ProductTransfer::query()->create([
                'user_id' => $user->id,
                'direction' => $direction,
                'format' => $format,
                'filename' => $filename,
                'path' => $path,
                'row_limit' => $limit,
                'after_product_id' => $afterProductId,
            ]);

            Bus::dispatch(new ProcessProductTransfer($transfer->id));

            return $transfer;
        });
    }

    public function import(ProductTransfer $transfer): void
    {
        $path = Storage::disk('local')->path($transfer->path);
        if (! is_file($path) || filesize($path) > self::MAX_FILE_KILOBYTES * 1024) {
            throw new DomainException('İçe aktarma dosyası bulunamadı veya 10 MB sınırını aşıyor.');
        }

        if ($transfer->format === 'xlsx') {
            $this->validateWorkbook($path);
        }

        $import = new ProductSpreadsheetImport($transfer);
        Excel::import($import, $transfer->path, 'local', $transfer->format === 'csv' ? 'Csv' : 'Xlsx');
        $import->saveProgress();
    }

    public function export(ProductTransfer $transfer): void
    {
        $ids = Product::query()->where('id', '>', $transfer->after_product_id)
            ->orderBy('id')->limit($transfer->row_limit)->pluck('id')->all();
        $transfer->update(['total_rows' => count($ids)]);

        $disk = Storage::disk('local');
        $staging = 'export/.processing/'.$transfer->filename;

        try {
            if (! Excel::store(new ProductSpreadsheetExport($transfer, $ids), $staging, 'local', $transfer->format === 'csv' ? 'Csv' : 'Xlsx')
                || ! $disk->move($staging, $transfer->path)) {
                throw new RuntimeException('Dışa aktarma dosyası kaydedilemedi.');
            }
        } finally {
            $disk->delete($staging);
        }
    }

    private function validateWorkbook(string $path): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new DomainException('Geçerli bir XLSX dosyası seçin.');
        }

        try {
            $expandedBytes = 0;
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $entry = $zip->statIndex($index);
                $expandedBytes += $entry['size'] ?? 0;
                if ($expandedBytes > 100 * 1024 * 1024) {
                    throw new DomainException('Excel dosyasının açılmış boyutu 100 MB sınırını aşıyor.');
                }
            }
        } finally {
            $zip->close();
        }
    }
}
