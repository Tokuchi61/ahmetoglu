<?php

namespace App\Services;

use App\Jobs\ProcessProductTransfer;
use App\Models\Product;
use App\Models\ProductTransfer;
use DomainException;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use RuntimeException;
use ZipArchive;

class ProductExportPipeline
{
    /** @param list<array{id: int, uuid: string}> $products */
    public function prepare(ProductTransfer $transfer, array $products): void
    {
        if (! str_ends_with($transfer->filename, '.zip')
            && (! str_ends_with($transfer->filename, '_001.'.$transfer->format) || count($products) > ProductTransfer::EXPORT_PART_ROWS)) {
            $stem = preg_replace('/(?:_001)?\.(xlsx|csv)$/', '', $transfer->filename);
            $filename = $stem.(count($products) > ProductTransfer::EXPORT_PART_ROWS ? '.zip' : '_001.'.$transfer->format);
            $transfer->update(['filename' => $filename, 'path' => 'export/'.$filename]);
        }
        $rows = [];
        foreach ($products as $index => $product) {
            $rows[] = [
                'transfer_id' => $transfer->id, 'row_number' => $index + 1,
                'payload' => json_encode($product, JSON_THROW_ON_ERROR), 'status' => 'pending',
                'created_at' => now(), 'updated_at' => now(),
            ];
        }
        foreach (array_chunk($rows, 250) as $chunk) {
            DB::table('product_transfer_rows')->insert($chunk);
        }
        $this->saveManifest($transfer, []);
        $transfer->update(['prepared_at' => now(), 'total_rows' => count($products)]);
    }

    public function advance(ProductTransfer $transfer): bool
    {
        if (! $transfer->prepared_at) {
            DB::transaction(fn () => $this->prepare($transfer, Product::query()->where('id', '>', $transfer->after_product_id)
                ->orderBy('id')->limit($transfer->row_limit)->get(['id', 'uuid'])->toArray()));
        }
        $disk = Storage::disk('local');
        $directory = 'export/.processing/transfer-'.$transfer->id;
        $disk->makeDirectory($directory);
        $parts = $this->parts($transfer);
        $rows = DB::table('product_transfer_rows')->where('transfer_id', $transfer->id)->where('status', 'pending')
            ->orderBy('row_number')->limit(ProductTransfer::EXPORT_PART_ROWS)->get();
        if ($rows->isNotEmpty() || $parts === []) {
            $identities = $rows->map(fn ($row): array => json_decode($row->payload, true, flags: JSON_THROW_ON_ERROR));
            $ids = $identities->pluck('id')->all();
            $current = Product::query()->whereIntegerInRaw('id', $ids)->pluck('uuid', 'id');
            foreach ($identities as $identity) {
                if (($current[$identity['id']] ?? null) !== $identity['uuid']) {
                    throw new DomainException('Dışa aktarma listesindeki bir ürün silindi veya UUID eşleşmesi değişti. Yeni bir aktarım başlatın.');
                }
            }
            $stem = preg_replace('/(?:_001)?\.(?:zip|xlsx|csv)$/', '', $transfer->filename);
            $filename = $stem.'_'.str_pad((string) (count($parts) + 1), 3, '0', STR_PAD_LEFT).'.'.$transfer->format;
            $path = $directory.'/'.$filename;
            while (true) {
                $writer = new ProductSpreadsheetExport($transfer, $ids, trackProgress: false);
                if ($transfer->format === 'csv') {
                    $writer->writeCsv($disk->path($path));
                } elseif (! Excel::store($writer, $path, 'local', 'Xlsx')) {
                    throw new RuntimeException('Dışa aktarma parçası kaydedilemedi.');
                }
                if ($writer->writtenRows !== count($ids)) {
                    throw new DomainException('Aktarım sırasında bir ürün silindi. Eksik dosya yayımlanmadı. Yeni bir aktarım başlatın.');
                }
                try {
                    ProductSpreadsheetFormat::validateFile($disk->path($path), $transfer->format);

                    break;
                } catch (DomainException $exception) {
                    if (count($ids) <= 1 || (! str_contains($exception->getMessage(), '10 MB') && ! str_contains($exception->getMessage(), '100 MB'))) {
                        throw $exception;
                    }
                    $rows = $rows->take(max(1, intdiv(count($ids), 2)));
                    $ids = $ids === [] ? [] : array_slice($ids, 0, $rows->count());
                }
            }
            $parts[] = ['filename' => $filename, 'rows' => count($ids), 'bytes' => $disk->size($path), 'sha256' => hash_file('sha256', $disk->path($path))];
            DB::transaction(function () use ($transfer, $rows, $ids, $parts): void {
                DB::table('product_transfer_rows')->whereIn('id', $rows->pluck('id'))->update(['status' => 'processed', 'updated_at' => now()]);
                $this->saveManifest($transfer, $parts);
                $transfer->update(['processed_rows' => $transfer->processed_rows + count($ids), 'last_product_id' => $ids === [] ? null : end($ids)]);
            });
        }
        if (DB::table('product_transfer_rows')->where('transfer_id', $transfer->id)->where('status', 'pending')->exists()) {
            if (! str_ends_with($transfer->filename, '.zip')) {
                $filename = preg_replace('/(?:_001)?\.(xlsx|csv)$/', '.zip', $transfer->filename);
                $transfer->update(['filename' => $filename, 'path' => 'export/'.$filename]);
            }
            Bus::dispatch((new ProcessProductTransfer($transfer->id))->afterCommit());

            return false;
        }
        $this->publish($transfer, $parts, $directory);

        return true;
    }

