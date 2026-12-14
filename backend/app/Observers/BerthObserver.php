<?php

namespace App\Observers;

use App\Models\Berth;
use Illuminate\Validation\ValidationException;

class BerthObserver
{
    public function saving(Berth $berth): void
    {
        $berth->code = mb_strtoupper(trim((string) $berth->code));
        $berth->name = trim((string) $berth->name);
    }

    public function deleting(Berth $berth): void
    {
        if ($berth->movements()->withTrashed()->exists()) {
            throw ValidationException::withMessages([
                'berth' => 'Dermaga masih digunakan oleh data pergerakan kapal dan tidak dapat dihapus.',
            ]);
        }
    }
}
