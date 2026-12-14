<?php

namespace App\Http\Resources\Api\V1;

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Models\VesselMovement;
use App\Support\VoyageTelemetry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;

/**
 * @mixin VesselMovement
 */
class VesselMovementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $type = $this->movement_type instanceof MovementType
            ? $this->movement_type
            : MovementType::tryFrom((string) $this->movement_type);

        $status = $this->status instanceof MovementStatus
            ? $this->status
            : MovementStatus::tryFrom((string) $this->status);

        $statusValue = $status?->value ?? (string) $this->status;
        $isBerthed = $status === MovementStatus::Approved
            && $this->berthed_at !== null
            && $this->actual_departure_at === null;
        $phase = VoyageTelemetry::phase($this->resource);
        $quickAction = VoyageTelemetry::quickAction(
            $this->resource,
            Gate::allows('update', $this->resource),
            Gate::allows('approve', $this->resource),
        );

        return [
            'id' => $this->id,
            'reference_number' => $this->reference_number,
            'spb_number' => $this->spb_number,
            'spb_date' => $this->spb_date?->toDateString(),
            'movement_type' => $type?->value,
            'movement_type_label' => $type?->getLabel() ?? '-',
            'status' => $statusValue,
            'status_label' => $status?->getLabel() ?? ucfirst($statusValue),
            'status_color' => $status?->getColor() ?? 'gray',
            'voyage_phase' => $phase['phase'],
            'voyage_phase_label' => $phase['label'],
            'voyage_phase_caption' => $phase['caption'],
            'voyage_phase_tone' => $phase['tone'],
            'voyage_progress' => $phase['progress'],
            'voyage_number' => $this->voyage_number,
            'captain_name' => $this->captain_name,
            'eta' => $this->eta?->toIso8601String(),
            'ata' => $this->ata?->toIso8601String(),
            'atb' => $this->atb?->toIso8601String(),
            'etd' => $this->etd?->toIso8601String(),
            'atd' => $this->atd?->toIso8601String(),
            'arrival_at' => $this->arrival_at?->toIso8601String(),
            'departure_at' => $this->departure_at?->toIso8601String(),
            'actual_arrival_at' => $this->actual_arrival_at?->toIso8601String(),
            'berthed_at' => $this->berthed_at?->toIso8601String(),
            'actual_departure_at' => $this->actual_departure_at?->toIso8601String(),
            'schedule' => $this->schedule,
            'route_label' => $this->route_label,
            'crew_count' => (int) $this->crew_count,
            'passenger_count' => (int) $this->passenger_count,
            'cargo_description' => $this->cargo_description,
            'cargo_tonnage' => $this->cargo_tonnage !== null ? (float) $this->cargo_tonnage : null,
            'tonnage' => $this->tonnage,
            'tonnage_unit' => 'ton',
            'purpose' => $this->purpose,
            'notes' => $this->notes,
            'rejection_reason' => $this->rejection_reason,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'approved_at' => $this->approved_at?->toIso8601String(),
            'duration_at_berth' => $this->duration_at_berth,
            'duration_at_berth_label' => $this->duration_at_berth !== null
                ? number_format($this->duration_at_berth, 2, ',', '.').' jam'
                : null,
            'is_berthed' => $isBerthed,
            'is_pending' => $status === MovementStatus::Pending,
            'is_approved' => in_array($status, [MovementStatus::Approved, MovementStatus::Completed], true),
            'vessel' => $this->whenLoaded('vessel', fn () => new VesselResource($this->vessel)),
            'shipping_agency' => $this->whenLoaded('shippingAgency', fn () => $this->shippingAgency === null
                ? null
                : new ShippingAgencyResource($this->shippingAgency)),
            'port' => $this->whenLoaded('port', fn () => $this->port === null ? null : new PortResource($this->port)),
            'origin_port' => $this->whenLoaded('originPort', fn () => $this->originPort === null ? null : new PortResource($this->originPort)),
            'destination_port' => $this->whenLoaded('destinationPort', fn () => $this->destinationPort === null ? null : new PortResource($this->destinationPort)),
            'berth' => $this->whenLoaded('berth', fn () => $this->berth === null ? null : new BerthResource($this->berth)),
            'approved_by' => $this->whenLoaded('approvedBy', fn () => $this->approvedBy === null ? null : [
                'id' => $this->approvedBy->id,
                'name' => $this->approvedBy->name,
                'job_title' => $this->approvedBy->job_title,
            ]),
            'documents_count' => $this->whenCounted('documents'),
            'documents' => $this->whenLoaded('documents', fn () => VesselDocumentResource::collection($this->documents)->resolve()),
            'timeline' => $this->timeline(),
            'quick_action' => $quickAction,
            'can' => [
                'update' => Gate::allows('update', $this->resource),
                'delete' => Gate::allows('delete', $this->resource),
                'approve' => Gate::allows('approve', $this->resource),
                'reject' => Gate::allows('reject', $this->resource),
                'quick_status' => $quickAction !== null,
            ],
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function timeline(): array
    {
        return [
            [
                'key' => 'eta',
                'label' => 'ETA',
                'caption' => 'Rencana Tiba',
                'time' => $this->eta?->toIso8601String(),
                'kind' => 'planned',
                'is_recorded' => $this->eta !== null,
            ],
            [
                'key' => 'ata',
                'label' => 'ATA',
                'caption' => 'Tiba Aktual',
                'time' => $this->ata?->toIso8601String(),
                'kind' => 'actual',
                'is_recorded' => $this->ata !== null,
            ],
            [
                'key' => 'atb',
                'label' => 'ATB',
                'caption' => 'Waktu Tambat',
                'time' => $this->atb?->toIso8601String(),
                'kind' => 'actual',
                'is_recorded' => $this->atb !== null,
            ],
            [
                'key' => 'etd',
                'label' => 'ETD',
                'caption' => 'Rencana Berangkat',
                'time' => $this->etd?->toIso8601String(),
                'kind' => 'planned',
                'is_recorded' => $this->etd !== null,
            ],
            [
                'key' => 'atd',
                'label' => 'ATD',
                'caption' => 'Berangkat Aktual',
                'time' => $this->atd?->toIso8601String(),
                'kind' => 'actual',
                'is_recorded' => $this->atd !== null,
            ],
        ];
    }
}
