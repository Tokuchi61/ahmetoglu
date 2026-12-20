<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithVisitorAnalytics;
use App\Services\VisitorAnalytics;
use Filament\Widgets\ChartWidget;

class ResponseTimeChart extends ChartWidget
{
    use InteractsWithVisitorAnalytics;

    protected ?string $heading = 'Sunucu yanıt süresi';

    protected ?string $description = 'Günlük ortalama hazırlama süresi; ağ ve tarayıcı yükleme süresi hariç';

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '250px';

    protected ?string $pollingInterval = '60s';

    protected function getData(): array
    {
        $trend = app(VisitorAnalytics::class)->trend($this->analyticsDays());

        return ['labels' => $trend['labels'], 'datasets' => [['label' => 'Milisaniye', 'data' => $trend['response_ms']]]];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
