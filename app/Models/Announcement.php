<?php

namespace App\Models;

use Database\Factories\AnnouncementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    /** @use HasFactory<AnnouncementFactory> */
    use HasFactory;

    public const ICONS = [
        'heroicon-o-megaphone' => 'Duyuru',
        'heroicon-o-information-circle' => 'Bilgilendirme',
        'heroicon-o-clock' => 'Çalışma saatleri',
        'heroicon-o-bolt' => 'Elektrik',
        'heroicon-o-tag' => 'Kampanya',
        'heroicon-o-truck' => 'Teslimat',
    ];

    protected $fillable = ['title', 'description', 'icon', 'link_url', 'link_label', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function displayIcon(): string
    {
        return array_key_exists($this->icon, self::ICONS) ? $this->icon : 'heroicon-o-megaphone';
    }

    public function linkUrl(): ?string
    {
        if (! is_string($this->link_url) || ! filter_var($this->link_url, FILTER_VALIDATE_URL)
            || ! in_array(strtolower((string) parse_url($this->link_url, PHP_URL_SCHEME)), ['http', 'https'], true)) {
            return null;
        }

        return $this->link_url;
    }
}
