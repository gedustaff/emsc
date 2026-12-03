<?php

namespace App\Livewire;

use App\Models\Iactivity;
use Filament\Support\RawJs;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class NonSensitiveMaterialsAChart extends ApexChartWidget
{
    use InteractsWithPageFilters;
    /**
     * Chart Id
     *
     * @var string
     */

    protected int | string | array $columnSpan = 'full';

    protected static ?string $chartId = 'nonSensitiveMaterialsAChart';

    /**
     * Widget Title
     *
     * @var string|null
     */
    protected static ?string $heading = 'Non-Sensitive Materials Shortfalls and Surpluses';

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

        $data = Iactivity::getNsmChartWidgetData($zone, $election);
        $dsets = $data['datasets'];

        ray($data);

        // fix chart error bug when data not available
        if (empty($dsets[0]['data'])) {
            $max =0.1;
            $min =-0.1;
            $height = 150;
        } else {
            $max = ceil(max($dsets[0]['data'])*1.1); // add 10% to max num
            $min = ceil(min($dsets[0]['data'])*1.1); // add 10% to min
            $height = 600;
        }

        return [
            'chart' => [
                'type' => 'bar',
                'height' => $height,
                'animations' => [
                    'enabled' => true,
                ],
//                'zoom' => [
//                    'enabled' => true,
//                ],
            ],
            'series' => [
                [
                    'name' => 'Shortfall/Surplus',
                    'data' => $dsets[0]['data'],
                ],
            ],
            'xaxis' => [
                'categories' =>$data['labels'],
                'tickPlacement' => 'on',
                'labels' => [
                    'style' => [
                        'fontFamily' => 'inherit',
//                        'fontSize' => '10px',
                    ],
                ],
            ],
            'yaxis' => [
                'max' => $max,
                'min' => $min,
                'labels' => [
                    'style' => [
                        'fontFamily' => 'inherit',
                    ],
                ],
            ],
            'colors' =>  $dsets[0]['backgroundColor'],
            'legend' => [
                'show' => false,
            ],
            'dataLabels' => [
                'enabled' => true,
                'position' => 'top',
            ],
            'plotOptions' => [
                'bar' => [
                    'distributed' => true,
                    'borderRadius' => 5,
                ],
            ],
        ];
    }
}
