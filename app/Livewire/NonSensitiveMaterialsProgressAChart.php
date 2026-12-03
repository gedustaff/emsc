<?php

namespace App\Livewire;

use App\Models\Iactivity;
use Illuminate\Contracts\View\View;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class NonSensitiveMaterialsProgressAChart extends ApexChartWidget
{
    use InteractsWithPageFilters;
    /**
     * Chart Id
     *
     * @var string
     */
    protected static ?string $chartId = 'nonSensitiveMaterialProgressAChart';

    /**
     * Widget Title
     *
     * @var string|null
     */
    protected static ?string $heading = 'Non-Sensitive Materials Progress';

    /**
     * Widget Footer
     *
     * @return string|View
     */
    protected function getFooter(): string|View
    {
        $zone = 'Amber';
        $election = $this->filters['election_id'] ?? 0;

        $data = Iactivity::getNsmChartWidgetData($zone, $election);

        $dsets = $data['datasets'][0]['data'];

        // get in_shortfall/in_surplus/ok
        $ok = 0;
        $in_surplus = 0;
        $in_shortfall = 0;

        foreach ($dsets as $dset) {
            if ($dset > 0) {
                $in_surplus++;
            } elseif ($dset < 0) {
                $in_shortfall++;
            } else {
                $ok++;
            }
        }

        $data = [
            'ok' => $ok,
            'in_shortfall' => $in_shortfall,
            'in_surplus' => $in_surplus
        ];

        return view('charts.non-sensitive-materials-progress-footer', ['data' => $data]);
    }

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

        $arr = Iactivity::getNsmPerformanceAggregate($zone, $election);
        // compute average
        // fix divide by zero erro
        if (0==count($arr)) {
            $average = 0;
        } else {
            $average = number_format(array_sum($arr)/count($arr),2);
        }

//        $average = 50;

        //<40 red, >40<80 Amber, >80<90 Green
        if ($average < floatval('40')) {
//            $bgcolors[] = 'rgba(204, 50, 50, 0.8)';
            $bdcolors[] = 'rgb(204, 50, 50)';
        } elseif ($average >= floatval('40') && $average < floatval('60')) {
//            $bgcolors[] = 'rgba(219, 123, 43, 0.8)';
            $bdcolors[] = 'rgb(219, 123, 43)';
        } elseif ($average >= floatval('60') && $average < floatval('80')) {
//            $bgcolors[] = 'rgba(231, 180, 22, 0.8)';
            $bdcolors[] = 'rgb(231, 180, 22)';
        } elseif ($average >= floatval('80') && $average < floatval('90')) {
//            $bgcolors[] = 'rgba(153, 193, 64, 0.8)';
            $bdcolors[] = 'rgb(153, 193, 64)';
        } else {
//            $bgcolors[] =  'rgba(45, 201, 55, 0.8)';
            $bdcolors[] =  'rgb(45, 201, 55)';
        }

        return [
            'chart' => [
                'type' => 'radialBar',
                'height' => 345,
                'toolbar' => [
                    'show' => true,
                ],
            ],
            'series' => [$average],
            'plotOptions' => [
                'radialBar' => [
                    'startAngle' => -140,
                    'endAngle' => 140,
                    'hollow' => [
                        'size' => '55%',
                        'background' => 'transparent',
                    ],
                    'track' => [
//                        'background' => 'transparent',
                        'background' => ['rgba(238, 242, 237, 0.3)'],
                        'strokeWidth' => '100%',
                    ],
                    'dataLabels' => [
                        'show' => true,
                        'name' => [
                            'show' => true,
                            'fontFamily' => 'inherit'
                        ],
                        'value' => [
                            'show' => true,
                            'fontFamily' => 'inherit',
                            'fontWeight' => 600,
                            'fontSize' => '20px'
                        ],
                    ],

                ],
            ],
            'fill' => [
                'type' => 'gradient',
                'gradient' => [
                    'shade' => 'dark',
                    'type' => 'horizontal',
                    'shadeIntensity' => 0.6,
//                    'gradientToColors' => ['#f59e0b'],
//                    'gradientToColors' => ['#ff0000'],
//                    'inverseColors' => true,
//                    'opacityFrom' => 1,
//                    'opacityTo' => 0.6,
//                    'stops' => [30, 70, 100],
                ],
            ],
            'stroke' => [
//                'lineCap' => 'round',
                'dashArray' => 5,
            ],
            'labels' => ['Delivered'],
            'colors' => $bdcolors,
//            'colors' => ['#f59e0b'],
        ];
    }
}
