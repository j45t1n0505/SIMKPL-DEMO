<?php

namespace App\Observers;

use App\Models\Vessel;
use Illuminate\Validation\ValidationException;

class VesselObserver
{
    public function saving(Vessel $vessel): void
    {
        $vessel->name = trim((string) $vessel->name);
        $vessel->flag = trim((string) $vessel->flag);
        $vessel->call_sign = filled($vessel->call_sign) ? mb_strtoupper(trim((string) $vessel->call_sign)) : null;
        $vessel->imo_number = filled($vessel->imo_number) ? trim((string) $vessel->imo_number) : null;
        $vessel->mmsi = filled($vessel->mmsi) ? trim((string) $vessel->mmsi) : null;
    }

    public function deleting(Vessel $vessel): void
    {
        if ($vessel->movements()->withTrashed()->exists()) {
            throw ValidationException::withMessages([
                'vessel' => 'Kapal masih memiliki riwayat pergerakan dan tidak dapat dihapus.',
            ]);
        }

        if ($vessel->documents()->withTrashed()->exists()) {
            throw ValidationException::withMessages([
                'vessel' => 'Kapal masih memiliki dokumen dan tidak dapat dihapus.',
            ]);
        }
    }
}
