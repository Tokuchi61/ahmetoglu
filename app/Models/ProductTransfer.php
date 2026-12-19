<?php

namespace App\Models;

use Database\Factories\ProductTransferFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductTransfer extends Model
{
    /** @use HasFactory<ProductTransferFactory> */
    use HasFactory;

    public const MAX_ROWS = 5000;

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
    ];

    protected function casts(): array
    {
        return ['row_errors' => 'array'];
    }

    public function isRunning(): bool
    {
        return in_array($this->status, ['pending', 'running'], true);
    }

    public function progress(): int
    {
        if ($this->status === 'completed') {
            return 100;
        }

        return $this->total_rows > 0
            ? min(99, (int) floor($this->processed_rows * 100 / $this->total_rows))
            : 0;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending' => 'Kuyrukta',
            'running' => 'İşleniyor',
            'completed' => empty($this->row_errors) ? 'Tamamlandı' : 'Hatalı satırlarla tamamlandı',
            default => 'Başarısız',
        };
    }
}
