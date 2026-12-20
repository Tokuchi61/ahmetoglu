<?php

namespace App\Filament\Widgets\Concerns;

use App\Services\VisitorAnalytics;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Facades\Auth;

trait InteractsWithVisitorAnalytics
{
    use InteractsWithPageFilters;

    public static function canView(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->can('panel.access') && $user->can('analytics.view');
    }

    protected function analyticsDays(): int
    {
        return VisitorAnalytics::days($this->pageFilters['days'] ?? 30);
    }
}
