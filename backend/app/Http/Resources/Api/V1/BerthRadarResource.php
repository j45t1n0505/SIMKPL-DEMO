<?php

namespace App\Http\Resources\Api\V1;

use App\Enums\BerthType;
use App\Enums\MovementStatus;
use App\Enums\VesselType;
use App\Models\Berth;
use App\Models\VesselMovement;
use App\Support\VoyageTelemetry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * @mixin Berth
 */
class BerthRadarResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $type = BerthType::tryFrom((string) $this->type);
        $movement = $this->relationLoaded('currentMovement') ? $this->currentMovement : null;
        $vessel = $movement?->vessel;
        $loa = $vessel?->length_overall !== null ? (float) $vessel->length_overall : null;
        $length = $this->length_m !== null ? (float) $this->length_m : null;
        $occupancy = $length !== null && $length > 0 && $loa !== null
            ? round(min(140, ($loa / $length) * 100), 1)
            : null;
        $vesselType = $vessel !== null ? VesselType::tryFrom((string) $vessel->type) : null;
        $status = $movement?->status instanceof MovementStatus
            ? $movement->status
            : ($movement !== null ? MovementStatus::tryFrom((string) $movement->status) : null);
        $phase = $movement !== null ? VoyageTelemetry::phase($movement) : null;
        $availability = ! $this->is_active ? 'maintenance' : ($movement !== null ? 'occupied' : 'available');

        return [
            'id' => $this->id,
            'port_id' => $this->port_id,
            'port' => $this->whenLoaded('port', fn () => $this->port === null ? null : new PortResource($this->port)),
            'code' => $this->code,
            'name' => $this->name,
            'display_name' => $this->display_name,
            'type' => $this->type,
            'type_label' => $type?->getLabel() ?? ucfirst((string) $this->type),
            'length_m' => $length,
            'depth_m' => $this->depth_m !== null ? (float) $this->depth_m : null,
            'capacity_gt' => $this->capacity_gt,
            'is_active' => (bool) $this->is_active,
            'availability_status' => $availability,
            'availability_label' => match ($availability) {
                'occupied' => 'Occupied',
                'maintenance' => 'Maintenance',
                default => 'Available',
            },
            'occupancy_percent' => $availability === 'occupied' ? $occupancy : 0.0,
            'is_over_capacity' => $occupancy !== null && $occupancy > 100,
            'vessel' => $vessel === null ? null : [
                'id' => $vessel->id,
                'name' => $vessel->name,
                'imo_number' => $vessel->imo_number,
                'call_sign' => $vessel->call_sign,
                'flag' => $vessel->flag,
                'type' => $vessel->type,
                'type_label' => $vesselType?->getLabel() ?? ucfirst((string) $vessel->type),
                'length_overall' => $loa,
                'gross_tonnage' => $vessel->gross_tonnage !== null ? (float) $vessel->gross_tonnage : null,
                'shipping_agency_name' => $vessel->relationLoaded('shippingAgency')
                    ? $vessel->shippingAgency?->name
                    : null,
            ],
            'movement' => $movement === null ? null : [
                'id' => $movement->id,
                'reference_number' => $movement->reference_number,
                'spb_number' => $movement->spb_number,
                'spb_date' => $movement->spb_date?->toDateString(),
                'movement_type' => $movement->movement_type?->value,
                'status' => $status?->value,
                'status_label' => $status?->getLabel(),
                'voyage_phase' => $phase['phase'],
                'voyage_phase_label' => $phase['label'],
                'voyage_phase_tone' => $phase['tone'],
                'voyage_progress' => $phase['progress'],
                'route_label' => $movement->route_label,
                'eta' => $movement->eta?->toIso8601String(),
                'ata' => $movement->ata?->toIso8601String(),
                'atb' => $movement->atb?->toIso8601String(),
                'etd' => $movement->etd?->toIso8601String(),
                'atd' => $movement->atd?->toIso8601String(),
                'berthed_at' => $movement->berthed_at?->toIso8601String(),
                'departure_at' => $movement->departure_at?->toIso8601String(),
                'berth_minutes' => $this->berthMinutes($movement),
                'purpose' => $movement->purpose,
                'cargo_description' => $movement->cargo_description,
                'cargo_tonnage' => $movement->cargo_tonnage !== null ? (float) $movement->cargo_tonnage : null,
                'crew_count' => (int) $movement->crew_count,
                'passenger_count' => (int) $movement->passenger_count,
            ],
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    private function berthMinutes(VesselMovement $movement): ?int
    {
        if ($movement->berthed_at === null) {
            return null;
        }

        $end = $movement->actual_departure_at ?? Carbon::now();

        return max(0, (int) $movement->berthed_at->diffInMinutes($end, false));
    }
}
