<?php

namespace App\Livewire;

use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;
use App\Models\Iactivity;
use Filament\Support\RawJs;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class BvasAssuranceReportPerformance extends ApexChartWidget
{
    use InteractsWithPageFilters;
    /**
     * Chart Id
     *
     * @var string
     */

    protected int | string | array $columnSpan = 'full';

    protected static ?string $chartId = 'bvasAssuranceReportPerformance';

    /**
     * Widget Title
     *
     * @var string|null
     */
    protected static ?string $heading = 'BVAS Assurance Performance';

    /**
     * Chart options (series, labels, types, size, animations...)
     * https://apexcharts.com/docs/options
     *
     * @return array
     */
    protected function getOptions(): array
    {
        $activity_id = 9;
        $chart_name = $this->getHeading();
        $election = $this->filters['election_id'] ?? 0;

//        $data = Iactivity::getRatechsWidgetData($election, $activity_id);
        $data = Iactivity::getRatechsWidgetDataForLga($election, $activity_id);

        $dsets = $data['datasets'];

        if (empty($dsets[0]['data'])) {
            $max =0;
            $height = 200;
//            $labels = [];
//            $new_data = [];
        } else {
            $max = 100; // we are using percent
            $height = 550;
        }
        return [
            'chart' => [
                'type' => 'bar',
                'height' => $height,
            ],
            'series' => [
                [
                    'name' => $chart_name,
                    'data' => $dsets[0]['data'],
                ],
            ],
            'xaxis' => [
                'categories' => $data['labels'],
                'labels' => [
                    'style' => [
                        'fontFamily' => 'inherit',
                    ],
                ],
                'rotate' => 90,
                'maxHeight' => 120,
                'show' => true,
                'trim' => false,
                'hideOverlappingLabels' => false,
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
                        return 'LGA: ' + val
                    }
                }
            },
        }
    JS);
    }

}
