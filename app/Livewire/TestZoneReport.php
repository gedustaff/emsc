<?php

namespace App\Livewire;

use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use App\Models\Iactivity;
//use App\Models\Activity;
use App\Models\Ikpi;
use Illuminate\Database\Eloquent\Model;
//use Filament\Tables\Columns\Summarizers\Summarizer;
//use Illuminate\Database\Query\Builder AS Qbuilder;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class TestZoneReport extends BaseWidget
{
    use InteractsWithPageFilters;
    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 4;

    public function table(Table $table): Table
    {
        $election = $this->filters['election_id'] ?? 0;

        if (auth()->user()->id==1) {
            return $table
                ->query(Iactivity::whereRelation('zone','title','Amber')->where('election_id',$election)->select('activity_id')->selectRaw('JSON_ARRAYAGG(id) as iactids')->groupBy('activity_id')->orderBy('activity_id'))
                ->columns([
                    Tables\Columns\TextColumn::make('activity.title')
                        ->sortable(),
                    Tables\Columns\TextColumn::make('completion_rate')
                        ->label('% Completion')
                        ->badge()
                        ->state(function (Model $record) {
                            $arr = [];
                            $iactids = json_decode($record->iactids);
                            foreach ($iactids as $value) {
                                $ikpis = Ikpi::where('iactivity_id','=',$value)->get();
                                $arr[] = Iactivity::scoreactivity($ikpis);
                            }
                            $average = number_format(array_sum($arr)/count($arr),2);
                            return $average . '%';
                        })
                        ->color(function (string $state): string {
                            $floatval = floatval($state);
                            if ($floatval < 60) { return 'danger';}
                            elseif ($floatval >= 60 && $floatval < 90) { return 'warning';}
                            else { return 'success';}
                        }),
                ])
                ->striped()
                ->emptyStateHeading('No Activity Report loaded for this zone yet')
                ->emptyStateDescription('Please check back later')
                ->description('Test Activity Summary Report')
                ->paginated(false);
        } else {
            return $table
                ->query(Iactivity::where('election_id',0))
                ->columns([
                    // ...
                ]);
        }

    }

    public function getTableRecordKey(Model $record): string
    {
        return uniqid();
    }
}
