<?php

namespace App\Imports;

use App\Models\Activity;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\RegistersEventListeners;
use Maatwebsite\Excel\Events\BeforeSheet;
// use Maatwebsite\Excel\Events\BeforeImport;
// use Maatwebsite\Excel\Events\AfterImport;

class IactivitiesMultipleSheetsImport implements WithEvents, WithMultipleSheets
{
    use RegistersEventListeners;

    private $sheetNames;

    public function __construct()
    {
         $this->sheetNames = [];
    }

    public function sheets(): array
    {
        // with each sheetNames, lets build the array of imports to run
        // validate each sheetName against our List of activities
        // $activities = Activity::select('id','title','zone_id')->get();

        // $sheetsImportJobs = [
        //     'Worksheet 1' => new IactivitiesImport(),
        //     'Worksheet 2' => new IactivitiesImport(),
        // ];

        //dd(session('sheets_import_jobs'));

        // foreach ($this->sheetNames as $sheetname) {
        //     // check if sheet is in our expected Activity List
        //     $valid = $activities->filter(function ($item) use($sheetname){
        //         return preg_match("/$sheetname/", $item['title']);
        //     });
        //     if ($valid) {
        //         $sheetsImportJobs[] = ["$sheetname" => new IactivitiesImport()];
        //     }
        // }

        //dd($sheetsImportJobs);
        //dd(session('sheets_import_jobs'));

        return session('sheets_import_jobs');

        // return [
        //     'Worksheet 1' => new FirstSheetImport(),
        //     'Worksheet 2' => new SecondSheetImport(),
        // ];
    }

    // public function beforeSheet(BeforeSheet $event)
    // {
    //     //$this->sheetNames[] = $event->getSheet()->getDelegate()->getTitle();
    //     dd($event->getSheet()->getDelegate()->getTitle());
    // }
}
