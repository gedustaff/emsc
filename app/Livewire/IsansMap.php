<?php

namespace App\Livewire;

use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use App\Models\Dummy;

class IsansMap extends BaseWidget
{
    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 2;

    public function table(Table $table): Table
    {
        return $table
            ->heading('INEC-SANS Interactive Map')
            ->query(
                Dummy::query()
            )
            ->columns([
                Tables\Columns\Layout\View::make('isans.embedded-isans-map')->collapsed(false),
            ])
            ->paginated(false);
    }
}
