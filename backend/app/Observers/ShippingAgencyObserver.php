<?php

namespace App\Observers;

use App\Models\ShippingAgency;
use Illuminate\Validation\ValidationException;

class ShippingAgencyObserver
{
    public function saving(ShippingAgency $agency): void
    {
        $agency->code = mb_strtoupper(trim((string) $agency->code));
        $agency->name = trim((string) $agency->name);
        $agency->email = filled($agency->email) ? mb_strtolower(trim((string) $agency->email)) : null;
    }

    public function deleting(ShippingAgency $agency): void
    {
        if ($agency->vessels()->withTrashed()->exists()) {
            throw ValidationException::withMessages([
                'shipping_agency' => 'Agen pelayaran masih memiliki kapal terdaftar dan tidak dapat dihapus.',
            ]);
        }
    }
}
