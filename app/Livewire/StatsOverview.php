<?php

namespace App\Filament\Widgets;

use App\Models\PuStat;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Filament\Widgets\StatsOverviewWidget\Card;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = 0;

    protected function getStats(): array
    {
        return [
            Card::make('Polling Units', number_format(PuStat::sum('delimitation')))
                ->description('32k increase')
                ->descriptionIcon('heroicon-s-arrow-trending-up')
                ->chart([7, 2, 10, 3, 15, 4, 17])
                ->color('success'),
            Card::make('Threats & Risk Incidents', '34')
                ->description('1% increase')
                ->descriptionIcon('heroicon-s-arrow-trending-down')
                ->chart([5, 6, 11, 5, 10, 13, 22])
                ->color('danger'),
            Card::make('Registered Voters', number_format(PuStat::sum('voters')))
                ->description('7% increase')
                ->descriptionIcon('heroicon-s-arrow-trending-up')
                ->chart([15, 4, 10, 2, 12, 4, 12])
                ->color('success'),
        ];
    }
}
