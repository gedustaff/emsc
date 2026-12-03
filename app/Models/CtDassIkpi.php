<?php

namespace App\Models;

use Filament\Tables\Table;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CtDassIkpi extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'election_id',
        'activity_id',
        'indicator_id',
        'ct_dass_def',
        'ra_code',
        'score',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'id' => 'integer',
        'election_id' => 'integer',
        'activity_id' => 'integer',
        'indicator_id' => 'integer',
    ];

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(Indicator::class);
    }

    public function ra(): BelongsTo
    {
        return $this->belongsTo(Ra::class, 'ra_code', 'code');
    }

    public static function getRatechActivityProgress($election, $activity_id): array
    {
        // to fetch expected number of RAs, we need to see election scope
        $sid = Election::where('id',$election)->where('electionable_type', 'App\Models\State')->first();

        if($activity_id == 34) {
            $key = 668;
        } elseif ($activity_id == 35) {
            $key = 681;
        } elseif ($activity_id == 36) {
            $key = 687;
        } else {
            $key = 0;
        }

        if ('App\Models\State'==auth()->user()->userable_type) {
            $acted = self::where('activity_id', $activity_id)
                ->where('election_id',$election)
                ->where('indicator_id',$key)
                ->whereRelation('ra.state','id','=',auth()->user()->userable_id)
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
            $acted = self::where('activity_id', $activity_id)
                ->where('election_id',$election)
                ->where('indicator_id',$key)
                ->whereRelation('ra.lga','id','=',auth()->user()->userable_id)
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
            $acted = self::where('activity_id', $activity_id)
                ->where('election_id',$election)
                ->where('indicator_id',$key)
                ->whereRelation('ra.state.geozone','id','=',auth()->user()->userable_id)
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
            $acted = self::where('activity_id', $activity_id)
                ->where('election_id',$election)
                ->where('indicator_id',$key)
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
            $acted = self::where('activity_id', $activity_id)
                ->where('election_id',$election)
                ->where('indicator_id',668)
                ->whereRelation('ra.state','id','=',auth()->user()->userable_id)
                ->pluck('ra_code')->toArray();

            if (!empty($sid)) {
                $non_performers = Ra::whereNotIn('code', $acted)->where('state_id',$sid->electionable_id)->whereRelation('state','id','=',auth()->user()->userable_id);
            } elseif(0!=$election)  {
                $non_performers = Ra::whereNotIn('code', $acted)->whereRelation('state','id','=',auth()->user()->userable_id);
            } else {
                $non_performers = Ra::where('id',0);
            }
        } elseif ('App\Models\Lga'==auth()->user()->userable_type) {
            $jurisdiction_name = 'LGA';
            $acted = self::where('activity_id', $activity_id)
                ->where('election_id',$election)
                ->where('indicator_id',668)
                ->whereRelation('ra.lga','id','=',auth()->user()->userable_id)
                ->pluck('ra_code')->toArray();

            if (!empty($sid)) {
                $non_performers = Ra::whereNotIn('code', $acted)->where('state_id',$sid->electionable_id)->whereRelation('lga','id','=',auth()->user()->userable_id);
            } elseif(0!=$election)  {
                $non_performers = Ra::whereNotIn('code', $acted)->whereRelation('lga','id','=',auth()->user()->userable_id);
            } else {
                $non_performers = Ra::where('id',0);
            }
        } elseif ('App\Models\Geozone'==auth()->user()->userable_type) {
            $jurisdiction_name = 'Natcom-Geozone';
            $acted = self::where('activity_id', $activity_id)
                ->where('election_id',$election)
                ->where('indicator_id',668)
                ->whereRelation('ra.state.geozone','id','=',auth()->user()->userable_id)
                ->pluck('ra_code')->toArray();

            if (!empty($sid)) {
                $non_performers = Ra::whereNotIn('code', $acted)->where('state_id',$sid->electionable_id)->whereRelation('state.geozone','id','=',auth()->user()->userable_id);
            } elseif(0!=$election)  {
                $non_performers = Ra::whereNotIn('code', $acted)->whereRelation('state.geozone','id','=',auth()->user()->userable_id);
            } else {
                $non_performers = Ra::where('id',0);
            }
        } else {
            $jurisdiction_name = 'National';
            $acted = self::where('activity_id', $activity_id)
                ->where('election_id',$election)
                ->where('indicator_id',668)
                ->pluck('ra_code')->toArray();

            if (!empty($sid)) {
                $non_performers = Ra::whereNotIn('code', $acted)->where('state_id',$sid->electionable_id);
            } elseif(0!=$election) {
                $non_performers = Ra::whereNotIn('code', $acted);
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
            ->headerActions(Iactivity::getWidgetHeaderAction('Non-Performing RATechs', $election));
    }

    public static function getRatechsActivityQuery($election,$activity_id): Builder
    {
        // lets check and get user location
        // dd(auth()->user()->userable_type);
        // Query Filtered by Active Election & Activity
        if ('App\Models\State'==auth()->user()->userable_type) {
            return self::where('activity_id',$activity_id)
                ->where('election_id',$election)
                ->whereRelation('election', 'status', true)
                ->whereRelation('ra.state','id','=',auth()->user()->userable_id);
        } elseif('App\Models\Lga'==auth()->user()->userable_type) {
            return self::where('activity_id',$activity_id)
                ->where('election_id',$election)
                ->whereRelation('election', 'status', true)
                ->whereRelation('ra.lga','id','=',auth()->user()->userable_id);
        } elseif ('App\Models\Geozone'==auth()->user()->userable_type) {
            return self::where('activity_id',$activity_id)
                ->where('election_id',$election)
                ->whereRelation('election', 'status', true)
                ->whereRelation('ra.state.geozone','id','=',auth()->user()->userable_id);
        } else {
            return self::where('activity_id',$activity_id)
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

        // we have for all RAs here
        // first get list of all RAs that uploaded with matching algorithm critical key
        if($activity_id == 34) {
            $key = 668;
        } elseif ($activity_id == 35) {
            $key = 681;
        } elseif ($activity_id == 36) {
            $key = 687;
        } else {
            $key = 0;
        }
        //$cnt = round($query->distinct()->pluck('ra_code')->count()/1,0);

        $ras = $query->distinct()->where('indicator_id',$key)->pluck('ra_code')->toArray();
        foreach ($ras as $code) {
            $labels[] = $code;
//            $ikpis = $query->where('ra_code',$code)->get();
//            dd($code, $ikpis);
            if (34 == $activity_id) {
                $score = floatval(self::score_rac_activity($iactivities->where('ra_code', $code)) .'%');
            } elseif (35 == $activity_id) {
                $score = floatval(Iactivity::score_cav_activity($iactivities->where('ra_code',$code), $code) .'%');
            } else {
                $score = floatval(Iactivity::scoreactivity($iactivities->where('ra_code',$code)) .'%');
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

        $rac_actions_score = Iactivity::scoreactivity($ikpis->where('indicator_id', '>=', 674));

        if (empty($rac_actions_score)) {
            return floatval(number_format($personnel_score,2)) ;
        } else {
            return floatval(number_format(($personnel_score + $rac_actions_score)/2,2)) ;
        }

    }
}
