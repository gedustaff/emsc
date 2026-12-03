<?php

namespace App\Livewire;

use App\Models\Iactivity;
use Filament\Support\RawJs;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class AmberZoneAchart extends ApexChartWidget
{
    use InteractsWithPageFilters;
    /**
     * Chart Id
     *
     * @var string
     */
    protected static ?string $chartId = 'amberZoneAchart';

    /**
     * Widget Title
     *
     * @var string|null
     */
    protected static ?string $heading = 'Amber Zone Performance';

    /**
     * Chart options (series, labels, types, size, animations...)
     * https://apexcharts.com/docs/options
     *
     * @return array
     */
    protected function getOptions(): array
    {
        $zone = 'Amber';
        $election = $this->filters['election_id'] ?? 0;

        $data = Iactivity::getIactivityChartWidgetData($zone, $election);

        $dsets = $data['datasets'];

        if (empty($dsets[0]['data'])) {
            $max =0;
            $height = 200;
//            $labels = [];
//            $new_data = [];
        } else {
            $max = 100; // we are using percent
            $height = 550;
//
//            // get data for NSM & insert into data values at the position sorted NSM falls
//            $nsm = Iactivity::getNsmPerformanceAggregate($zone, $election);
//            $data['labels'][] = 'Non-Sensitive Materials';
//            $labels = $data['labels'];
//            sort($labels);
//            $nsm_index = array_search('Non-Sensitive Materials', $labels);
//            $new_data = array_merge(array_slice($data['datasets'][0]['data'],0, $nsm_index,true),[number_format(array_sum($nsm)/count($nsm), 2)],array_slice($data['datasets'][0]['data'], $nsm_index,count($data['datasets'][0]['data'])-1));
//            //$data['datasets'][0]['data'][] = number_format(array_sum($nsm)/count($nsm), 2);
        }

        return [
            'chart' => [
                'type' => 'bar',
                'height' => $height,
            ],
            'series' => [
                [
                    'name' => $zone .' Zone Performance',
//                    'data' => $new_data,
                    'data' => $dsets[0]['data'],
                ],
            ],
            // see: https://apexcharts.com/docs/options/xaxis/
            'xaxis' => [
//                'categories' => $labels,
                'categories' => $data['labels'],
                'labels' => [
                    'style' => [
                        'fontFamily' => 'inherit',
                    ],
                    'rotate' => -60,
                    'maxHeight' => 180,
                    'show' => true,
                    'trim' => false,
                    'hideOverlappingLabels' => false,
                ],
            ],
            'yaxis' => [
                'max' => $max,
                'labels' => [
                    'style' => [
                        'fontFamily' => 'inherit',
                    ],
                ],
            ],
            'colors' => $dsets[0]['backgroundColor'],
            'legend' => [
                'show' => false,
            ],
            'dataLabels' => [
                'enabled' => false,
            ],
            'plotOptions' => [
                'bar' => [
                    'distributed' => true,
                    'borderRadius' => 5,
                ],
            ],
        ];
    }

    protected function extraJsOptions(): ?RawJs
    {
        return RawJs::make(<<<'JS'
    {
        // xaxis: {
        //     labels: {
        //         formatter: function (val, timestamp, opts) {
        //             return val + '/24'
        //         }
        //     }
        // },
        yaxis: {
            labels: {
                formatter: function (val, index) {
                    return val + '%'
                }
            }
        },
        tooltip: {
            x: {
                formatter: function (val) {
                    return val + '%'
                }
            }
        },
        // dataLabels: {
        //     enabled: true,
        //     formatter: function (val, opt) {
        //         return opt.w.globals.labels[opt.dataPointIndex] + ': $' + val
        //     },
        //     dropShadow: {
        //         enabled: true
        //     },
        // }
    }
    JS);
    }

    public static function canView(): bool
    {
        return true;
    }
}
