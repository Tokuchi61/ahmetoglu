<?php

namespace App\Models;

use Database\Factories\AttributeTemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AttributeTemplate extends Model
{
    /** @use HasFactory<AttributeTemplateFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = ['name', 'description', 'specifications', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['specifications' => 'array', 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function (AttributeTemplate $template): void {
            $template->specifications = static::normalizeSpecifications($template->specifications ?? []);
        });
    }

    /** @param array<array{name: string, value?: ?string}> $rows @return array<array{name: string, value: string}> */
    public static function normalizeSpecifications(array $rows): array
    {
        $result = [];
        $seen = [];
        foreach ($rows as $row) {
            $name = is_string($row['name'] ?? null) ? trim($row['name']) : '';
            $value = is_string($row['value'] ?? null) ? trim($row['value']) : '';
            $key = Str::lower($name);
            if ($name === '' || mb_strlen($name) > 100 || mb_strlen($value) > 500 || isset($seen[$key])) {
                throw ValidationException::withMessages(['specifications' => 'Özellik adları benzersiz ve en fazla 100 karakter, değerler en fazla 500 karakter olmalıdır.']);
            }
            $seen[$key] = true;
            $result[] = ['name' => $name, 'value' => $value];
        }

        return $result;
    }
}
