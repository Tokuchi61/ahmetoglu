<?php

namespace App\Filament\Pages;

use App\Services\VisitorAnalytics;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('days')->label('İstatistik dönemi')->options(VisitorAnalytics::PERIODS)->default(30)->selectablePlaceholder(false)
                ->visible(fn (): bool => Auth::user()?->can('analytics.view') ?? false),
        ]);
    }
}
