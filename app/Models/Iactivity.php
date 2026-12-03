<?php

namespace App\Models;

use App\Filament\Resources\IactivityResource;
use App\Forms\Components\InecScore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Forms;
use Illuminate\Support\Facades\DB;
use pxlrbt\FilamentExcel\Columns\Column;
use pxlrbt\FilamentExcel\Exports\ExcelExport;
use pxlrbt\FilamentExcel\Actions\Tables\ExportAction;

class Iactivity extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'election_id',
        'zone_id',
        'activity_id',
        'user_id',
        'remarks',
        'iactivityable_type',
        'iactivityable_id',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'id' => 'integer',
        'election_id' => 'integer',
        'zone_id' => 'integer',
        'activity_id' => 'integer',
        'user_id' => 'integer',
    ];

    public function ikpis(): HasMany
    {
        return $this->hasMany(Ikpi::class);
    }

    public function iactivityable(): MorphTo
    {
        return $this->morphTo();
    }

    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    //function to score general response OK activity
    public static function scoreactivity($ikpis): float
    {
        $paramvalues = array();
        foreach ($ikpis as $value) {
            //dd($value['score']);
            if (empty($value['score'])) {
                $paramvalues[]=0;
            } elseif (is_numeric($value['score'])) {
                if ($value['score']>0) {
                    $paramvalues[]=1;
                } else {
                    $paramvalues[]=0;
                }
            } else {
                if (preg_match("/Yes$/i", trim($value['score']))) {
                    $paramvalues[]=1;
                } elseif(preg_match("/No$/i", trim($value['score']))) {
                    $paramvalues[]=0;
                } else {
                    $paramvalues[]=1;
                }
            }
        }

        if (0==count($paramvalues)) {
            return 0; //'0%';
        } else {
            return number_format((array_sum($paramvalues))/(count($paramvalues))*100,2); // .'%';
        }
    }

    // function to score collection of PVC activity
    public static function score_pvc_activity($ikpis): float
    {
        // we need only indicators 701 (Opening Balance) and 702 (Collected)
        $tmp = $ikpis->where('indicator_id', 701)->pluck('score')->first();
        if (!empty($tmp)) {
            $opening_balance = intval($ikpis->where('indicator_id', 701)->pluck('score')[0]);
        } else {
            $opening_balance = 0;
        }
        $tmp = $ikpis->where('indicator_id', 702)->pluck('score')->first();
        if (!empty($tmp)) {
            $collected = intval($ikpis->where('indicator_id', 702)->pluck('score')[0]);
        } else {
            $collected = 0;
        }

        if(!$opening_balance) {
            return floatval(number_format(0,2));
        } else {
            return floatval(number_format(($collected/$opening_balance)*100,2));
        }
    }


    //function to score RAC activity
    public static function score_rac_activity($ikpis): float
    {
//        dd($ikpis, $ikpis->where('indicator_id', 668), $ikpis->where('indicator_id', 668)->pluck('score'), $ikpis->where('indicator_id', 668)->pluck('score')[0]);
        $expected_personnel = intval($ikpis->where('indicator_id', 668)->pluck('score')[0]);
        $available_personnel = intval($ikpis->whereIn('indicator_id', [669, 670, 671, 672, 673])->pluck('score')->max());
        if ($expected_personnel) { // avoid zero division
            $personnel_score = $available_personnel/$expected_personnel;
            $personnel_score = $personnel_score*100;
        } else {
            $personnel_score = 0;
        }

        $rac_actions_score = self::scoreactivity($ikpis->where('indicator_id', '>=', 674));

        return floatval(number_format(($personnel_score + $rac_actions_score)/2,2)) ;
    }

    public static function score_sec_activity($ikpis): float
    {
        // we need to sum indicators scores of personnels available for various security roles and
        // divide by sum of indicators scores of personnels required for those roles
        // i.e. sum_scores_indicators(70, 72, 74, 76, 78)/sum_indicators(69, 71, 73, 75, 77)

            // TODO: need to check if this direct query can give us the sum where any of the scores is not numeric
                //$required_personnel = intval($ikpis->whereIn('indicator_id', [69, 71, 73, 75, 77])->pluck('score')->sum());
        $available_indicators = [70, 72, 74, 76, 78];
        $required_indicators = [69, 71, 73, 75, 77];

        $available_personnel = array_reduce($available_indicators, function ($carry, $indicator) use ($ikpis) {
            return $carry + self::get_indicator_score($ikpis, $indicator);
        }, 0);

        $required_personnel = array_reduce($required_indicators, function ($carry, $indicator) use ($ikpis) {
            return $carry + self::get_indicator_score($ikpis, $indicator);
        }, 0);

        if(!$required_personnel) {
            return 0;
        } else {
            return floatval(number_format(($available_personnel / $required_personnel)*100,2)) ;
        }
    }

    // fetches the score of a specific indicator from a given ikpi resultset
    public static function get_indicator_score($ikpis, $indicator_id): int
    {
        $tmp = $ikpis->where('indicator_id', $indicator_id)->pluck('score')->first();
        if (!empty($tmp)) {
            return intval($tmp);
        } else {
            return 0;
        }
    }

    //function to score RAC activity
    public static function score_cav_activity($ikpis, $ra_code): float
    {
//        dd($ikpis);
        // get the no of polling units in this RA
        $pus = Delimitation::where(\DB::raw('substr(delimitation_code,1,8)'),$ra_code)->where('voters', '>', 0)->count();
        $tmp = $ikpis->where('indicator_id', 681)->pluck('score')->first();
        if (!empty($tmp)) {
            $eight_am = intval($ikpis->where('indicator_id', 681)->pluck('score')[0]);
        } else {
            $eight_am = 0;
        }
        $tmp = $ikpis->where('indicator_id', 682)->pluck('score')->first();
        if (!empty($tmp)) {
//            dd($tmp);
            $eight_to_ten = intval($ikpis->where('indicator_id', 682)->pluck('score')[0]);
        } else {
            $eight_to_ten = 0;
        }
        $tmp = $ikpis->where('indicator_id', 683)->pluck('score')->first();
        if (!empty($tmp)) {
            $after_ten = intval($ikpis->where('indicator_id', 683)->pluck('score')[0]);
        } else {
            $after_ten = 0;
        }
        $tmp = $ikpis->where('indicator_id', 686)->pluck('score')->first();
        if (!empty($tmp)) {
            $actions = $ikpis->where('indicator_id', 686)->pluck('score')[0];
        } else {
            $actions = 0;
        }

        if (!$pus) { // avoid 0 division
            $ascore = 0; $bscore = 0; $cscore = 0;
        } else {
            $ascore = $eight_am/$pus;
            $bscore = $eight_to_ten/$pus;
            $cscore = $after_ten/$pus;
        }

        if (preg_match("/Yes$/i", trim($actions))) {
            $dscore=1;
        } elseif(preg_match("/No$/i", trim($actions))) {
            $dscore=0;
        } else {
            $dscore=0;
        }

        return floatval(number_format(100*(($ascore + $bscore + $cscore +$dscore)/4),2)) ;
    }

    public static function getIactivityWidgetsQueryCount(string $zone, int $election)
    {
        if ('App\Models\State'==auth()->user()->userable_type) {
            return Iactivity::whereRelation('zone','title',$zone)
                ->whereRelation('activity', 'title', '!=', 'Non-Sensitive Materials')
                ->where('election_id',$election)
                ->whereHasMorph('iactivityable',[Lga::class],function (Builder $query){
                    $query->whereRelation('state','id','=',auth()->user()->userable_id);
                })
                ->count();
        } elseif ('App\Models\Lga'==auth()->user()->userable_type) {
            return Iactivity::whereRelation('zone','title',$zone)
                ->whereRelation('activity', 'title', '!=', 'Non-Sensitive Materials')
                ->where('election_id',$election)
                ->whereHasMorph('iactivityable',[Lga::class],function (Builder $query){
                    $query->where('id','=',auth()->user()->userable_id);
                })
                ->count();
        } elseif ('App\Models\Geozone'==auth()->user()->userable_type) {
            return Iactivity::whereRelation('zone','title',$zone)
                ->whereRelation('activity', 'title', '!=', 'Non-Sensitive Materials')
                ->where('election_id',$election)
                ->whereHasMorph('iactivityable',[Lga::class],function (Builder $query){
                    $query->whereRelation('state.geozone','id','=',auth()->user()->userable_id);
                })
                ->count();
        } else {
            return Iactivity::whereRelation('zone','title',$zone)
                ->whereRelation('activity', 'title', '!=', 'Non-Sensitive Materials')
                ->where('election_id',$election)
                ->count();
        }
    }
    // function to fetch location aware queries for widgets
    // exclude Non-Sensitive materials activities in this models
    public static function getIactivityWidgetsQuery(string $zone, int $election)
    {
        if ('App\Models\State'==auth()->user()->userable_type) {
            return Iactivity::whereRelation('zone','title',$zone)
//                ->whereRelation('activity', 'title', '!=', 'Non-Sensitive Materials')
                ->where('election_id',$election)
                ->whereHasMorph('iactivityable',[Lga::class, Ra::class],function (Builder $query){
                    $query->whereRelation('state','id','=',auth()->user()->userable_id);
                })
                ->select('activity_id')
                ->with('activity:id,title')
                ->selectRaw('JSON_ARRAYAGG(id) as iactids')
                ->groupBy('activity_id')
                ->orderBy(Activity::select('title')->whereColumn('activities.id','iactivities.activity_id'));
        } elseif ('App\Models\Lga'==auth()->user()->userable_type) {
            return Iactivity::whereRelation('zone','title',$zone)
//                ->whereRelation('activity', 'title', '!=', 'Non-Sensitive Materials')
                ->where('election_id',$election)
                ->whereHasMorph('iactivityable',[Lga::class],function (Builder $query){
                    $query->where('id','=',auth()->user()->userable_id);
                })->orwhereRelation('zone','title',$zone)
//                ->whereRelation('activity', 'title', '!=', 'Non-Sensitive Materials')
                ->where('election_id',$election)
                ->whereHasMorph('iactivityable',[Ra::class],function (Builder $query){
                    $query->whereRelation('lga','id','=',auth()->user()->userable_id);
                })
                ->select('activity_id')
                ->with('activity:id,title')
                ->selectRaw('JSON_ARRAYAGG(id) as iactids')
                ->groupBy('activity_id')
                ->orderBy(Activity::select('title')->whereColumn('activities.id','iactivities.activity_id'));
        } elseif ('App\Models\Geozone'==auth()->user()->userable_type) {
            return Iactivity::whereRelation('zone','title',$zone)
//                ->whereRelation('activity', 'title', '!=', 'Non-Sensitive Materials')
                ->where('election_id',$election)
                ->whereHasMorph('iactivityable',[Lga::class, Ra::class],function (Builder $query){
                    $query->whereRelation('state.geozone','id','=',auth()->user()->userable_id);
                })
                ->select('activity_id')
                ->with('activity:id,title')
                ->selectRaw('JSON_ARRAYAGG(id) as iactids')
                ->groupBy('activity_id')
                ->orderBy(Activity::select('title')->whereColumn('activities.id','iactivities.activity_id'));
        } else {
            return Iactivity::whereRelation('zone','title',$zone)
//                ->whereRelation('activity', 'title', '!=', 'Non-Sensitive Materials')
                ->where('election_id',$election)
                ->select('activity_id')
                ->with('activity:id,title')
                ->selectRaw('JSON_ARRAYAGG(id) as iactids')
                ->groupBy('activity_id')
                ->orderBy(Activity::select('title')->whereColumn('activities.id','iactivities.activity_id'));
        }
    }

    public static function getIactivityWidgetsTable(Table $table, string $zone, int $election): Table
    {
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
            $tableStateHeading = "No Activity Report Found For $election_name $zone Zone In Your $jurisdiction_name.";
            $tableDescription = "$jurisdiction_name $zone Zone Activity Summary Report";
        }

        return $table
            ->query(Iactivity::getIactivityWidgetsQuery($zone, $election))
            ->columns([
                Tables\Columns\TextColumn::make('activity.title')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('completion_rate')
                    ->label('% Completion')
                    ->badge()
                    ->state(function (Model $record) {
                        // iactivity_ids array result is a string of the array.
                        // we need to convert it to array
                        $iactids = json_decode($record->iactids);

                        if ('Non-Sensitive Materials' == $record->activity->title || 'Sensitive Materials' == $record->activity->title) {
                            // lets get the election and zone details to compute NSM value
                            // we have to reverse detect election/zone, has we have no way to get it from details passed to table
                            $election_zone = self::where('id',$iactids[0])->select('election_id', 'zone_id')->first();
                            $zone = Zone::where('id', $election_zone->zone_id)->pluck('title')->first();
                            $arr = self::getNsmPerformanceAggregate($zone, $election_zone->election_id);
                        } else {
                            $arr = [];
                            if('Collection of PVCs' == $record->activity->title) {
                                // compute scores for each activity
                                foreach ($iactids as $value) {
                                    $ikpis = Ikpi::where('iactivity_id','=',$value)->get();
                                    $arr[] = Iactivity::score_pvc_activity($ikpis);
                                }
                            } else {
                                // compute scores for each activity
                                foreach ($iactids as $value) {
                                    $ikpis = Ikpi::where('iactivity_id','=',$value)->get();
                                    $arr[] = Iactivity::scoreactivity($ikpis);
                                }
                            }
                        }
                        // compute average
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
            ->recordUrl(
                function (Model $record) {
                    // we don't provide drill down link to the Non-Sensitive Materials, it has its full table
                    if ('Non-Sensitive Materials' == $record->activity->title || 'Sensitive Materials' == $record->activity->title) {
                        return null;
                    }

                    // Provide details drill for others in activities table
                    $url = '/iactivities?'; //tableGrouping=activity.title&tableGroupingDirection=asc&';
                    $iactids = json_decode($record->iactids);
                    foreach ($iactids as $key => $value) {
                        $url .= 'tableFilters[id][values][' .$key .']='.$value .'&';
                    }
                    return $url;
                    //dd($record->iactids, $record->activity_id, $url);
                }, true
            )
            ->emptyStateHeading($tableStateHeading)
//            ->emptyStateDescription($tableStateHeading)
//            ->emptyState(view('filament.widgets.custom-empty-table-widget'))
            ->description($tableDescription)
            ->paginated([7, 25, 50])
            ->defaultPaginationPageOption(7)
            ->extremePaginationLinks()
            ->headerActions(self::getWidgetHeaderAction($zone, $election));
    }

    // need this to control showing header action only when Zones tables not empty
    public static function getWidgetHeaderAction(string $zone, int $election): array
    {
        $valid_zones = ['Green', 'Amber', 'Red', 'Eosc'];
        if (self::getIactivityWidgetsQueryCount($zone, $election)||!in_array($zone,  $valid_zones)) {
            return [
                ExportAction::make()
                    ->exports([
                        ExcelExport::make()
                            ->fromTable()
                            ->withFilename(fn () => 'EMSC-'.$zone .'-Zone-Summary-Report_' . date('Y-m-d_H-i-s'))
                            ->withWriterType(\Maatwebsite\Excel\Excel::XLSX)
                    ])
                    ->icon('heroicon-o-arrow-down-on-square')
                    ->color('success')
                    ->label('Download Report')
            ];
        } else {
            return [];
        }
    }
    public static function getIactivityChartWidgetData(string $zone, int $election): array
    {
        $query = Iactivity::getIactivityWidgetsQuery($zone, $election);
        $iactivities = $query->get();
        $labels = [];
        $data = [];
        $bgcolors = [];
        $bdcolors = [];
        foreach ($iactivities as $iactivity) {
            $labels[] = $iactivity->activity->title;

            if ('Non-Sensitive Materials' == $iactivity->activity->title || 'Sensitive Materials' == $iactivity->activity->title) {
                $arr = self::getNsmPerformanceAggregate($zone, $election);
            } else {
                $arr = [];
                $iactids = json_decode($iactivity->iactids);

                if('Collection of PVCs' == $iactivity->activity->title) {
                    // compute scores for each activity
                    foreach ($iactids as $value) {
                        $ikpis = Ikpi::where('iactivity_id','=',$value)->get();
                        $arr[] = Iactivity::score_pvc_activity($ikpis);
                    }
                } else {
                    // compute scores for each activity
                    foreach ($iactids as $value) {
                        $ikpis = Ikpi::where('iactivity_id','=',$value)->get();
                        $arr[] = Iactivity::scoreactivity($ikpis);
                    }
                }
            }

            // compute average
//            $average = number_format((array_sum($arr)/count($arr))/100,2);
            $average = floatval(number_format(array_sum($arr)/count($arr),2) .'%');
            $data[] = $average;

            // set background colors
            if ($average < floatval('40%')) {
                $bgcolors[] = 'rgba(204, 50, 50, 0.8)';
                $bdcolors[] = 'rgb(204, 50, 50)';
            } elseif ($average >= floatval('40%') && $average < floatval('60%')) {
                $bgcolors[] = 'rgba(219, 123, 43, 0.8)';
                $bdcolors[] = 'rgb(219, 123, 43)';
            } elseif ($average >= floatval('60%') && $average < floatval('80%')) {
                $bgcolors[] = 'rgba(231, 180, 22, 0.8)';
                $bdcolors[] = 'rgb(231, 180, 22)';
            } elseif ($average >= floatval('80%') && $average < floatval('99%')) {
                $bgcolors[] = 'rgba(153, 193, 64, 0.8)';
                $bdcolors[] = 'rgb(153, 193, 64)';
            } else {
                $bgcolors[] =  'rgba(45, 201, 55, 0.8)';
                $bdcolors[] =  'rgb(45, 201, 55)';
            }
        }

        return [
            'datasets' => [
                [
                    'label' => $zone .'Zone Performance',
                    'data' => $data,
                    'backgroundColor' => $bgcolors,
                    'borderColor' => $bdcolors,
                ],
            ],
            'labels' => $labels,
        ];
    }

    public static function getNsmIactIds(string $zone, int $election)
    {
        // v1.3.0
        // we adapted this to also fetch for Sensitive Materials that have same algorithm
        // based on the different that NSM is in Amber Zone and SM in Red zone
        if ('Amber' == $zone) {
            $nsm = 'Non-Sensitive Materials';
        } elseif ('Red' == $zone) {
            $nsm = 'Sensitive Materials';
        } else {
            $nsm = '';
        }

        if ('App\Models\State'==auth()->user()->userable_type) {
            return Iactivity::whereRelation('zone','title',$zone)
                ->whereRelation('activity', 'title', '=', $nsm)
                ->where('election_id',$election)
                ->whereHasMorph('iactivityable',[Lga::class],function (Builder $query){
                    $query->whereRelation('state','id','=',auth()->user()->userable_id);
                })
                ->pluck('id');
        } elseif ('App\Models\Lga'==auth()->user()->userable_type) {
            return Iactivity::whereRelation('zone','title',$zone)
                ->whereRelation('activity', 'title', '=', $nsm)
                ->where('election_id',$election)
                ->whereHasMorph('iactivityable',[Lga::class],function (Builder $query){
                    $query->where('id','=',auth()->user()->userable_id);
                })
                ->pluck('id');
        } elseif ('App\Models\Geozone'==auth()->user()->userable_type) {
            return Iactivity::whereRelation('zone','title',$zone)
                ->whereRelation('activity', 'title', '=', $nsm)
                ->where('election_id',$election)
                ->whereHasMorph('iactivityable',[Lga::class],function (Builder $query){
                    $query->whereRelation('state.geozone','id','=',auth()->user()->userable_id);
                })
                ->pluck('id');
        } else {
            return Iactivity::whereRelation('zone','title',$zone)
                ->whereRelation('activity', 'title', '=', $nsm)
                ->where('election_id',$election)
                ->pluck('id');
        }
    }

    public static function getNsmQtyRequiredQuery($iaids) :Builder
    {
        return Ikpi::select('indicator_id')
            ->with('indicator:id,title')
            ->whereIn('iactivity_id',$iaids)
            ->whereRelation('indicator','title','like','%QTY REQUIRED%')
            ->selectRaw('JSON_ARRAYAGG(iactivity_id) as iactids')
            ->selectRaw('JSON_ARRAYAGG(score) as scores')
            ->groupBy('indicator_id')
            ->orderBy(Indicator::select('title')->whereColumn('indicators.id','ikpis.indicator_id'));
    }

    public static function getNsmAvailableScore(Model $record): array
    {
        // get indicator name
        $indicator_avail_title = preg_replace('/(.*)(QTY REQUIRED)/', '$1QTY AVAILABLE', $record->indicator->title);
        // get indicator id
        $indicator_id = Indicator::where('title',$indicator_avail_title)->pluck('id')->first();
        return Ikpi::where(['indicator_id' => $indicator_id])
            ->whereIn('iactivity_id', json_decode($record->iactids))
            ->pluck('score')->toArray();
    }

    public static function getThreatsRisksQuary($election)
    {
        if ('App\Models\State'==auth()->user()->userable_type) {
            return Iactivity::whereRelation('zone','title','Threats & Risks')
                ->where('election_id',$election)
                ->whereHasMorph('iactivityable',[Ra::class],function (Builder $query){
                    $query->whereRelation('state','id','=',auth()->user()->userable_id);
                });
//                ->pluck('id');
        } elseif ('App\Models\Lga'==auth()->user()->userable_type) {
            return Iactivity::whereRelation('zone','title','Threats & Risks')
                ->where('election_id',$election)
                ->whereHasMorph('iactivityable',[Ra::class],function (Builder $query){
                    $query->whereRelation('lga','id','=',auth()->user()->userable_id);
                });
//                ->pluck('id');
        } elseif ('App\Models\Geozone'==auth()->user()->userable_type) {
            return Iactivity::whereRelation('zone','title','Threats & Risks')
                ->where('election_id',$election)
                ->whereHasMorph('iactivityable',[Ra::class],function (Builder $query){
                    $query->whereRelation('state.geozone','id','=',auth()->user()->userable_id);
                });
//                ->pluck('id');
        } else {
            return Iactivity::whereRelation('zone','title','Threats & Risks')
                ->where('election_id',$election);
//                ->pluck('id');
        }
    }

//    public static function getThreatsRisksTable(Table $table, string $zone, int $election): Table
//    {
//        // get jurisdiction for scope for use in label and description
//        if ('App\Models\State'==auth()->user()->userable_type) {
//            $jurisdiction_name = 'State';
//        } elseif ('App\Models\Lga'==auth()->user()->userable_type) {
//            $jurisdiction_name = 'LGA';
//        } elseif ('App\Models\Geozone'==auth()->user()->userable_type) {
//            $jurisdiction_name = 'Natcom-Geozone';
//        } else {
//            $jurisdiction_name = 'National';
//        }
//
//        if (0==$election) {
//            $tableStateHeading = 'Please select an election in the filter above to see report.';
//            $tableDescription = null;   //"Non-Sensitive Materials Summary Report";
//        } else {
//            //get election name
//            $election_name = Election::where('id',$election)->pluck('title')->first();
//            $tableStateHeading = "No Threats & Risks Report Found For $election_name $zone Zone In Your $jurisdiction_name.";
//            $tableDescription = "$jurisdiction_name Threats & Risks Report";
//        }
//
//        // get the relevant Threats & Risks iactivities IDs
//        $iaids = self::getTrIactids($zone, $election);
//
//        if (!empty($iaids->toArray())) {
//            $headerAction = [
//                ExportAction::make()
//                    ->exports([
//                        ExcelExport::make()
//                            ->fromTable()
//                            ->withFilename(fn () => "EMSC-Threats-Risks-" .$jurisdiction_name .'Summary_' . date('Y-m-d_H-i-s'))
//                            ->withWriterType(\Maatwebsite\Excel\Excel::XLSX)
//                    ])
//                    ->icon('heroicon-o-arrow-down-on-square')
//                    ->color('success')
//                    ->label('Download Report')
//            ];
//        } else {
//            $headerAction = [];
//        }
//    }

    public static function getNsmWidgetTable(Table $table, string $zone, int $election): Table
    {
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

        if ('Amber' == $zone) {
            $material = 'Non-Sensitive';
        } elseif ('Red' == $zone) {
            $material = 'Sensitive';
        } else {
            $material = '';
        }

        if (0==$election) {
            $tableStateHeading = 'Please select an election in the filter above to see report.';
            $tableDescription = null;   //"Non-Sensitive Materials Summary Report";
        } else {
            //get election name
            $election_name = Election::where('id',$election)->pluck('title')->first();
            $tableStateHeading = "No $material Materials Report Found For $election_name $zone Zone In Your $jurisdiction_name.";
            $tableDescription = "$jurisdiction_name $material Materials Summary Report";
        }

        // get NSM relevant iactivities IDs
        $iaids = self::getNsmIactIds($zone, $election);
//        ray($iaids->toArray());
        if (!empty($iaids->toArray())) {
            $headerAction = [
                ExportAction::make()
                    ->exports([
                        ExcelExport::make()
                            ->fromTable()
                            ->withFilename(fn () => "EMSC-$material-Materials-" .$jurisdiction_name .'Summary_' . date('Y-m-d_H-i-s'))
                            ->withWriterType(\Maatwebsite\Excel\Excel::XLSX)
                    ])
                    ->icon('heroicon-o-arrow-down-on-square')
                    ->color('success')
                    ->label('Download Report')
            ];
        } else {
            $headerAction = [];
        }

        // fetch NSM KPIs for these activities - QTY REQUIRED
        $ikpisr = self::getNsmQtyRequiredQuery($iaids);

        return $table
            ->query($ikpisr)
            ->columns([
                Tables\Columns\TextColumn::make('indicator.title')
                    ->label("$material Materials")
                    ->searchable()
                    ->state(function (Model $record) {
//                        ray($record);
                        return rtrim(preg_replace('/(.*)(QTY REQUIRED)/', '$1', $record->indicator->title), ' -');
                    }),
                Tables\Columns\TextColumn::make('qty_required')
                    ->label('Qty Required')
                    ->badge()
                    ->alignCenter()
                    ->state(function (Model $record) {
                        return array_sum(array_map('intval', json_decode($record->scores)));
                    }),
                Tables\Columns\TextColumn::make('qty_available')
                    ->label('Qty Available')
                    ->badge()
                    ->alignCenter()
                    ->state(function (Model $record) {
                        $available = self::getNsmAvailableScore($record);
                        return array_sum(array_map('intval', $available));
                    }),
                Tables\Columns\TextColumn::make('shortfall_surplus')
                    ->label('Shortfall/Surplus')
                    ->badge()
                    ->alignCenter()
                    ->description(function ($state): string {
                        $intval = intval($state);
                        if ($intval < 0) {return "Shortfall";}
                        elseif ($intval > 0) {return "Surplus";}
                        else return "";
                    })
                    ->state(function (Model $record) {
                        // get the matching available qty
                        $available = self::getNsmAvailableScore($record);
//                        ray($record->scores,$available);
                        // we now have 2 arrays json_decode() and $available
                        // lets calc based on difference of array_sum() of each
                        // available - required. But remember to convert string val to int
                        return array_sum(array_map('intval', $available)) - array_sum(array_map('intval', json_decode($record->scores)));
                    })
                    ->color(function (string $state): string {
                        $intval = intval($state);
                        if ($intval < 0) { return 'danger';}
                        elseif ($intval > 0) { return 'info';}
                        else { return 'success';}
                    }),
                Tables\Columns\TextColumn::make('percent_shortfall_surplus')
                    ->label('% Shortfall/Surplus')
                    ->badge()
                    ->alignCenter()
                    ->description(function ($state): string {
                        $floatval = intval($state);
                        if ($floatval < 0) {return "Shortfall";}
                        elseif ($floatval > 0) {return "Surplus";}
                        else return "";
                    })
                    ->state(function (Model $record) {
                        // get the matching available qty
                        $available = self::getNsmAvailableScore($record);
                        // we now have 2 arrays json_decode() and $available
                        // lets calc based on difference of array_sum() of each
                        // available - required. But remember to convert string val to int
                        $required = array_sum(array_map('intval', json_decode($record->scores)));
                        $available = array_sum(array_map('intval', $available));
                        if (0 == $required) {   // avoid divide by zero
                            if ($available > $required) {
                                return '100.00%';
                            } else {
                                return '0.00%';
                            }
                        } else {
                            return number_format((($available / $required) - 1) * 100, 2) .'%';
                        }
                    })
                    ->color(function (string $state): string {
                        $floatval = floatval($state);
                        if ($floatval < 0) { return 'danger';}
                        elseif ($floatval > 0) { return 'info';}
                        else { return 'success';}
                    }),
            ])
            ->striped()
//            ->recordUrl(
//                function (Model $record) {
//                    $url = '/iactivities?'; //tableGrouping=activity.title&tableGroupingDirection=asc&';
//                    $iactids = json_decode($record->iactids);
//                    foreach ($iactids as $key => $value) {
//                        $url .= 'tableFilters[id][values][' .$key .']='.$value .'&';
//                    }
//                    return $url;
//                    //dd($record->iactids, $record->activity_id, $url);
//                }, true
//            )
            ->emptyStateHeading($tableStateHeading)
//            ->emptyStateDescription('Please check back later')
            ->description($tableDescription)
            ->paginated([5, 25, 50, 100, 150, 200, 250])
            ->extremePaginationLinks()
            ->headerActions($headerAction);

    }

    public static function getNsmChartWidgetData(string $zone, int $election): array
    {
        // get NSM relevant iactivities IDs
        $iaids = self::getNsmIactIds($zone, $election);

        // fetch NSM KPIs for these activities - QTY REQUIRED
        $ikpisr = self::getNsmQtyRequiredQuery($iaids);
//        ray($ikpisr->get());
        $non_sensitive_materials = $ikpisr->get();
        $sf_labels = [];
        $sp_labels = [];
        $ok_labels = [];
        $sf_data = [];
        $sp_data = [];
        $ok_data = [];
        $sf_bg_colors = [];
        $sp_bg_colors = [];
        $ok_bg_colors = [];
        $sf_bd_colors = [];
        $sp_bd_colors = [];
        $ok_bd_colors = [];

        foreach ($non_sensitive_materials as $non_sensitive_material) {
            // get label, qty required and available and compute shortfall or surplus
            $label = rtrim(preg_replace('/(.*)(QTY REQUIRED)/', '$1', $non_sensitive_material->indicator->title), ' -');
            $required = array_sum(array_map('intval', json_decode($non_sensitive_material->scores)));
            $available = array_sum(array_map('intval', self::getNsmAvailableScore($non_sensitive_material)));
            $shortfall_surplus = $available - $required;   // shortfall_or_surplus value

            // set background colors
            if ($shortfall_surplus < 0) {
                $sf_labels[] = $label;
                $sf_data[] = $shortfall_surplus;
                $sf_bg_colors[] = 'rgba(204, 50, 50, 0.8)'; // Red
                $sf_bd_colors[] = 'rgb(204, 50, 50)';
            } elseif ($shortfall_surplus > 0) {
                $sp_labels[] = $label;
                $sp_data[] = $shortfall_surplus;
                $sp_bg_colors[] = 'rgba(37, 99, 235, 0.8)'; // Blue
                $sp_bd_colors[] = 'rgb(37, 99, 235)';
            } else {
                $ok_labels[] = $label;
                $ok_data[] = $shortfall_surplus;
                $ok_bg_colors[] =  'rgba(45, 201, 55, 0.8)';
                $ok_bd_colors[] =  'rgb(45, 201, 55)';
            }
        }
        $labels = array_merge($sf_labels, $sp_labels, $ok_labels);
        $data = array_merge($sf_data, $sp_data, $ok_data);
//        ray($sf_labels, $sf_data, $sp_labels, $sp_data, $ok_labels, $ok_data);
        $bg_colors = array_merge($sf_bg_colors, $sp_bg_colors, $ok_bg_colors);
        $bd_colors = array_merge($sf_bd_colors, $sp_bd_colors, $ok_bd_colors);

        return [
            'datasets' => [
                [
                    'label' => 'Non-Sensitive Materials Shortfall & Surplus',
                    'data' => $data,
                    'backgroundColor' => $bg_colors,
                    'borderColor' => $bd_colors,
                ],
            ],
            'labels' => $labels,
        ];
    }

    public static function getNsmPerformanceAggregate(string $zone, int $election): array
    {
        // get NSM relevant iactivities IDs
        $iaids = self::getNsmIactIds($zone, $election);

        // fetch NSM KPIs for these activities - QTY REQUIRED
        $ikpisr = self::getNsmQtyRequiredQuery($iaids);
        $non_sensitive_materials = $ikpisr->get();

        $performance_scores = [];

        foreach ($non_sensitive_materials as $item_key => $non_sensitive_material) {
            $label = rtrim(preg_replace('/(.*)(QTY REQUIRED)/', '$1', $non_sensitive_material->indicator->title), ' -');
            $required = array_map('intval', json_decode($non_sensitive_material->scores));
            $available = array_map('intval', self::getNsmAvailableScore($non_sensitive_material));
            foreach ($required as $required_key => $required_in_lga) {
                //compute performance percentage
                if ($required_in_lga == 0) { // less handle when required is zero. We need to avoid division by 0 error
                    if ($available[$required_key] >= 0 ) {
                        $performance = 1;
                    } else {
                        $performance = 0;
                    }
                } else {
                    $performance = $available[$required_key]/$required_in_lga;
                }

                if ($performance >= 1) {
                    $performance_score = 1;
                } else {
                    $performance_score = $performance;
                }
                $performance_scores[$label][] = $performance_score;
            }
        }

        // do vertical sum of performance scores rows
        $performance_aggregates = [];
        foreach ($performance_scores as $performance_score) {
            foreach ($performance_score as $performance_item_key => $performance_item) {
                if (isset($performance_aggregates[$performance_item_key])) {
                    $performance_aggregates[$performance_item_key] += $performance_item;
                } else {
                    $performance_aggregates[$performance_item_key] = $performance_item;
                }
            }
        }

        // compute aggregates elements average
        $elements = count($performance_scores);
        $average = function (float $value) use ($elements) { return ($value / $elements) * 100; };
        return array_map($average, $performance_aggregates);
//        ray($non_sensitive_materials->toArray(), $performance_scores, $performance_aggregates);
    }

    public static function get_ikpi_score($election, $activity_id, $indicator_id): mixed
    {
        // get iactivity_id for this item from iactivities
        $iactivity_id = Iactivity::where([
            ['activity_id', $activity_id],
            ['election_id', $election],
            ['iactivityable_type', auth()->user()->userable_type],
            ['iactivityable_id', auth()->user()->userable_id]
        ])->value('id');

        return $iactivity_id
            ? Ikpi::where([
                ['iactivity_id', $iactivity_id],
                ['indicator_id', $indicator_id]
            ])->value('score')
            : '';
    }
    public static function getActivityKpiForm($actId, $etId, $election = null): array
    {
        if (0!=$actId) {
            //dd($actId);
        }

        //if $actId is empty, we need to return a dummy form array
        if (0==$actId) {
            return [
                Forms\Components\Hidden::make('indicator_id')
                    ->label('Question')
                    ->default(0)
                    ->live()
                    ->reactive(),

                InecScore::make('score')
                    ->label('Answer')
                    ->required(),

                Forms\Components\Hidden::make('metric')
                    ->default(0),
            ];
        } if (-1==$actId) {
        return [['indicator_id' => 0, 'score' => '']];
    } else {
        // get active indicators for this election type
        $et_kpis = ElectionTypeIndicator::select('indicator_id AS id')->where('election_type_id','=',$etId)->where('status','=',1)->get()->toArray();
        $ekpis = [];
        foreach ($et_kpis as $value) {
            $ekpis[] = $value['id'];
        }

//            ray()->showQueries();

        // extract active indicators for the selected activity for this election type
        // status of the base KPIs in Indicator should take precedence
        // as a mechanism for deactivating for all.
        $validKpis = Indicator::where('activity_id', '=', $actId)->where('status','=',1)->whereIn('id',$ekpis)->pluck('metric_id','id');
        $metrics = Metric::pluck('title','id')->toArray();
        // compile array for repeater form items
        $repeaterArray = [];
        foreach ($validKpis as $key => $value) {
            $score = self::get_ikpi_score($election, $actId, $key);
            $repeaterArray[]=['indicator_id' => $key, 'score' => $score, 'metric' => $metrics[$value]];
        }
//            ray($validKpis, $repeaterArray);
//        file_put_contents(base_path().'/storage/logs/ikpi.json',json_encode($repeaterArray));
//        file_put_contents(base_path().'/storage/logs/ikpi.json',json_encode([$election, $actId, $validKpis, $metrics]), FILE_APPEND);

        return $repeaterArray;
    }
    }

    public static function getRatechActivityProgress($election, $activity_id): array
    {
        // to fetch expected number of RAs, we need to see election scope
        $sid = Election::where('id',$election)->where('electionable_type', 'App\Models\State')->first();

        if ('App\Models\State'==auth()->user()->userable_type) {
            $acted = Iactivity::where('activity_id', $activity_id)
                ->where('election_id',$election)
                ->whereHasMorph('iactivityable',[Ra::class],function (Builder $query){
                    $query->whereRelation('state','id','=',auth()->user()->userable_id);
                })
                ->count();

            if (!empty($sid)) {
                $expected = Ra::where('state_id',$sid->electionable_id)->whereRelation('state','id','=',auth()->user()->userable_id)->count();
            } elseif(0!=$election)  {
                $expected = Ra::whereRelation('state','id','=',auth()->user()->userable_id)->count();
            } else {
                $expected = 0;
            }

            $noaction = $expected - $acted;
            return ['expected' => $expected, 'acted' => $acted, 'noaction' => $noaction];
        } elseif ('App\Models\Lga'==auth()->user()->userable_type) {
            $acted = Iactivity::where('activity_id', $activity_id)
                ->where('election_id',$election)
                ->whereHasMorph('iactivityable',[Ra::class],function (Builder $query){
                    $query->whereRelation('lga','id','=',auth()->user()->userable_id);
                })
                ->count();

            if (!empty($sid)) {
                $expected = Ra::where('state_id',$sid->electionable_id)->whereRelation('lga','id','=',auth()->user()->userable_id)->count();
            } elseif(0!=$election)  {
                $expected = Ra::whereRelation('lga','id','=',auth()->user()->userable_id)->count();
            } else {
                $expected = 0;
            }

            $noaction = $expected - $acted;
            return ['expected' => $expected, 'acted' => $acted, 'noaction' => $noaction];
        } elseif ('App\Models\Geozone'==auth()->user()->userable_type) {
            $acted = Iactivity::where('activity_id', $activity_id)
                ->where('election_id',$election)
                ->whereHasMorph('iactivityable',[Ra::class],function (Builder $query){
                    $query->whereRelation('state.geozone','id','=',auth()->user()->userable_id);
                })
                ->count();
            if (!empty($sid)) {
                $expected = Ra::where('state_id',$sid->electionable_id)->whereRelation('state.geozone','id','=',auth()->user()->userable_id)->count();
            } elseif(0!=$election)  {
                $expected = Ra::whereRelation('state.geozone','id','=',auth()->user()->userable_id)->count();
            } else {
                $expected = 0;
            }

            $noaction = $expected - $acted;
            return ['expected' => $expected, 'acted' => $acted, 'noaction' => $noaction];
        } else {
            $acted = Iactivity::where('activity_id', $activity_id)
                ->where('election_id',$election)
                ->count();
            if (!empty($sid)) {
                $expected = Ra::where('state_id',$sid->electionable_id)->count();
            } elseif(0!=$election) {
                $expected = Ra::count();
            } else {
                $expected = 0;
            }
            $noaction = $expected - $acted;
            return ['expected' => $expected, 'acted' => $acted, 'noaction' => $noaction];
        }
    }

    public static function getRatechNonPerformers(Table $table, int $election, int $activity_id): Table
    {
        // to fetch expected we need to see election scope
        $sid = Election::where('id',$election)->where('electionable_type', 'App\Models\State')->first();

        if ('App\Models\State'==auth()->user()->userable_type) {
            $jurisdiction_name = 'State';
            $acted = Iactivity::where('activity_id', $activity_id)
                ->where('election_id',$election)
                ->whereHasMorph('iactivityable',[Ra::class],function (Builder $query){
                    $query->whereRelation('state','id','=',auth()->user()->userable_id);
                })->pluck('iactivityable_id')->toArray();

            if (!empty($sid)) {
                $non_performers = Ra::whereNotIn('id', $acted)->where('state_id',$sid->electionable_id)->whereRelation('state','id','=',auth()->user()->userable_id);
            } elseif(0!=$election)  {
                $non_performers = Ra::whereNotIn('id', $acted)->whereRelation('state','id','=',auth()->user()->userable_id);
            } else {
                $non_performers = Ra::where('id',0);
            }
        } elseif ('App\Models\Lga'==auth()->user()->userable_type) {
            $jurisdiction_name = 'LGA';
            $acted = Iactivity::where('activity_id', $activity_id)
                ->where('election_id',$election)
                ->whereHasMorph('iactivityable',[Ra::class],function (Builder $query){
                    $query->whereRelation('lga','id','=',auth()->user()->userable_id);
                })->pluck('iactivityable_id')->toArray();

            if (!empty($sid)) {
                $non_performers = Ra::whereNotIn('id', $acted)->where('state_id',$sid->electionable_id)->whereRelation('lga','id','=',auth()->user()->userable_id);
            } elseif(0!=$election)  {
                $non_performers = Ra::whereNotIn('id', $acted)->whereRelation('lga','id','=',auth()->user()->userable_id);
            } else {
                $non_performers = Ra::where('id',0);
            }
        } elseif ('App\Models\Geozone'==auth()->user()->userable_type) {
            $jurisdiction_name = 'Natcom-Geozone';
            $acted = Iactivity::where('activity_id', $activity_id)
                ->where('election_id',$election)
                ->whereHasMorph('iactivityable',[Ra::class],function (Builder $query){
                    $query->whereRelation('state.geozone','id','=',auth()->user()->userable_id);
                })->pluck('iactivityable_id')->toArray();

            if (!empty($sid)) {
                $non_performers = Ra::whereNotIn('id', $acted)->where('state_id',$sid->electionable_id)->whereRelation('state.geozone','id','=',auth()->user()->userable_id);
            } elseif(0!=$election)  {
                $non_performers = Ra::whereNotIn('id', $acted)->whereRelation('state.geozone','id','=',auth()->user()->userable_id);
            } else {
                $non_performers = Ra::where('id',0);
            }
        } else {
            $jurisdiction_name = 'National';
            $acted = Iactivity::where('activity_id', $activity_id)->where('election_id',$election)->pluck('iactivityable_id')->toArray();

            if (!empty($sid)) {
                $non_performers = Ra::whereNotIn('id', $acted)->where('state_id',$sid->electionable_id);
            } elseif(0!=$election) {
                $non_performers = Ra::whereNotIn('id', $acted);
            } else {
                $non_performers = Ra::where('id',0);
            }
        }

        if (0==$election) {
            $tableStateHeading = 'Please select an election in the filter above to see report.';
            $tableDescription = null;
        } else {
            //get election name
            $election_name = Election::where('id',$election)->pluck('title')->first();
            $tableStateHeading = "No Activity Report Found For $election_name In Your $jurisdiction_name.";
            $tableDescription = "$jurisdiction_name Report";
        }

        return $table
            ->query($non_performers)
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('RATech')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Registration Area')
                    ->limit(20)
                    ->searchable(),
            ])
            ->striped()
            ->emptyStateHeading($tableStateHeading)
            ->description($tableDescription)
            ->paginated([3, 25, 50])
            ->defaultPaginationPageOption(3)
            ->extremePaginationLinks()
            ->headerActions(self::getWidgetHeaderAction('Non-Performing RATechs', $election));
    }

    public static function getRatechsActivityQuery($election,$activity_id): Builder
    {
        // lets check and get user location
        // dd(auth()->user()->userable_type);
        // Query Filtered by Active Election & Activity
        if ('App\Models\State'==auth()->user()->userable_type) {
            return Iactivity::where('activity_id',$activity_id)
                ->where('election_id',$election)
                ->whereRelation('election', 'status', true)
                ->whereHasMorph('iactivityable',[Lga::class, Ra::class],function (Builder $query){
                    $query->whereRelation('state','id','=',auth()->user()->userable_id);
                });
        } elseif('App\Models\Lga'==auth()->user()->userable_type) {
            return Iactivity::where('activity_id',$activity_id)
                ->where('election_id',$election)
                ->whereRelation('election', 'status', true)
                ->whereHasMorph('iactivityable',[Ra::class],function (Builder $query){
                    $query->whereRelation('lga','id','=',auth()->user()->userable_id);
                });
        } elseif ('App\Models\Geozone'==auth()->user()->userable_type) {
            return Iactivity::where('activity_id',$activity_id)
                ->where('election_id',$election)
                ->whereRelation('election', 'status', true)
                ->whereHasMorph('iactivityable',[Lga::class, Ra::class],function (Builder $query){
                $query->whereRelation('state.geozone','id','=',auth()->user()->userable_id);
            });
        } else {
            return Iactivity::where('activity_id',$activity_id)
                ->where('election_id',$election)
                ->whereRelation('election', 'status', true);
        }
    }

    public static function getRatechsWidgetData($election,$activity_id): array
    {
        $query = self::getRatechsActivityQuery($election,$activity_id);
        $iactivities = $query->get();

        $labels = [];
        $data = [];
        $bgcolors = [];
        $bdcolors = [];

        foreach ($iactivities as $iactivity) {
            //here the RA code is our label
            $labels[] = $iactivity->iactivityable()->get()->first()->code;
            if (34 == $activity_id) {
                $score = floatval(self::score_rac_activity($iactivity->ikpis()->get()) .'%');
            } elseif (35 == $activity_id) {
                $score = floatval(self::score_cav_activity($iactivity->ikpis()->get(), $iactivity->iactivityable()->get()->first()->code) .'%');
            } elseif (7 == $activity_id) {
                $score = floatval(self::score_sec_activity($iactivity->ikpis()->get()) . '%');
            } else {
                $score = floatval(self::scoreactivity($iactivity->ikpis()->get()) .'%');
            }

            $data[] = $score;

            // set background colors
            if ($score < floatval('40%')) {
                $bgcolors[] = 'rgba(204, 50, 50, 0.8)';
                $bdcolors[] = 'rgb(204, 50, 50)';
            } elseif ($score >= floatval('40%') && $score < floatval('60%')) {
                $bgcolors[] = 'rgba(219, 123, 43, 0.8)';
                $bdcolors[] = 'rgb(219, 123, 43)';
            } elseif ($score >= floatval('60%') && $score < floatval('80%')) {
                $bgcolors[] = 'rgba(231, 180, 22, 0.8)';
                $bdcolors[] = 'rgb(231, 180, 22)';
            } elseif ($score >= floatval('80%') && $score < floatval('99%')) {
                $bgcolors[] = 'rgba(153, 193, 64, 0.8)';
                $bdcolors[] = 'rgb(153, 193, 64)';
            } else {
                $bgcolors[] =  'rgba(45, 201, 55, 0.8)';
                $bdcolors[] =  'rgb(45, 201, 55)';
            }
        }
        return [
            'datasets' => [
                [
                    'label' => 'Performance',
                    'data' => $data,
                    'backgroundColor' => $bgcolors,
                    'borderColor' => $bdcolors,
                ],
            ],
            'labels' => $labels,
        ];
    }

    public static function getRatechsWidgetDataForLga($election,$activity_id): array
    {
        $query = self::getRatechsActivityQuery($election,$activity_id);
        $iactivities = $query->get();

        $lgas = [];
        $lg_ids = [];
        $labels = [];
        $data = [];
        $bgcolors = [];
        $bdcolors = [];

        foreach ($iactivities as $iactivity) {
            //we get the LGA name that the RA code belongs to
            $lgn = $iactivity->iactivityable()->get()->first()->lga()->first()->name;
            $lg_ids[$lgn] = $iactivity->iactivityable()->get()->first()->lga()->first()->id;

            // let's get the score arrays for each LGA
            if (34 == $activity_id) {
                $lgas[$lgn][] = floatval(self::score_rac_activity($iactivity->ikpis()->get()) . '%');
            } elseif (35 == $activity_id) {
                $lgas[$lgn][] = floatval(self::score_cav_activity($iactivity->ikpis()->get(), $iactivity->iactivityable()->get()->first()->code) . '%');
            } elseif (7 == $activity_id) {
                $lgas[$lgn][] = floatval(self::score_sec_activity($iactivity->ikpis()->get()) . '%');
            } else {
                $lgas[$lgn][] = floatval(self::scoreactivity($iactivity->ikpis()->get()) . '%');
            }
        }

        // now that we have the aggregate per LGA,
        // let's go ahead to generate the LGA avg data for the report
        // TODO: Bug: There is likely to be omission of LGA where no RA has submitted

        foreach($lgas as $key => $val) {
            $labels[] = $key;
            // we have only number of RAs that have submitted in db
            // but we need the total no of RA in LGA
            $lga_id = $lg_ids[$key];
            $cnt = RA::where('lga_id',$lga_id)->count();
//            $avg = array_sum($val)/count($val);
            $avg = array_sum($val)/$cnt;
            $data[] = $avg;

            // set background colors
            if ($avg < floatval('40%')) {
                $bgcolors[] = 'rgba(204, 50, 50, 0.8)';
                $bdcolors[] = 'rgb(204, 50, 50)';
            } elseif ($avg >= floatval('40%') && $avg < floatval('60%')) {
                $bgcolors[] = 'rgba(219, 123, 43, 0.8)';
                $bdcolors[] = 'rgb(219, 123, 43)';
            } elseif ($avg >= floatval('60%') && $avg < floatval('80%')) {
                $bgcolors[] = 'rgba(231, 180, 22, 0.8)';
                $bdcolors[] = 'rgb(231, 180, 22)';
            } elseif ($avg >= floatval('80%') && $avg < floatval('99%')) {
                $bgcolors[] = 'rgba(153, 193, 64, 0.8)';
                $bdcolors[] = 'rgb(153, 193, 64)';
            } else {
                $bgcolors[] =  'rgba(45, 201, 55, 0.8)';
                $bdcolors[] =  'rgb(45, 201, 55)';
            }
        }
        return [
            'datasets' => [
                [
                    'label' => 'Performance',
                    'data' => $data,
                    'backgroundColor' => $bgcolors,
                    'borderColor' => $bdcolors,
                ],
            ],
            'labels' => $labels,
        ];
    }

    public static function resetAutoIncrements()
    {
        //$max_id = DB::table('ikpis')->max('id');
        DB::statement("ALTER TABLE ikpis AUTO_INCREMENT=1");
        DB::statement("ALTER TABLE iactivities AUTO_INCREMENT=1");
    }
}
