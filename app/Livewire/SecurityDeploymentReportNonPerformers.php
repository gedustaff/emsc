<?php

namespace App\Livewire;

use App\Models\Iactivity;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class SecurityDeploymentReportNonPerformers extends BaseWidget
{
    use InteractsWithPageFilters;

    protected static bool $isLazy = false;

    protected static ?string $heading = 'Security Deployment Non-Performers';

    public function table(Table $table): Table
    {
        $activity_id = 7;
        $election = $this->filters['election_id'] ?? 0;

        return Iactivity::getRatechNonPerformers($table, $election, $activity_id);
    }
}
