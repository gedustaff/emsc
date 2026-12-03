<?php

namespace App\Livewire;

use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use App\Models\Iactivity;
use Illuminate\Database\Eloquent\Model;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class NonSensitiveMaterialsReport extends BaseWidget
{
    use InteractsWithPageFilters;
    protected int | string | array $columnSpan = 'full';

    // disable lazy loading since we will require user to select where to go first
    // fix employed to avoid Typed property Filament\Widgets\TableWidget::$table must not be accessed before initialization
    protected static bool $isLazy = false;

    protected static ?int $sort = 4;

    public function table(Table $table): Table
    {
        $zone = 'Amber';
        $election = $this->filters['election_id'] ?? 0;

        return Iactivity::getNsmWidgetTable($table, $zone, $election);
//        return $table
//            ->query(
//                // ...
//            )
//            ->columns([
//                // ...
//            ]);
    }

    public function getTableRecordKey(Model $record): string
    {
        return uniqid();
    }
}
