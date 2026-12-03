<?php

namespace App\Imports;

use App\Models\Iactivity;
use App\Models\Ikpi;
use App\Models\Activity;
use App\Models\Indicator;
use App\Models\Lga;
use App\Models\Ra;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Row;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\RegistersEventListeners;
use Maatwebsite\Excel\Events\BeforeImport;
use Maatwebsite\Excel\Events\AfterImport;
use Maatwebsite\Excel\Events\BeforeSheet;
use Filament\Notifications\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use mysql_xdevapi\Exception;

class IactivitiesImport implements ToModel, WithHeadingRow, OnEachRow, WithEvents, WithBatchInserts, WithChunkReading
{
    use RegistersEventListeners;

    private $sheetNames;
//    private $activities;    //list of defined Operational Activities
    private $indicators;    //list of avaialable activity KPIs
//    private $lgas;    //list of avaialable LGAs
//    private $ras;   // list of available RAs    //v1.3.0
//    private $activity_id;
    private $state_id;  // used to store detected state ID from unique LGA, that will be used to filter none unique ones

    public function __construct()
    {
        $this->sheetNames = [];

        //fetch activites and indicators list once from DB
//        $this->activities = Activity::select('id','title','zone_id')->get();
        $this->indicators = Indicator::select('id','activity_id','title','metric_id')->get();
//        $this->lgas = Lga::select('id','name','state_id')->get();
//        $this->ras = Ra::select('id','code')->get(); // v1.3.0
        $this->state_id = 0;    // initialize state_id
    }

    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function model(array $row)
    {
        // nothing to do here when we are doing multisheets
    }

