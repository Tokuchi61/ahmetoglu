<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithVisitorAnalytics;
use App\Services\VisitorAnalytics;
use Filament\Widgets\ChartWidget;

class BrowserDistributionChart extends ChartWidget
{
    use InteractsWithVisitorAnalytics;

    protected ?string $heading = 'Ziyaretçilerin tarayıcıları';

    protected static ?int $sort = 4;

    protected ?string $maxHeight = '300px';

    protected ?string $pollingInterval = '60s';

    protected function getData(): array
    {
        $distribution = app(VisitorAnalytics::class)->distribution('browser', $this->analyticsDays());

        return ['labels' => $distribution['labels'], 'datasets' => [['label' => 'Görüntülenme', 'data' => $distribution['data']]]];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
