<?php

namespace App\Support;

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Enums\VesselType;
use App\Models\Berth;
use App\Models\Port;
use App\Models\ShippingAgency;
use App\Models\VesselMovement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

final class VesselMovementQuery
{
    /**
     * @var list<string>
     */
    public const SORTABLE = [
        'created_at',
        'updated_at',
        'reference_number',
        'spb_number',
        'arrival_at',
        'departure_at',
        'berthed_at',
        'actual_departure_at',
        'cargo_tonnage',
        'status',
    ];

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<VesselMovement>
     */
    public function build(array $filters): Builder
    {
        return VesselMovement::query()
            ->with([
                'vessel.shippingAgency',
                'port',
                'originPort',
                'destinationPort',
                'berth',
                'shippingAgency',
                'approvedBy:id,name,job_title',
            ])
            ->withCount('documents')
            ->when(filled($filters['search'] ?? null), function (Builder $query) use ($filters): void {
                $term = trim((string) $filters['search']);

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('reference_number', 'like', "%{$term}%")
                        ->orWhere('spb_number', 'like', "%{$term}%")
                        ->orWhere('voyage_number', 'like', "%{$term}%")
                        ->orWhere('captain_name', 'like', "%{$term}%")
                        ->orWhereHas('vessel', function (Builder $vesselQuery) use ($term): void {
                            $vesselQuery->where('name', 'like', "%{$term}%")
                                ->orWhere('imo_number', 'like', "%{$term}%")
                                ->orWhere('call_sign', 'like', "%{$term}%")
                                ->orWhere('registration_number', 'like', "%{$term}%");
                        });
                });
            })
            ->when(filled($filters['status'] ?? null), function (Builder $query) use ($filters): void {
                $statuses = collect(explode(',', (string) $filters['status']))
                    ->map(fn (string $status): string => trim($status))
                    ->filter()
                    ->all();

                if ($statuses !== [] && ! in_array('all', $statuses, true)) {
                    $query->whereIn('status', $statuses);
                }
            })
            ->when(filled($filters['movement_type'] ?? null), function (Builder $query) use ($filters): void {
                $query->where('movement_type', $filters['movement_type']);
            })
            ->when(filled($filters['port_id'] ?? null), function (Builder $query) use ($filters): void {
                $query->where('port_id', $filters['port_id']);
            })
            ->when(filled($filters['berth_id'] ?? null), function (Builder $query) use ($filters): void {
                $query->where('berth_id', $filters['berth_id']);
            })
            ->when(filled($filters['shipping_agency_id'] ?? null), function (Builder $query) use ($filters): void {
                $query->where('shipping_agency_id', $filters['shipping_agency_id']);
            })
            ->when(filled($filters['vessel_type'] ?? null), function (Builder $query) use ($filters): void {
                $query->whereHas('vessel', fn (Builder $vesselQuery) => $vesselQuery->where('type', $filters['vessel_type']));
            })
            ->when(filled($filters['traffic'] ?? null), function (Builder $query) use ($filters): void {
                $this->applyTrafficFilter($query, (string) $filters['traffic']);
            })
            ->when(filled($filters['eta_from'] ?? null), fn (Builder $query) => $query->whereDate('arrival_at', '>=', $filters['eta_from']))
            ->when(filled($filters['eta_to'] ?? null), fn (Builder $query) => $query->whereDate('arrival_at', '<=', $filters['eta_to']))
            ->when(filled($filters['etd_from'] ?? null), fn (Builder $query) => $query->whereDate('departure_at', '>=', $filters['etd_from']))
            ->when(filled($filters['etd_to'] ?? null), fn (Builder $query) => $query->whereDate('departure_at', '<=', $filters['etd_to']))
            ->when(filled($filters['atd_from'] ?? null), fn (Builder $query) => $query->whereDate('actual_departure_at', '>=', $filters['atd_from']))
            ->when(filled($filters['atd_to'] ?? null), fn (Builder $query) => $query->whereDate('actual_departure_at', '<=', $filters['atd_to']))
            ->when(filled($filters['date_from'] ?? null), function (Builder $query) use ($filters): void {
                $query->where(function (Builder $query) use ($filters): void {
                    $query->whereDate('arrival_at', '>=', $filters['date_from'])
                        ->orWhereDate('departure_at', '>=', $filters['date_from'])
                        ->orWhereDate('berthed_at', '>=', $filters['date_from']);
                });
            })
            ->when(filled($filters['date_to'] ?? null), function (Builder $query) use ($filters): void {
                $query->where(function (Builder $query) use ($filters): void {
                    $query->whereDate('arrival_at', '<=', $filters['date_to'])
                        ->orWhereDate('departure_at', '<=', $filters['date_to'])
                        ->orWhereDate('berthed_at', '<=', $filters['date_to']);
                });
            })
            ->orderBy(
                in_array($filters['sort_by'] ?? null, self::SORTABLE, true) ? $filters['sort_by'] : 'created_at',
                ($filters['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc',
            );
    }

    private function applyTrafficFilter(Builder $query, string $traffic): void
    {
        match ($traffic) {
            'scheduled' => $query
                ->where('movement_type', MovementType::Arrival->value)
                ->whereIn('status', [
                    MovementStatus::Draft->value,
                    MovementStatus::Pending->value,
                    MovementStatus::Approved->value,
                ])
                ->whereNull('actual_arrival_at')
                ->where('arrival_at', '>=', now()->startOfDay()),
            'berthed', 'live' => $query
                ->where('status', MovementStatus::Approved->value)
                ->whereNotNull('berthed_at')
                ->whereNull('actual_departure_at'),
            'ready_departure' => $query
                ->where('status', MovementStatus::Approved->value)
                ->whereNull('actual_departure_at')
                ->where(function (Builder $query): void {
                    $query->whereNotNull('berthed_at')->orWhereNotNull('actual_arrival_at');
                })
                ->whereNotNull('departure_at')
                ->where('departure_at', '<=', now()->addDay()),
            'departed' => $query
                ->where(function (Builder $query): void {
                    $query->whereNotNull('actual_departure_at')
                        ->orWhere('status', MovementStatus::Completed->value);
                }),
            default => $query,
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public static function summary(array $filters): string
    {
        $parts = [];

        if (filled($filters['status'] ?? null) && $filters['status'] !== 'all') {
            $labels = collect(explode(',', (string) $filters['status']))
                ->map(fn (string $status): ?string => MovementStatus::tryFrom(trim($status))?->getLabel())
                ->filter()
                ->all();

            if ($labels !== []) {
                $parts[] = 'Status: '.implode(', ', $labels);
            }
        }

        if (filled($filters['movement_type'] ?? null)) {
            $parts[] = 'Jenis: '.(MovementType::tryFrom((string) $filters['movement_type'])?->getLabel() ?? $filters['movement_type']);
        }

        if (filled($filters['vessel_type'] ?? null)) {
            $parts[] = 'Tipe Kapal: '.(VesselType::tryFrom((string) $filters['vessel_type'])?->getLabel() ?? $filters['vessel_type']);
        }

        if (filled($filters['port_id'] ?? null) && ($port = Port::withTrashed()->find($filters['port_id']))) {
            $parts[] = 'Pelabuhan: '.$port->name;
        }

        if (filled($filters['berth_id'] ?? null) && ($berth = Berth::withTrashed()->find($filters['berth_id']))) {
            $parts[] = 'Dermaga: '.$berth->name;
        }

        if (filled($filters['shipping_agency_id'] ?? null) && ($agency = ShippingAgency::withTrashed()->find($filters['shipping_agency_id']))) {
            $parts[] = 'Agen: '.$agency->name;
        }

        if (filled($filters['traffic'] ?? null)) {
            $parts[] = 'Trafik: '.match ($filters['traffic']) {
                'scheduled' => 'Jadwal Masuk',
                'berthed', 'live' => 'Sedang Sandar',
                'ready_departure' => 'Siap Berangkat',
                'departed' => 'Telah Berangkat',
                default => (string) $filters['traffic'],
            };
        }

        if (filled($filters['date_from'] ?? null) || filled($filters['date_to'] ?? null)) {
            $from = filled($filters['date_from'] ?? null) ? Carbon::parse($filters['date_from'])->format('d/m/Y') : '…';
            $until = filled($filters['date_to'] ?? null) ? Carbon::parse($filters['date_to'])->format('d/m/Y') : '…';
            $parts[] = "Periode: {$from} s.d. {$until}";
        }

        if (filled($filters['eta_from'] ?? null) || filled($filters['eta_to'] ?? null)) {
            $from = filled($filters['eta_from'] ?? null) ? Carbon::parse($filters['eta_from'])->format('d/m/Y') : '…';
            $until = filled($filters['eta_to'] ?? null) ? Carbon::parse($filters['eta_to'])->format('d/m/Y') : '…';
            $parts[] = "ETA: {$from} s.d. {$until}";
        }

        if (filled($filters['atd_from'] ?? null) || filled($filters['atd_to'] ?? null)) {
            $from = filled($filters['atd_from'] ?? null) ? Carbon::parse($filters['atd_from'])->format('d/m/Y') : '…';
            $until = filled($filters['atd_to'] ?? null) ? Carbon::parse($filters['atd_to'])->format('d/m/Y') : '…';
            $parts[] = "ATD: {$from} s.d. {$until}";
        }

        if (filled($filters['search'] ?? null)) {
            $parts[] = 'Pencarian: "'.$filters['search'].'"';
        }

        return $parts === [] ? 'Seluruh data (tanpa filter aktif)' : implode(' • ', $parts);
    }
}
