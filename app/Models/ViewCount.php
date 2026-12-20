<?php

namespace App\Models;

use Database\Factories\ViewCountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Shetabit\Visitor\Models\Visit;

class ViewCount extends Visit
{
    /** @use HasFactory<ViewCountFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (ViewCount $view): void {
            $extra = $view->extra_attributes ?? [];
            $view->visitor_hash = $extra['visitor_hash'] ?? $view->visitor_hash;
            $view->device_type = $extra['device_type'] ?? $view->device_type ?? 'other';
            $view->response_ms = $extra['response_ms'] ?? $view->response_ms ?? 0;
            $view->url = parse_url((string) $view->url, PHP_URL_PATH) ?: '/';
            $view->referer = filled($view->referer) ? parse_url($view->referer, PHP_URL_HOST) : null;
            foreach (['request', 'headers', 'ip', 'useragent', 'languages', 'geo_raw', 'visitor_id', 'visitor_type', 'extra_attributes'] as $attribute) {
                $view->setAttribute($attribute, null);
            }
        });
    }

    protected function casts(): array
    {
        return [...parent::casts(), 'response_ms' => 'integer'];
    }
}
