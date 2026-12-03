<?php

namespace App\Livewire;

use App\Models\Iactivity;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class NonSensitiveMaterialsTopShortfallsAChart extends ApexChartWidget
{
    use InteractsWithPageFilters;
    /**
     * Chart Id
     *
     * @var string
     */
    protected static ?string $chartId = 'nonSensitiveMaterialsTopShortfallsAChart';

    /**
     * Widget Title
     *
     * @var string|null
     */
    protected static ?string $heading = 'Non-Sensitive Materials Top Shortfalls';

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
        $top_quantity = 10;

        $data = Iactivity::getNsmChartWidgetData($zone, $election);
        $dsets = $data['datasets'][0]['data'];
        $labels = $data['labels'];

        // get all shortfall qty
        $shortfalls = [];

        foreach ($dsets as $key => $dset) {
            if ($dset < 0) {
                // get label of element
                $label = $labels[$key];
                $shortfalls[$label] = $dset;
            }
        }

        // sort and select the first top quantity, convert values to +ve (abs)
        asort($shortfalls);
        $data = array_map('abs', array_slice($shortfalls, 0, $top_quantity));
        $labels = array_keys($data);
        $data = array_values($data);

        return [
            'chart' => [
                'type' => 'bar',
                'height' => 300,
                'toolbar' => [
                    'show' => true,
                ],
            ],
            'legend' => [
                'show' => false,
//                'position' => 'bottom',
            ],
            'subtitle' => [
                'text' => "(Top $top_quantity by outstanding quantities)",
                'align' => 'left',
                'floating' => false,
            ],
            'series' => [
                [
                    'name' => 'Shortfall',
                    'data' => $data,
                ],
            ],
            'xaxis' => [
                'categories' => $labels,
                'labels' => [
                    'style' => [
                        'fontFamily' => 'inherit',
                    ],
                ],
            ],
            'yaxis' => [
                'labels' => [
                    'style' => [
                        'fontFamily' => 'inherit',
                    ],
                ],
            ],
            'colors' => [
                'rgba(255, 99, 132, 1.0)',
                'rgba(255, 159, 64, 0.8)',
                'rgba(255, 205, 86, 0.8)',
                'rgba(75, 192, 192, 0.8)',
                'rgba(54, 162, 235, 0.8)',
                'rgba(153, 102, 255, 0.8)'
            ],
            'plotOptions' => [
                'bar' => [
                    'borderRadius' => 5,
                    'horizontal' => true,
                    'distributed' => true,
                ],
            ],
        ];
    }
}
