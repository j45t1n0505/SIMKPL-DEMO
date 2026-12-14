<?php

namespace App\Filament\Widgets;

use App\Enums\MovementStatus;
use App\Models\VesselMovement;
use Filament\Widgets\ChartWidget;

class MovementStatusChart extends ChartWidget
{
    protected ?string $heading = 'Distribusi Status SPB';

    protected ?string $description = 'Komposisi seluruh pengajuan Surat Persetujuan Berlayar.';

    protected ?string $pollingInterval = '60s';

    protected int|string|array $columnSpan = 1;

    protected ?string $maxHeight = '280px';

    protected function getData(): array
    {
        $statuses = [
            MovementStatus::Draft,
            MovementStatus::Pending,
            MovementStatus::Approved,
            MovementStatus::Rejected,
            MovementStatus::Completed,
            MovementStatus::Cancelled,
        ];

        $colors = [
            '#94a3b8',
            '#f59e0b',
            '#0ea5e9',
            '#ef4444',
            '#22c55e',
            '#64748b',
        ];

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah SPB',
                    'data' => array_map(
                        fn (MovementStatus $status): int => VesselMovement::query()->where('status', $status)->count(),
                        $statuses,
                    ),
                    'backgroundColor' => $colors,
                    'borderColor' => '#0f172a',
                    'borderWidth' => 2,
                    'hoverOffset' => 8,
                ],
            ],
            'labels' => array_map(fn (MovementStatus $status): string => $status->getLabel(), $statuses),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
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
            'cutout' => '65%',
            'maintainAspectRatio' => false,
        ];
    }
}
