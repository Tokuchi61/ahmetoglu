<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithVisitorAnalytics;
use App\Services\VisitorAnalytics;
use Filament\Widgets\ChartWidget;

class PopularContentChart extends ChartWidget
{
    use InteractsWithVisitorAnalytics;

    protected ?string $heading = 'En çok ziyaret edilenler';

    protected ?string $description = 'Seçilen dönemde en çok görüntülenen ilk 10 kayıt';

    protected static ?int $sort = 2;

    protected ?string $maxHeight = '350px';

    protected ?string $pollingInterval = '60s';

    public ?string $filter = 'products';

    protected function getFilters(): ?array
    {
        return ['products' => 'Ürünler', 'categories' => 'Kategoriler', 'pages' => 'Sayfalar'];
    }

    protected function getData(): array
    {
        $ranking = app(VisitorAnalytics::class)->popular($this->filter ?? 'products', $this->analyticsDays());

        return ['labels' => $ranking['labels'], 'datasets' => [['label' => 'Görüntülenme', 'data' => $ranking['data']]]];
    }

    protected function getOptions(): array
    {
        return ['indexAxis' => 'y', 'scales' => ['x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
