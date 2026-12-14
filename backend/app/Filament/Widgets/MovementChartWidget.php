<?php

namespace App\Filament\Widgets;

use App\Enums\MovementType;
use App\Models\VesselMovement;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class MovementChartWidget extends ChartWidget
{
    protected ?string $heading = 'Tren Pergerakan Kapal';

    protected ?string $description = 'Kedatangan dan keberangkatan enam bulan terakhir.';

    protected ?string $pollingInterval = '60s';

    protected int|string|array $columnSpan = 1;

    protected ?string $maxHeight = '280px';

    protected function getData(): array
    {
        $months = collect(range(5, 0))->map(fn (int $offset): Carbon => now()->startOfMonth()->subMonths($offset));
        $labels = $months->map(fn (Carbon $month): string => $month->translatedFormat('M Y'))->all();

        $arrivals = $months->map(fn (Carbon $month): int => VesselMovement::query()
            ->where('movement_type', MovementType::Arrival)
            ->whereBetween('arrival_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
            ->count())->all();

        $departures = $months->map(fn (Carbon $month): int => VesselMovement::query()
            ->where('movement_type', MovementType::Departure)
            ->whereBetween('departure_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
            ->count())->all();

        return [
            'datasets' => [
                [
                    'label' => 'Kedatangan',
                    'data' => $arrivals,
                    'borderColor' => '#22c55e',
                    'backgroundColor' => 'rgba(34, 197, 94, 0.15)',
                    'fill' => true,
                    'tension' => 0.35,
                    'pointBackgroundColor' => '#22c55e',
                ],
                [
                    'label' => 'Keberangkatan',
                    'data' => $departures,
                    'borderColor' => '#0ea5e9',
                    'backgroundColor' => 'rgba(14, 165, 233, 0.12)',
                    'fill' => true,
                    'tension' => 0.35,
                    'pointBackgroundColor' => '#0ea5e9',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'bottom',
                    'labels' => ['usePointStyle' => true, 'boxWidth' => 8],
                ],
            ],
            'scales' => [
                'x' => ['grid' => ['display' => false]],
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => ['precision' => 0],
                    'grid' => ['color' => 'rgba(148, 163, 184, 0.12)'],
                ],
            ],
            'maintainAspectRatio' => false,
        ];
    }
}
