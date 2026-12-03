<?php

namespace App\Livewire;

use App\Models\Iactivity;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Contracts\View\View;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class AccreditationVotingReportProgress extends ApexChartWidget
{
    use InteractsWithPageFilters;
    /**
     * Chart Id
     *
     * @var string
     */
    protected static ?string $chartId = 'accreditationVotingReportProgress';

    /**
     * Widget Title
     *
     * @var string|null
     */
    protected static ?string $heading = 'Continuous Accreditation & Voting Report Progress';

    /**
     * Widget Footer
     *
     * @return string|View
     */
    protected function getFooter(): string|View
    {
        $activity_id = 35;
        $election = $this->filters['election_id'] ?? 0;

        $data = Iactivity::getRatechActivityProgress($election, $activity_id);

        return view('charts.ratech-report-progress-footer', ['data' => $data]);
    }

    /**
     * Chart options (series, labels, types, size, animations...)
     * https://apexcharts.com/docs/options
     *
     * @return array
     */
    protected function getOptions(): array
    {
        $activity_id = 35;
        $election = $this->filters['election_id'] ?? 0;

        $data = Iactivity::getRatechActivityProgress($election, $activity_id);
        if (0!=$data['expected']) {
            $performance = number_format(($data['acted']/$data['expected'])*100, 2) ;
        } else {
            $performance = 0;
        }

        // get color code
        if ($performance < floatval('40')) {
            $bdcolors[] = 'rgb(204, 50, 50)';
        } elseif ($performance >= floatval('40') && $performance < floatval('60')) {
            $bdcolors[] = 'rgb(219, 123, 43)';
        } elseif ($performance >= floatval('60') && $performance < floatval('80')) {
            $bdcolors[] = 'rgb(231, 180, 22)';
        } elseif ($performance >= floatval('80') && $performance < floatval('90')) {
            $bdcolors[] = 'rgb(153, 193, 64)';
        } else {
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
            'series' => [$performance],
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
                ],
            ],
            'stroke' => [
                'dashArray' => 5,
            ],
            'labels' => ['Reported'],
            'colors' => $bdcolors, //['#f59e0b'],
        ];
    }
}
