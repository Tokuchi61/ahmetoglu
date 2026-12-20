<?php

namespace App\Services;

use App\Models\ProductTransfer;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;

class ProductImportPreparation
{
    public const CHUNK_ROWS = 200;

    public function advance(ProductTransfer $transfer): bool
    {
        $path = Storage::disk('local')->path($transfer->path);
        ProductSpreadsheetFormat::validateFile($path, $transfer->format);

        return DB::transaction(function () use ($transfer, $path): bool {
            $checkpoint = DB::table('product_transfer_rows')->where('transfer_id', $transfer->id)->where('row_number', 0)->first();
            $state = $checkpoint ? json_decode($checkpoint->payload, true, flags: JSON_THROW_ON_ERROR) : ['index' => 0, 'offset' => 0];
            $importer = new ProductSpreadsheetImport($transfer, staging: true);
            if (isset($state['parser'])) {
                $importer->restorePreparationState($state['parser']);
            }
            $finished = $transfer->format === 'csv'
                ? $this->csv($path, $importer, $state)
                : $this->xlsx($path, $importer, $state);
            $state['parser'] = $importer->preparationState();
            if ($finished) {
                if ($state['index'] <= $state['parser']['headerRow']) {
                    throw new DomainException('Dosyada en az bir ürün satırı olmalıdır.');
                }
                DB::table('product_transfer_rows')->where('transfer_id', $transfer->id)->where('row_number', 0)->delete();
                $transfer->update(['prepared_at' => now(), 'total_rows' => $state['index'] - $state['parser']['headerRow']]);
            } else {
                DB::table('product_transfer_rows')->updateOrInsert(['transfer_id' => $transfer->id, 'row_number' => 0], [
                    'payload' => json_encode($state, JSON_THROW_ON_ERROR), 'status' => 'preparing',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            return $finished;
        });
    }

    /** @param array<string, mixed> $state */
    private function csv(string $path, ProductSpreadsheetImport $importer, array &$state): bool
    {
        $stream = fopen($path, 'rb');
        if ($stream === false) {
            throw new DomainException('CSV dosyası okunamadı.');
        }
        try {
            if (! isset($state['delimiter'])) {
                $first = fgets($stream);
                if ($first === false) {
                    throw new DomainException('CSV dosyası boş.');
                }
                $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
                $state['delimiter'] = ',';
                $columns = 0;
                foreach ([',', ';', "\t", '|'] as $delimiter) {
                    $count = count(str_getcsv($first, $delimiter, '"', ''));
                    if ($count > $columns) {
                        $columns = $count;
                        $state['delimiter'] = $delimiter;
                    }
                }
            }
            if (fseek($stream, $state['offset']) !== 0) {
                throw new DomainException('CSV kontrol noktasına erişilemedi.');
            }
            for ($read = 0; $read < self::CHUNK_ROWS; $read++) {
                $values = fgetcsv($stream, 0, $state['delimiter'], '"', '');
                if ($values === false) {
                    if (! feof($stream)) {
                        throw new DomainException('CSV dosyası tamamıyla okunamadı.');
                    }

                    return true;
                }
                $state['index']++;
                if ($state['index'] === 1) {
                    $values[0] = preg_replace('/^\xEF\xBB\xBF/', '', $values[0] ?? '');
                }
                $importer->consumeRow($values, $state['index'], $state['with_product_media'] ?? true);
            }
            $state['offset'] = ftell($stream);

            return feof($stream);
        } finally {
            fclose($stream);
        }
    }

    /** @param array<string, mixed> $state */
    private function xlsx(string $path, ProductSpreadsheetImport $importer, array &$state): bool
    {
        $reader = IOFactory::createReader('Xlsx');
        $info = $reader->listWorksheetInfo($path);
        if (count($info) !== 1) {
            throw new DomainException('Ürün dosyasında tek çalışma sayfası olmalıdır.');
        }
        $total = $info[0]['totalRows'];
        if ($total > ProductTransfer::MAX_ROWS + 2) {
            throw new DomainException('Dosyada en fazla 50.000 ürün satırı olabilir.');
        }
        $start = $state['index'] + 1;
        $end = min($total, $start + self::CHUNK_ROWS - 1);
        $reader->setReadDataOnly(true);
        $reader->setReadFilter(new class($start, $end) implements IReadFilter
        {
            public function __construct(private int $start, private int $end) {}

            public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
            {
                return $row >= $this->start && $row <= $this->end;
            }
        });
        $book = $reader->load($path);
        try {
            $sheet = $book->getActiveSheet();
            for ($row = $start; $row <= $end; $row++) {
                $values = $sheet->rangeToArray('A'.$row.':'.$sheet->getHighestDataColumn().$row, null, false, false)[0];
                $importer->consumeRow($values, $row, $state['with_product_media'] ?? true);
                $state['index'] = $row;
            }
        } finally {
            $book->disconnectWorksheets();
        }

        return $end >= $total;
    }
}
