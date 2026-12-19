<?php

namespace App\Models;

use Database\Factories\CatalogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Catalog extends Model
{
    /** @use HasFactory<CatalogFactory> */
    use HasFactory;

    protected $fillable = ['name', 'description', 'is_active', 'sort_order', 'source', 'upload_path', 'folder_path', 'external_url', 'cover_path', 'meta_title', 'meta_description', 'og_image_alt', 'is_indexable'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer', 'is_indexable' => 'boolean'];
    }

    public function pdfFilename(): string
    {
        return (Str::slug($this->name) ?: 'katalog').'.pdf';
    }
}