    public function onRow(Row $row)
    {
        $row = $row->toArray();

        $emsclog = Log::build([
            'driver' => 'daily',
            'path' => storage_path('logs/emsc.log'),
        ]);

        try {
            // lets create a toggle logging import audit
            $auditimport = true;

            /******************************************************
            *  Determine Activity being reported from sheet name  *
            *******************************************************/
            // prepare parameters to query activity id from sheetName
            $sheetname = trim($this->sheetNames[0]); // we are handling only one sheet sent by multisheet

            // find matching activity ID
            // some sheets name may not match the activity titles because Excel sheet name prohibition of e.g the / character
            // TODO: trim out non-sheetname character from activity titles for more robust identification
            //
            $activity = Activity::where('title', 'LIKE', "%{$sheetname}%")->get();
//            $activity = $this->activities->filter(function ($item) use($sheetname){
//                return preg_match("/$sheetname/", $item['title']);
//            });

            // What? in case we can't match the sheetname with any known activity, Stop the load!
            // TODO: handle the processing with grace. E.g. notify partial failure with details
            if (empty($activity->first()->id)) {
//            dd($sheetname, $activity, $row);
                //Iactivity::resetAutoIncrements(); // cleanup before we go
                dd('The following sheet DOES NOT match any configured EMSC Activity, Please check, correct & retry:',$sheetname);
            }

            // everything still going fine. we have found the activity ID for this sheetname
//            $this->activity_id = $activity->first()->id;

            /********************************************************
             *  Determine Location being reported (LGA ID/RA Code)  *
             *******************************************************/
            /**
             * v1.3.0: we added capability to import RA reports
             * 2024-09-13
             */
            if (array_key_exists('registration_area_codes', $row)) {
                $activity_attr = 'code';
                $activity_value = $row['registration_area_codes'];
                $iactivityable_type = 'App\Models\Ra';

                // find matching RA ID using code in this row
                $location = Ra::where($activity_attr,$activity_value)->get();
//                $location = $this->ras->filter(function ($item) use ($activity_attr, $activity_value) {
//                    return strtolower($item[$activity_attr]) == strtolower($activity_value);
//                });

                // if we could not find RA
                if (count($location) == 0) { // we could not match the RA
                    // lets stop and alert user
                    $emsg = "Could not find any RA with code: $activity_value referenced in Sheet: $sheetname in RA DB.\nPlease correct and re-import.";
                    Iactivity::resetAutoIncrements(); // cleanup before we go
                    dd($emsg);
                }
            } else {
                $activity_attr = 'name';
                $activity_value = $row['lgas'];
                $iactivityable_type = 'App\Models\Lga';

                // find matching LGA in this row
                $location = Lga::where($activity_attr,$activity_value)->get();
//                $location = $this->lgas->filter(function ($item) use ($activity_attr, $activity_value) {
//                    return strtolower($item[$activity_attr]) == strtolower($activity_value);
//                });  //i.e. select from lgas where('name', 'Ado Ekiti');

                // We may not find this database
                // TODO: also, we need to filter where state_id due to non-uniqueness of LGA name (Done: v1.3.0)
                    // luckily for us non-unique LGAs are not always the first in the list in all states
                    // so we can have template rules not to allow non-unique LGAs as first in list
                    // thus we would have auto-detected the state_id by the unique LGAs in the list before getting to them
                if (count($location) == 0) { // we could not match the LGA
                    // lets stop and alert user
                    $emsg = "Could not find any LGA with name: $activity_value referenced in Sheet: $sheetname in LGA DB.\nPlease correct and re-import.";
                    Iactivity::resetAutoIncrements(); // cleanup before we go
                    dd($emsg);
                } elseif (count($location) > 1) {
                    // lets filter location further by auto-detected state_id
                    $location = $location->where('state_id', $this->state_id);
                } else {
                    // auto-detect state from this unique LGA name
                    $this->state_id = $location->first()->state_id;
                }
            }

            // do we have the location e.g. LGA identified?
            // for now, if not found, we set this to zero (unidentified) and still import the record anyway
            // TODO: strict and better exception handling
            if (empty($location->first()->id)) { // this should not occur since we have exited when location not found above ??
                // $location_id = 0;
                // we do nothing else.
                // skip this and log
                Log::stack(['daily', $emsclog])->info("Unknown Location found in $sheetname, uploaded by user: ".auth()->user()->id .". Ignoring the row records: " .json_encode($row));
            }
            else {
                $location_id = $location->first()->id;
                //dd(auth()->user()->id, session('election_id'), $this->sheetNames[0], $this->activities, $this->indicators, $sheetname, $activity->first()->title, $activity->first()->id, $activity->first()->zone_id, $row['lgas'], $location, $location->first()->id, Str::of('Are BVAS Deployed to LGAs? (Yes/No)')->slug('_'), $row, $iactivityable_type);

                // we are all set to create iactivity record metadata for this row LGA (location) for this election
                // OR we get it's ID if it has already being previously loaded
                // (a)TODO: current implementation allows multiple records to be loaded for this location by many users,
                //       we need to maintain singular records even if different people uploads for this location
                //       we can use firstOrCreate([],[]) or firstOrNew to handle singularity, but we'll need safe-net for audit trail first.
                // (b) TODO: check and use $row['remarks'] to load remarks for this location activity
                // (a & b Done: 17/07/2024)
                if (!isset($row['remarks'])) { // handle bug blowing up error when no remarks column is in record.
                    $remarks = '';
                } else {
                    $remarks = $row['remarks'];
                }
                $iactivity = Iactivity::firstOrCreate([
                    'election_id' => session('election_id'),
                    'zone_id' => $activity->first()->zone_id,
                    'activity_id' => $activity->first()->id,    //$this->activity_id,
                    'iactivityable_type' => $iactivityable_type,    // v1.3.0 supports LGA and RA now
                    'iactivityable_id' => $location_id,
                ],
                    [
                        'user_id' => auth()->user()->id,             // we need to exclude only the user_id in first array for singularity
                        'remarks' => $remarks,
                    ]
                );

                // we may need to update the remarks, if there was one there before different from this
                $rmk = Iactivity::find($iactivity->id);
                //dd($iactivity, $rmk);
                if (trim($rmk->remarks) != trim($row['remarks'])) {
                    $rmk->remarks = $row['remarks'];
                    $rmk->save();

                    if ($auditimport) {
                        // write for audit trail
                        $info = "new remark: " . $row['remarks'] . " uploaded by user: " . auth()->user()->id . " old user: " . $rmk->user_id;
                        Log::stack(['daily', $emsclog])->info($info);
                    }
                }

                //TODO: if this is an update we also need to keep who updated in DB. We are only audit logging it at this time
                if ($auditimport) {
                    if ($rmk->user_id != auth()->user()->id) {
                        $info = "new user: " . auth()->user()->id . " overwrote records for user: " . $rmk->user_id;
                        Log::stack(['daily', $emsclog])->info($info);
                    }
                }

                // ID of last query in returned value
                // lets use it as iactivity_id to create/update the related KPIs this row
                // we use upsert, to enable multiple update of same location performance

                // but, lets extract data input array for the upsert method first
                $kpis = [];
                foreach ($row as $key => $value) {
                    // we have handled lga in metadata, lets exclude it here
                    // this is just an effort reduction layer,
                    // we will still ignore columns not defined in indicators
                    // thus, remarks, RA name etc. will be ignored
                    if ('lgas' != $key || 'registration_area_codes' != $key) {
                        // debug
                        Log::stack(['daily', $emsclog])->info($key . ' in ' . $sheetname);
                        // fetch indicator id based on column name
                        $indicator = $this->indicators->filter(function ($item) use ($key) {
                            if (is_numeric($key)) { // bug fix. if key is int/number cannot compare with Str (stringable) below
                                $key = strval($key);
                            }
                            return Str::of($item['title'])->slug('_') == $key;
                        });
                        // now/here we just simply ignore a colum we can't find in the configuration db
                        if (0 != $indicator->count()) { // check if any match found
                            if (!empty($indicator->first()->id)) {
                                if (empty($value)) { // no value filled in this excel column, which is acceptable
                                    $value = '';
                                }
                                $kpis[] = ['iactivity_id' => $iactivity->id, 'indicator_id' => $indicator->first()->id, 'score' => $value]; //
                            }
                        }
                    }
                }
                //dd($iactivity, $kpis);
                $iactivity->ikpis()->upsert($kpis, uniqueBy: ['iactivity_id', 'indicator_id'], update: ['score']);
                // we use upsert so that we can override previous records if it exists
                //if (empty($kpis)) { // we ignore empty row here if any.

                //}
                //dd(session('election_id'), $activity->first()->zone_id, $this->activity_id, auth()->user()->id, $iactivityable_type, $location_id, $iactivity, $kpis);
            }
        } catch (\Exception $exception) {
            dd($exception->getMessage());
        }
    }

    public function headingRow(): int
    {
        return 10;
    }

    public function beforeSheet(BeforeSheet $event)
    {
        $this->sheetNames[] = $event->getSheet()->getDelegate()->getTitle();
    }

    public function batchSize(): int
    {
        return 100;
    }

    public function chunkSize(): int
    {
        return 100;
    }

    public static function afterImport(AfterImport $event)
    {
//        Notification::make()
//            ->title('Activities Report Uploaded')
//            ->success()
//            ->body('Activities report uploaded by ' .auth()->user()->name)
//            ->sendToDatabase(auth()->user());
//            //->send();
    }

    // public function registerEvents(): array
    // {
    //     return [
    //         BeforeSheet::class => function (BeforeSheet $event) {
    //             $this->sheetNames[] = $event->getSheet()->getDelegate()->getTitle();
    //         }
    //     ];
    // }
}
