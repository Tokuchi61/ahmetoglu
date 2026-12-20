<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithVisitorAnalytics;
use App\Services\VisitorAnalytics;
use Filament\Widgets\ChartWidget;

class DeviceDistributionChart extends ChartWidget
{
    use InteractsWithVisitorAnalytics;

    protected ?string $heading = 'Ziyaretçilerin cihazları';

    protected ?string $description = 'Sayfa görüntülenmelerinin cihaz türlerine dağılımı';

    protected static ?int $sort = 3;

    protected ?string $maxHeight = '300px';

    protected ?string $pollingInterval = '60s';

    protected function getData(): array
    {
        $distribution = app(VisitorAnalytics::class)->distribution('device_type', $this->analyticsDays());

        return ['labels' => $distribution['labels'], 'datasets' => [[
            'label' => 'Görüntülenme', 'data' => $distribution['data'],
            'backgroundColor' => ['#3b82f6', '#10b981', '#f59e0b', '#8b5cf6'],
        ]]];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
