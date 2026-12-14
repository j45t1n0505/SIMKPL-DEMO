<?php

namespace App\Services;

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Models\User;
use App\Models\Vessel;
use App\Models\VesselMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VesselMovementService
{
    public function __construct(private readonly SpbNumberService $spbNumbers) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): VesselMovement
    {
        return DB::transaction(function () use ($data): VesselMovement {
            $data = $this->normalize($data);
            $data['shipping_agency_id'] ??= Vessel::whereKey($data['vessel_id'])->value('shipping_agency_id');
            $data['spb_number'] ??= $this->spbNumbers->nextForPort((int) $data['port_id']);
            $data['status'] ??= MovementStatus::Draft->value;

            return VesselMovement::create($data);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(VesselMovement $movement, array $data): VesselMovement
    {
        return DB::transaction(function () use ($movement, $data): VesselMovement {
            $movement->update($this->normalize($data));

            return $movement->refresh();
        });
    }

    public function submit(VesselMovement $movement): VesselMovement
    {
        if (! in_array($movement->status, [MovementStatus::Draft, MovementStatus::Rejected], true)) {
            throw ValidationException::withMessages([
                'status' => 'Hanya pergerakan berstatus draft atau ditolak yang dapat diajukan.',
            ]);
        }

        $movement->update([
            'status' => MovementStatus::Pending,
            'submitted_at' => now(),
            'rejection_reason' => null,
        ]);

        return $movement->refresh();
    }

    public function approve(VesselMovement $movement, User $approver): VesselMovement
    {
        return DB::transaction(function () use ($movement, $approver): VesselMovement {
            $movement->refresh();

            if (! $movement->canBeApproved()) {
                throw ValidationException::withMessages([
                    'status' => 'Pergerakan ini tidak dapat disetujui pada status saat ini.',
                ]);
            }

            $updates = [
                'status' => MovementStatus::Approved,
                'approved_by' => $approver->getKey(),
                'approved_at' => now(),
                'submitted_at' => $movement->submitted_at ?? now(),
                'rejection_reason' => null,
            ];

            if (blank($movement->spb_number)) {
                $updates['spb_number'] = $this->spbNumbers->nextForPort($movement->port_id);
            }

            if (blank($movement->spb_date)) {
                $updates['spb_date'] = now()->toDateString();
            }

            $movement->update($updates);

            return $movement->refresh();
        });
    }

    public function reject(VesselMovement $movement, User $reviewer, string $reason): VesselMovement
    {
        return DB::transaction(function () use ($movement, $reviewer, $reason): VesselMovement {
            $movement->refresh();

            if (! $movement->status->canBeRejected()) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan yang menunggu persetujuan yang dapat ditolak.',
                ]);
            }

            if (trim($reason) === '') {
                throw ValidationException::withMessages([
                    'rejection_reason' => 'Alasan penolakan wajib diisi.',
                ]);
            }

            $movement->update([
                'status' => MovementStatus::Rejected,
                'approved_by' => $reviewer->getKey(),
                'approved_at' => now(),
                'rejection_reason' => trim($reason),
            ]);

            return $movement->refresh();
        });
    }

    public function complete(VesselMovement $movement): VesselMovement
    {
        if ($movement->status !== MovementStatus::Approved) {
            throw ValidationException::withMessages([
                'status' => 'Hanya pergerakan yang telah disetujui yang dapat diselesaikan.',
            ]);
        }

        $movement->update(['status' => MovementStatus::Completed]);

        return $movement->refresh();
    }

    public function cancel(VesselMovement $movement, ?string $reason = null): VesselMovement
    {
        if (in_array($movement->status, [MovementStatus::Completed, MovementStatus::Cancelled], true)) {
            throw ValidationException::withMessages([
                'status' => 'Pergerakan yang selesai atau dibatalkan tidak dapat dibatalkan kembali.',
            ]);
        }

        $movement->update([
            'status' => MovementStatus::Cancelled,
            'rejection_reason' => $reason ? trim($reason) : $movement->rejection_reason,
        ]);

        return $movement->refresh();
    }

    public function delete(VesselMovement $movement): void
    {
        DB::transaction(fn () => $movement->delete());
    }

    public function restore(VesselMovement $movement): void
    {
        DB::transaction(fn () => $movement->restore());
    }

    public function forceDelete(VesselMovement $movement): void
    {
        DB::transaction(fn () => $movement->forceDelete());
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        if (isset($data['movement_type']) && $data['movement_type'] instanceof MovementType) {
            $data['movement_type'] = $data['movement_type']->value;
        }

        if (isset($data['status']) && $data['status'] instanceof MovementStatus) {
            $data['status'] = $data['status']->value;
        }

        if (isset($data['voyage_number'])) {
            $data['voyage_number'] = mb_strtoupper(trim((string) $data['voyage_number'])) ?: null;
        }

        if (array_key_exists('shipping_agency_id', $data) && blank($data['shipping_agency_id']) && isset($data['vessel_id'])) {
            $data['shipping_agency_id'] = Vessel::whereKey($data['vessel_id'])->value('shipping_agency_id');
        }

        return $data;
    }
}
