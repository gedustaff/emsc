<?php

namespace App\Livewire;

use App\Models\CtDassIkpi;
use Filament\Support\RawJs;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class EoscRacActivitiesPerformance extends ApexChartWidget
{
    use InteractsWithPageFilters;

    protected int | string | array $columnSpan = 'full';

    /**
     * Chart Id
     *
     * @var string
     */
    protected static ?string $chartId = 'eoscRacActivitiesPerformance';

    /**
     * Widget Title
     *
     * @var string|null
     */
    protected static ?string $heading = 'CT-DASS RAC Activities Performance';

    /**
     * Chart options (series, labels, types, size, animations...)
     * https://apexcharts.com/docs/options
     *
     * @return array
     */
    protected function getOptions(): array
    {
        $activity_id = 34;
        $election = $this->filters['election_id'] ?? 0;

        $data = CtDassIkpi::getRatechsWidgetData($election, $activity_id);

        $dsets = $data['datasets'];

        if (empty($dsets[0]['data'])) {
            $max =0;
            $height = 200;
        } else {
            $max = 100; // we are using percent
            $height = 550;
        }
        return [
            'chart' => [
                'zoom' => [
                    'enabled' => true,
                    'type' => 'x',
                    'autoScaleYaxis' => false,
                ],
                'type' => 'bar',
                'height' => $height,
            ],
            'series' => [
                [
                    'name' => 'CT-DASS RAC Activities Performance',
                    'data' => $dsets[0]['data'],
                ],
            ],
            'xaxis' => [
                'categories' => $data['labels'],
                'tickPlacement' => 'on',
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
                        return 'RA: ' + val
                    }
                }
            },
        }
    JS);
    }
}
