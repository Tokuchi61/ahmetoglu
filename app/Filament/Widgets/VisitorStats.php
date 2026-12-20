<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithVisitorAnalytics;
use App\Services\VisitorAnalytics;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class VisitorStats extends StatsOverviewWidget
{
    use InteractsWithVisitorAnalytics;

    protected static ?int $sort = 0;

    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $summary = app(VisitorAnalytics::class)->summary($this->analyticsDays());

        return [
            Stat::make('Görüntülenme', number_format($summary['views'], 0, ',', '.'))->description('Seçilen dönemdeki başarılı sayfa açılışları'),
            Stat::make('Tekil oturum', number_format($summary['sessions'], 0, ',', '.'))->description('Tarayıcı oturumlarına göre hesaplanır'),
            Stat::make('Ortalama sunucu yanıtı', number_format($summary['response_ms'], 1, ',', '.').' ms')->description('Sayfanın sunucuda hazırlanma süresi'),
        ];
    }
}
