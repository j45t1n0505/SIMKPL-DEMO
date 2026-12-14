<?php

namespace App\Filament\Portal\Widgets;

use App\Enums\MovementType;
use App\Models\VesselMovement;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class PortalMovementChart extends ChartWidget
{
    protected ?string $heading = 'Tren Kunjungan Kapal';

    protected ?string $description = 'Kedatangan dan keberangkatan enam bulan terakhir.';

    protected ?string $pollingInterval = '60s';

    protected int|string|array $columnSpan = 2;

    protected ?string $maxHeight = '300px';

    protected function getData(): array
    {
        $months = collect(range(5, 0))->map(fn (int $offset): Carbon => now()->startOfMonth()->subMonths($offset));

        return [
            'datasets' => [
                [
                    'label' => 'Kedatangan',
                    'data' => $months->map(fn (Carbon $month): int => VesselMovement::query()
                        ->where('movement_type', MovementType::Arrival)
                        ->whereBetween('arrival_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
                        ->count())->all(),
                    'backgroundColor' => '#0ea5e9',
                    'borderRadius' => 6,
                ],
                [
                    'label' => 'Keberangkatan',
                    'data' => $months->map(fn (Carbon $month): int => VesselMovement::query()
                        ->where('movement_type', MovementType::Departure)
                        ->whereBetween('departure_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
                        ->count())->all(),
                    'backgroundColor' => '#22c55e',
                    'borderRadius' => 6,
                ],
            ],
            'labels' => $months->map(fn (Carbon $month): string => $month->translatedFormat('M Y'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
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
                    'grid' => ['color' => 'rgba(148, 163, 184, 0.15)'],
                ],
            ],
            'maintainAspectRatio' => false,
        ];
    }
}
