<?php

namespace App\Livewire;

use App\Models\Election;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use App\Models\Iactivity;
use Illuminate\Database\Eloquent\Model;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class ThreatsRisksList extends BaseWidget
{
    use InteractsWithPageFilters;

    protected int | string | array $columnSpan = 'full';

    // disable lazy loading since we will require user to select where to go first
    // fix employed to avoid Typed property Filament\Widgets\TableWidget::$table must not be accessed before initialization
    protected static bool $isLazy = false;

    protected static ?int $sort = 6;

    public function table(Table $table): Table
    {
        $election = $this->filters['election_id'] ?? 0;

        // get jurisdiction for scope for use in label and description
        if ('App\Models\State'==auth()->user()->userable_type) {
            $jurisdiction_name = 'State';
        } elseif ('App\Models\Lga'==auth()->user()->userable_type) {
            $jurisdiction_name = 'LGA';
        } elseif ('App\Models\Geozone'==auth()->user()->userable_type) {
            $jurisdiction_name = 'Natcom-Geozone';
        } else {
            $jurisdiction_name = 'National';
        }

        if (0==$election) {
            $tableStateHeading = 'Please select an election in the filter above to see report.';
            $tableDescription = null;   //"$zone Zone Activity Summary Report";
        } else {
            //get election name
            $election_name = Election::where('id',$election)->pluck('title')->first();
            $tableStateHeading = "No Activity Report Found For $election_name Threats & Risks In Your $jurisdiction_name.";
            $tableDescription = "$jurisdiction_name Threats & Risks Zone Activity Summary Report";
        }

        return $table
            ->emptyStateHeading($tableStateHeading)
            ->emptyStateIcon('heroicon-o-chart-bar')
//            ->emptyStateDescription($tableStateHeading)
//            ->emptyState(view('filament.widgets.custom-empty-table-widget'))
            ->description($tableDescription)
            ->query(
                Iactivity::getThreatsRisksQuary($election)
            )
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('election.title')
                    ->numeric()
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: false),
                Tables\Columns\TextColumn::make('zone.title')
                    ->badge()
                    ->sortable()
                    ->searchable()
                    ->colors([
                        'danger' => 'Red',
                        'warning' => 'Amber',
                        'success' => 'Green',
                        'info' => 'EOSC',
                        'danger' => 'Threats & Risks',
                    ])
                    ->toggleable(isToggledHiddenByDefault: false),
                Tables\Columns\TextColumn::make('activity.title')
                    ->numeric()
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('user.name')
                    ->numeric()
                    ->searchable()
                    ->label('Reporting Officer')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('iactivityable.state.name')
                    ->label('State')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('iactivityable.name')
                    ->formatStateUsing(function (string $state): string {return strtoupper($state);})
                    ->label('RA')
                    //->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('ikpis_count')
                    ->alignCenter()
                    ->label('# of KPIs')
                    ->counts('ikpis')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('num_incidents')
                    ->alignCenter()
                    ->label('# of Incidents')
                    ->state(function (Model $record): string {
                        return optional($record->ikpis->first())->score ?: 'N/A';
                    })
                    ->toggleable(isToggledHiddenByDefault: false),
                Tables\Columns\TextColumn::make('locations')
                    ->state(function (Model $record): string {
                        return trim(optional($record->ikpis->skip(1)->first())->score ?? '');
                    })
                    ->toggleable(isToggledHiddenByDefault: false),
                Tables\Columns\TextColumn::make('dates_and_times')
                    ->state(function (Model $record): string {
                        return trim(optional($record->ikpis->skip(2)->first())->score ?? '');
                    })
                    ->toggleable(isToggledHiddenByDefault: false),
                Tables\Columns\TextColumn::make('info_source')
                    ->state(function (Model $record): string {
                        return trim(optional($record->ikpis->skip(3)->first())->score ?? '');
                    })
                    ->toggleable(isToggledHiddenByDefault: false),
                Tables\Columns\TextColumn::make('details')
                    ->wrap(true)
                    ->state(function (Model $record): string {
                        return trim(optional($record->ikpis->skip(4)->first())->score ?? '');
                    })
                    ->toggleable(isToggledHiddenByDefault: false),
//                Tables\Columns\TextColumn::make('completion_rate')
//                    ->label('% Completed')
//                    ->badge()
//                    ->color(function (string $state): string {
//                        $floatval = floatval($state);
//                        if ($floatval < 40) { return 'gray';}
//                        elseif ($floatval >= 40 && $floatval < 60) { return 'danger';}
//                        elseif ($floatval >= 60 && $floatval < 80) { return 'warning';}
//                        elseif ($floatval >= 80 && $floatval < 99) { return 'info';}
//                        else { return 'success';}
//                    })
//                    ->state(function (Model $record): string {
//                        // we'll call scoreactivity()
//                        $ascore = Iactivity::scoreactivity($record->ikpis);
//                        return $ascore . '%';
//                    })
//                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextInputColumn::make('remarks')
                    ->disabled(function (): bool {
                        if (auth()->user()->hasPermissionTo('Update-Activity-Remarks')) {
                            return 0; //do not disable
                        } else {
                            return 1; //disable
                        }
                    })
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Date Created')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Date Updated')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->striped()
            ->headerActions(Iactivity::getWidgetHeaderAction('Threats_Risks', $election));
    }
}
