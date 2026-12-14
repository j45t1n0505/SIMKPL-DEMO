<?php

namespace App\Observers;

use App\Models\Port;
use Illuminate\Validation\ValidationException;

class PortObserver
{
    public function saving(Port $port): void
    {
        $port->code = mb_strtoupper(trim((string) $port->code));
        $port->name = trim((string) $port->name);
        $port->city = trim((string) $port->city);
        $port->province = trim((string) $port->province);
        $port->email = filled($port->email) ? mb_strtolower(trim((string) $port->email)) : null;
    }

    public function deleting(Port $port): void
    {
        if ($port->berths()->withTrashed()->exists()) {
            throw ValidationException::withMessages([
                'port' => 'Pelabuhan masih memiliki data dermaga. Hapus atau pindahkan dermaga terlebih dahulu.',
            ]);
        }
    }
}
