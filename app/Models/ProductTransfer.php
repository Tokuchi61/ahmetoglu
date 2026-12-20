<?php

namespace App\Models;

use Database\Factories\ProductTransferFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ProductTransfer extends Model
{
    /** @use HasFactory<ProductTransferFactory> */
    use HasFactory;

    public const MAX_ROWS = 50000;

    public const EXPORT_PART_ROWS = 1000;

    public const MAX_FILE_KILOBYTES = 10240;

    protected $attributes = [
        'status' => 'pending',
        'row_limit' => self::MAX_ROWS,
        'after_product_id' => 0,
        'total_rows' => 0,
        'processed_rows' => 0,
    ];

    protected $fillable = [
        'user_id', 'direction', 'status', 'format', 'filename', 'path', 'row_limit',
        'after_product_id', 'last_product_id', 'total_rows', 'processed_rows', 'row_errors', 'failure_message',
        'prepared_at', 'media_total', 'media_processed', 'media_failed', 'media_errors',
    ];

    protected function casts(): array
    {
        return ['row_errors' => 'array', 'media_errors' => 'array', 'prepared_at' => 'datetime'];
    }

    public function isRunning(): bool
    {
        return in_array($this->status, ['pending', 'running'], true);
    }

    public function cancellationRequested(): bool
    {
        return Storage::disk('local')->exists('transfer-cancellations/'.$this->id.'.json');
    }

    public function progress(): int
    {
        if ($this->status === 'completed') {
            return 100;
        }

        if ($this->direction === 'import' && $this->media_total > 0 && $this->total_rows > 0) {
            return min(99, $this->processed_rows < $this->total_rows
                ? (int) floor(50 * $this->processed_rows / $this->total_rows)
                : 50 + (int) floor(50 * ($this->media_processed + $this->media_failed) / $this->media_total));
        }

        return $this->total_rows > 0
            ? min(99, (int) floor($this->processed_rows * 100 / $this->total_rows))
            : 0;
    }

    public function canResumeImport(): bool
    {
        return $this->direction === 'import'
            && ! in_array($this->status, ['cancelled', 'cancelling'], true)
            && ($this->status !== 'completed' || ($this->prepared_at !== null && ! empty($this->row_errors)));
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending' => 'Kuyrukta',
            'running' => 'İşleniyor',
            'cancelled' => 'İptal edildi',
            'cancelling' => 'İptal bekleniyor',
            'completed' => empty($this->row_errors) ? 'Tamamlandı' : 'Başarısız',
            default => 'Başarısız',
        };
    }
}
