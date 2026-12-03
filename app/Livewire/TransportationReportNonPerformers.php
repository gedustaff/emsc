<?php

namespace App\Livewire;

use App\Models\Iactivity;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class TransportationReportNonPerformers extends BaseWidget
{
    use InteractsWithPageFilters;

    protected static bool $isLazy = false;

    protected static ?string $heading = 'Transportation Report Non-Performers';

    public function table(Table $table): Table
    {
        $activity_id = 5;
        $election = $this->filters['election_id'] ?? 0;

        return Iactivity::getRatechNonPerformers($table, $election, $activity_id);
    }
}
