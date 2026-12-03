<?php

namespace App\Livewire;

use Filament\Support\RawJs;
use App\Models\Iactivity;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class GreenZoneAchart extends ApexChartWidget
{
    use InteractsWithPageFilters;

    /**
     * Chart Id
     *
     * @var string
     */
    protected static ?string $chartId = 'greenZoneAchart';

//    protected static string $view = 'filament.widgets.custom-apex-chart-widget';

    /**
     * Widget Title
     *
     * @var string|null
     */
    protected static ?string $heading = 'Green Zone Performance';

    /**
     * Chart options (series, labels, types, size, animations...)
     * https://apexcharts.com/docs/options
     *
     * @return array
     */
    protected function getOptions(): array
    {
        $zone = 'Green';
        $election = $this->filters['election_id'] ?? 0;

        session()->forget('election_id');
        session(['election_id' => $election]);

        $data = Iactivity::getIactivityChartWidgetData($zone, $election);
        $dsets = $data['datasets'];

        if (empty($dsets[0]['data'])) {
            $max = 0;
            $height = 200;
        } else {
            $max = 100; // we are using percent
            $height = 300;
        }

        return [
            'chart' => [
                'type' => 'bar',
                'height' => $height,
            ],
            'series' => [
                [
                    'name' => $zone .' Zone Performance',
                    'data' => $dsets[0]['data'],
                ],
            ],
            'xaxis' => [
                'categories' => $data['labels'],
                'labels' => [
                    'style' => [
                        'fontFamily' => 'inherit',
                    ],
                    'rotate' => -65,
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
//        if (0==session('election_id')) {
//            return false;
//        }
        //dd(session('election_id'));
        return true;
    }
}
