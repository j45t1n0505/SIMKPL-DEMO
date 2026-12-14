<?php

namespace App\Support;

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Models\Port;
use App\Models\ShippingAgency;
use Illuminate\Support\Arr;

final class MovementFilterSummary
{
    /**
     * Build a human-readable summary of the filters that are currently active.
     *
     * @param  array<string, mixed>|null  $filters
     */
    public static function make(?array $filters, ?string $search = null): string
    {
        $parts = [];

        $status = Arr::get($filters ?? [], 'status.value');

        if (filled($status)) {
            $parts[] = 'Status: '.(MovementStatus::tryFrom((string) $status)?->getLabel() ?? (string) $status);
        }

        $type = Arr::get($filters ?? [], 'movement_type.value');

        if (filled($type)) {
            $parts[] = 'Jenis: '.(MovementType::tryFrom((string) $type)?->getLabel() ?? (string) $type);
        }

        $portId = Arr::get($filters ?? [], 'port_id.value');

        if (filled($portId) && ($port = Port::withTrashed()->find($portId))) {
            $parts[] = 'Pelabuhan: '.$port->name;
        }

        $agencyId = Arr::get($filters ?? [], 'shipping_agency_id.value');

        if (filled($agencyId) && ($agency = ShippingAgency::withTrashed()->find($agencyId))) {
            $parts[] = 'Agen: '.$agency->name;
        }

        $from = Arr::get($filters ?? [], 'period.from');
        $until = Arr::get($filters ?? [], 'period.until');

        if (filled($from) || filled($until)) {
            $parts[] = 'Periode: '.($from ?: '…').' s.d. '.($until ?: '…');
        }

        $active = Arr::get($filters ?? [], 'is_active.value');

        if ($active !== null && $active !== '') {
            $parts[] = filter_var($active, FILTER_VALIDATE_BOOLEAN) ? 'Hanya aktif' : 'Hanya nonaktif';
        }

        if (filled($search)) {
            $parts[] = 'Pencarian: "'.$search.'"';
        }

        return $parts === [] ? 'Seluruh data (tanpa filter aktif)' : implode(' • ', $parts);
    }
}
