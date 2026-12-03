<?php

namespace App\Livewire;

use App\Models\CtDassIkpi;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget as BaseWidget;

class EoscCollationCenterNonPerformers extends BaseWidget
{
    use InteractsWithPageFilters;

    protected static bool $isLazy = false;

    protected static ?string $heading = 'CT-DASS CCA Non-Performers';

    public function table(Table $table): Table
    {
        $activity_id = 36;
        $election = $this->filters['election_id'] ?? 0;

        return CtDassIkpi::getRatechNonPerformers($table, $election, $activity_id);
    }
}
