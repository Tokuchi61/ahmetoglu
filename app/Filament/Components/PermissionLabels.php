<?php

namespace App\Filament\Components;

final class PermissionLabels
{
    public const RESOURCES = [
        'users' => 'Kullanıcılar', 'roles' => 'Roller', 'permissions' => 'İzinler',
        'catalogs' => 'Kataloglar', 'references' => 'Referanslar', 'products' => 'Ürünler',
        'categories' => 'Kategoriler', 'pages' => 'Sayfalar', 'slides' => 'Ana sayfa slaytları',
        'settings' => 'Site ayarları', 'panel' => 'Yönetim paneli',
        'announcements' => 'Duyurular',
        'analytics' => 'Ziyaret istatistikleri',
    ];

    public const SETTINGS = [
        'general' => 'Genel Ayarlar', 'branding' => 'Kurumsal Kimlik', 'contact' => 'İletişim Ayarları',
        'social_media' => 'Sosyal Medya', 'product' => 'Ürün Ayarları', 'seo' => 'SEO Ayarları',
    ];

    public static function section(string $category): string
    {
        if (str_starts_with($category, 'settings_')) {
            return self::SETTINGS[substr($category, 9)] ?? 'Diğer izinler: '.$category;
        }

        return self::RESOURCES[$category] ?? 'Diğer izinler: '.$category;
    }
}
