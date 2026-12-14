<?php

namespace App\Services;

use App\Models\Port;
use App\Models\VesselMovement;

class PkkNumberService
{
    /**
     * Generate the next unique PKK (Pemberitahuan Kedatangan Kapal) number
     * for a port and year.
     */
    public function next(string $portCode, ?int $year = null): string
    {
        $year ??= (int) now()->year;
        $portCode = strtoupper(trim($portCode)) ?: 'PLB';
        $prefix = "PKK/{$portCode}/{$year}/";

        $lastNumber = VesselMovement::withTrashed()
            ->where('reference_number', 'like', $prefix.'%')
            ->orderByDesc('reference_number')
            ->value('reference_number');

        $sequence = 1;

        if (is_string($lastNumber) && preg_match('/(\d+)$/', $lastNumber, $matches) === 1) {
            $sequence = ((int) $matches[1]) + 1;
        }

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    public function nextForPort(int $portId, ?int $year = null): string
    {
        $code = Port::withTrashed()->whereKey($portId)->value('code') ?? 'PLB';

        return $this->next((string) $code, $year);
    }
}
