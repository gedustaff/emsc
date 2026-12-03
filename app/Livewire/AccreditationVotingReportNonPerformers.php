<?php

namespace App\Livewire;

use App\Models\Iactivity;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget as BaseWidget;

class AccreditationVotingReportNonPerformers extends BaseWidget
{
    use InteractsWithPageFilters;
    protected static bool $isLazy = false;

    protected static ?string $heading = 'CAV Report Non-Performers';

    public function table(Table $table): Table
    {
        $activity_id = 35;
        $election = $this->filters['election_id'] ?? 0;

        return Iactivity::getRatechNonPerformers($table, $election, $activity_id);
    }
}
