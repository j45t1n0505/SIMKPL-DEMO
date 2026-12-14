<?php

namespace App\Observers;

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Models\Vessel;
use App\Models\VesselMovement;
use App\Services\PkkNumberService;
use App\Services\SpbNumberService;
use Illuminate\Validation\ValidationException;

class VesselMovementObserver
{
    public function __construct(
        private readonly SpbNumberService $spbNumbers,
        private readonly PkkNumberService $pkkNumbers,
    ) {}

    public function creating(VesselMovement $movement): void
    {
        $vessel = Vessel::withTrashed()->find($movement->vessel_id);

        if ($vessel !== null) {
            $movement->shipping_agency_id ??= $vessel->shipping_agency_id;
            $movement->captain_name = filled($movement->captain_name)
                ? trim((string) $movement->captain_name)
                : $vessel->master_name;
        }

        if (blank($movement->reference_number)) {
            $movement->reference_number = $this->pkkNumbers->nextForPort((int) $movement->port_id);
        }

        if (blank($movement->spb_number)) {
            $movement->spb_number = $this->spbNumbers->nextForPort((int) $movement->port_id);
        }

        if ($movement->movement_type instanceof MovementType) {
            if ($movement->movement_type === MovementType::Arrival) {
                $movement->destination_port_id ??= $movement->port_id;
            } else {
                $movement->origin_port_id ??= $movement->port_id;
            }
        }

        if ($movement->status instanceof MovementStatus && $movement->status === MovementStatus::Pending) {
            $movement->submitted_at ??= now();
        }

        if ($movement->status instanceof MovementStatus && $movement->status === MovementStatus::Approved) {
            $movement->approved_at ??= now();
            $movement->spb_date ??= now()->toDateString();
        }
    }

    public function saving(VesselMovement $movement): void
    {
        if (filled($movement->voyage_number)) {
            $movement->voyage_number = mb_strtoupper(trim((string) $movement->voyage_number));
        }

        if (filled($movement->captain_name)) {
            $movement->captain_name = trim((string) $movement->captain_name);
        }
    }

    public function deleting(VesselMovement $movement): void
    {
        if ($movement->isForceDeleting()) {
            return;
        }

        if (in_array($movement->status, [MovementStatus::Approved, MovementStatus::Completed], true)) {
            throw ValidationException::withMessages([
                'vessel_movement' => 'Pergerakan yang sudah disetujui atau selesai tidak dapat dihapus. Batalkan terlebih dahulu.',
            ]);
        }
    }
}
