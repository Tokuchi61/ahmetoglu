<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\ViewCount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

final class VisitorAnalytics
{
    public const PERIODS = [7 => 'Son 7 gün', 30 => 'Son 30 gün', 90 => 'Son 90 gün'];

    public static function days(mixed $value): int
    {
        return is_scalar($value) && in_array((string) $value, ['7', '30', '90'], true) ? (int) $value : 30;
    }

    /** @return array{views:int,sessions:int,response_ms:float} */
    public function summary(int $days): array
    {
        $row = $this->query($days)->selectRaw('COUNT(*) as views, COUNT(DISTINCT visitor_hash) as sessions, AVG(response_ms) as response_ms')->first();

        return ['views' => (int) $row->views, 'sessions' => (int) $row->sessions, 'response_ms' => round((float) $row->response_ms, 1)];
    }

    /** @return array{labels:list<string>,views:list<int>,sessions:list<int>,response_ms:list<float>} */
    public function trend(int $days): array
    {
        $days = self::days($days);
        $rows = $this->query($days)->selectRaw('DATE(created_at) as day, COUNT(*) as views, COUNT(DISTINCT visitor_hash) as sessions, AVG(response_ms) as response_ms')
            ->groupByRaw('DATE(created_at)')->get()->keyBy('day');
        $result = ['labels' => [], 'views' => [], 'sessions' => [], 'response_ms' => []];
        $start = now()->startOfDay()->subDays($days - 1);
        for ($index = 0; $index < $days; $index++) {
            $date = $start->copy()->addDays($index);
            $row = $rows->get($date->toDateString());
            $result['labels'][] = $date->format('d.m');
            $result['views'][] = (int) ($row?->views ?? 0);
            $result['sessions'][] = (int) ($row?->sessions ?? 0);
            $result['response_ms'][] = round((float) ($row?->response_ms ?? 0), 1);
        }

        return $result;
    }

    /** @return array{labels:list<string>,data:list<int>} */
    public function popular(string $type, int $days): array
    {
        $model = match ($type) {
            'categories' => Category::class,
            'pages' => Page::class,
            default => Product::class,
        };
        $instance = new $model;
        $rows = $this->query($days)->where('visitable_type', $instance->getMorphClass())->whereNotNull('visitable_id')
            ->selectRaw('visitable_id, COUNT(*) as views')->groupBy('visitable_id')
            ->orderByDesc('views')->orderBy('visitable_id')->limit(10)->get();
        $title = $type === 'pages' ? 'title' : 'name';
        $names = $model::withTrashed()->whereKey($rows->pluck('visitable_id'))->pluck($title, 'id');

        return [
            'labels' => $rows->map(fn (ViewCount $row): string => Str::limit($names->get($row->visitable_id, 'Silinen kayıt #'.$row->visitable_id), 55))->all(),
            'data' => $rows->map(fn (ViewCount $row): int => (int) $row->views)->all(),
        ];
    }

    /** @return array{labels:list<string>,data:list<int>} */
    public function distribution(string $dimension, int $days): array
    {
        $dimension = in_array($dimension, ['device_type', 'browser'], true) ? $dimension : 'device_type';
        $rows = $this->query($days)->select($dimension)->selectRaw('COUNT(*) as views')
            ->groupBy($dimension)->orderByDesc('views')->limit(10)->get();
        $labels = match ($dimension) {
            'device_type' => ['desktop' => 'Masaüstü', 'phone' => 'Telefon', 'tablet' => 'Tablet', 'other' => 'Diğer'],
            default => [],
        };

        return [
            'labels' => $rows->map(fn (ViewCount $row): string => $labels[$row->{$dimension}] ?? ($row->{$dimension} ?: 'Bilinmiyor'))->all(),
            'data' => $rows->map(fn (ViewCount $row): int => (int) $row->views)->all(),
        ];
    }

    /** @return Builder<ViewCount> */
    private function query(int $days): Builder
    {
        return ViewCount::query()->where('created_at', '>=', now()->startOfDay()->subDays(self::days($days) - 1))
            ->where('created_at', '<=', now());
    }
}