    /** @return list<array{filename: string, rows: int, bytes: int, sha256: string}> */
    public function parts(ProductTransfer $transfer): array
    {
        $payload = DB::table('product_transfer_rows')->where('transfer_id', $transfer->id)->where('row_number', 0)->value('payload');

        return $payload ? json_decode($payload, true, flags: JSON_THROW_ON_ERROR)['parts'] ?? [] : [];
    }

    /** @param list<array{filename: string, rows: int, bytes: int, sha256: string}> $parts */
    private function saveManifest(ProductTransfer $transfer, array $parts): void
    {
        DB::table('product_transfer_rows')->updateOrInsert(['transfer_id' => $transfer->id, 'row_number' => 0], [
            'payload' => json_encode(['transfer_id' => $transfer->id, 'version' => ProductSpreadsheetFormat::VERSION, 'format' => $transfer->format, 'parts' => $parts], JSON_THROW_ON_ERROR),
            'status' => 'metadata', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** @param list<array{filename: string, rows: int, bytes: int, sha256: string}> $parts */
    private function publish(ProductTransfer $transfer, array $parts, string $directory): void
    {
        $disk = Storage::disk('local');
        foreach ($parts as $part) {
            $source = $directory.'/'.$part['filename'];
            if (! $disk->exists($source) || $disk->size($source) !== $part['bytes'] || hash_file('sha256', $disk->path($source)) !== $part['sha256']) {
                throw new DomainException('Dışa aktarma parçasının bütünlük kontrolü başarısız. Yeni bir aktarım başlatın.');
            }
        }
        if (str_ends_with($transfer->filename, '.zip')) {
            $archive = $directory.'/'.$transfer->filename;
            $zip = new ZipArchive;
            if ($zip->open($disk->path($archive), ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Aktarım arşivi oluşturulamadı.');
            }
            try {
                foreach ($parts as $part) {
                    if (! $zip->addFile($disk->path($directory.'/'.$part['filename']), $part['filename'])) {
                        throw new RuntimeException('Aktarım parçası arşive eklenemedi.');
                    }
                    if (! $zip->setCompressionName($part['filename'], $transfer->format === 'xlsx' ? ZipArchive::CM_STORE : ZipArchive::CM_DEFLATE, 1)) {
                        throw new RuntimeException('Aktarım arşivi sıkıştırma ayarı uygulanamadı.');
                    }
                }
                if (! $zip->addFromString('manifest.json', json_encode(['transfer_id' => $transfer->id, 'version' => ProductSpreadsheetFormat::VERSION, 'parts' => $parts], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT))) {
                    throw new RuntimeException('Aktarım envanteri arşive eklenemedi.');
                }
            } finally {
                if (! $zip->close()) {
                    throw new RuntimeException('Aktarım arşivi tamamlanamadı.');
                }
            }
            if ($zip->open($disk->path($archive), ZipArchive::CHECKCONS) !== true) {
                throw new DomainException('Aktarım arşivinin bütünlük kontrolü başarısız.');
            }
            try {
                foreach ($parts as $part) {
                    $stream = $zip->getStream($part['filename']);
                    if ($stream === false) {
                        throw new DomainException('Aktarım arşivinde eksik parça var.');
                    }
                    try {
                        $hash = hash_init('sha256');
                        $bytes = hash_update_stream($hash, $stream);
                        if ($bytes !== $part['bytes'] || hash_final($hash) !== $part['sha256']) {
                            throw new DomainException('Aktarım arşivinde bozuk parça var.');
                        }
                    } finally {
                        fclose($stream);
                    }
                }
            } finally {
                $zip->close();
            }
            if (! $disk->copy($archive, $transfer->path)) {
                throw new RuntimeException('Aktarım arşivi yayımlanamadı.');
            }
        }
        foreach ($parts as $part) {
            if (! $disk->copy($directory.'/'.$part['filename'], 'export/'.$part['filename'])) {
                throw new RuntimeException('Aktarım parçası yayımlanamadı.');
            }
        }
        $payload = DB::table('product_transfer_rows')->where('transfer_id', $transfer->id)->where('row_number', 0)->value('payload');
        $manifest = json_decode($payload, true, flags: JSON_THROW_ON_ERROR);
        $manifest['download'] = ['bytes' => $disk->size($transfer->path), 'sha256' => hash_file('sha256', $disk->path($transfer->path))];
        DB::table('product_transfer_rows')->where('transfer_id', $transfer->id)->where('row_number', 0)
            ->update(['payload' => json_encode($manifest, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
    }
}
