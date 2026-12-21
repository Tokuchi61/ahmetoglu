<?php

namespace App\Models;

use App\Services\ResponsiveImageService;
use Database\Factories\ReferenceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Reference extends Model
{
    /** @use HasFactory<ReferenceFactory> */
    use HasFactory;

    protected $fillable = ['name', 'description', 'is_active', 'sort_order', 'logo', 'website', 'show_on_home'];

    /** @return array{src: string, srcset: string, width: int, height: int}|null */
    public function logoSources(): ?array
    {
        if (! $this->logo) {
            return null;
        }
        $disk = Storage::disk('public');

        return app(ResponsiveImageService::class)->make($disk->path($this->logo), $disk->url($this->logo), [112, 360, 720], 'logo');
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'show_on_home' => 'boolean', 'sort_order' => 'integer'];
    }
}
