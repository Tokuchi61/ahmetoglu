<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithVisitorAnalytics;
use App\Services\VisitorAnalytics;
use Filament\Widgets\ChartWidget;

class VisitTrendChart extends ChartWidget
{
    use InteractsWithVisitorAnalytics;

    protected ?string $heading = 'Ziyaret eğilimi';

    protected ?string $description = 'Günlük sayfa görüntülenmeleri ve tekil tarayıcı oturumları';

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '300px';

    protected ?string $pollingInterval = '60s';

    protected function getData(): array
    {
        $trend = app(VisitorAnalytics::class)->trend($this->analyticsDays());

        return [
            'labels' => $trend['labels'],
            'datasets' => [
                ['label' => 'Görüntülenme', 'data' => $trend['views'], 'borderColor' => '#3b82f6', 'backgroundColor' => '#3b82f6'],
                ['label' => 'Tekil oturum', 'data' => $trend['sessions'], 'borderColor' => '#10b981', 'backgroundColor' => '#10b981'],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
