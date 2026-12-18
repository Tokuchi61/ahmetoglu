<?php

namespace App\Services\Seo;

use App\Data\SeoData;
use Illuminate\Support\Str;

final class SeoAnalysisService
{
    /** @param array<string,mixed> $data
     * @return array{score:int,label:string,warnings:list<string>}
     */
    public function analyze(SeoData $seo, array $data): array
    {
        $title = mb_strlen($seo->title);
        $description = mb_strlen($seo->description);
        $body = SeoService::plain($data['content'] ?? $data['description'] ?? $data['meta_description'] ?? '');
        $slug = parse_url($seo->url, PHP_URL_PATH) ?: '/';
        $checks = [
            [$title > 0, 15, 'Başlık ekleyin.'],
            [$title >= 30 && $title <= 60, 10, 'Başlığı 30–60 karakter aralığında tutmayı deneyin.'],
            [$description > 0, 15, 'Açıklama ekleyin.'],
            [$description >= 100 && $description <= 160, 10, 'Açıklama için 100–160 karakter hedefleyin.'],
            [strlen($slug) <= 90 && ! str_ends_with($slug, '/taslak'), 10, 'Kısa ve açıklayıcı bir adres seçin.'],
            [$seo->imageSource !== 'Sistem görseli', 10, 'İçeriği temsil eden bir görsel seçin.'],
            [filled($data['og_image_alt'] ?? null), 5, 'Görseli tanımlayan alternatif metin yazın.'],
            [mb_strlen($body) >= 150, 10, 'İçeriği daha fazla bilgiyle zenginleştirin.'],
            [$seo->socialTitle !== '' && $seo->socialDescription !== '' && $seo->image !== '', 5, 'Paylaşım bilgilerini tamamlayın.'],
        ];
        $keyword = trim(is_string($data['focus_keyword'] ?? null) ? $data['focus_keyword'] : '');
        if ($keyword !== '') {
            $checks[] = [Str::contains(Str::ascii($seo->title.' '.$seo->description, 'tr'), Str::ascii($keyword, 'tr'), ignoreCase: true), 10, 'Odak kelimeyi başlık veya açıklamada kullanmayı deneyin.'];
        }
        $warnings = [];
        $points = 0;
        foreach ($checks as [$ok, $weight, $message]) {
            if ($ok) {
                $points += $weight;
            } else {
                $warnings[] = $message;
            }
        }
        if (str_contains($seo->robots, 'noindex')) {
            $warnings[] = 'Dizine ekleme kapalı.';
        }
        $score = (int) round(100 * $points / array_sum(array_column($checks, 1)));

        return ['score' => $score, 'label' => match (true) {
            $score >= 90 => 'Çok iyi',
            $score >= 75 => 'İyi',
            $score >= 50 => 'Geliştirilebilir',
            $score >= 25 => 'Zayıf',
            default => 'Eksik'
        }, 'warnings' => $warnings];
    }
}
