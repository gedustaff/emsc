<?php

namespace App\Livewire;

use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use App\Models\Dummy;

class IsansAlerts extends BaseWidget
{
    protected static ?string $heading = 'INEC-SANS Alerts';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 1;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Dummy::query()
            )
            ->columns([
                Tables\Columns\Layout\View::make('isans.embedded-isans-alert')->collapsed(false),
            ])
            ->paginated(false);
    }
}
