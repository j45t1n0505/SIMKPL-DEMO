<?php

namespace App\Services;

use App\Models\Port;
use App\Models\VesselMovement;

class SpbNumberService
{
    /**
     * Generate the next unique SPB number for a port and year.
     */
    public function next(string $portCode, ?int $year = null): string
    {
        $year ??= (int) now()->year;
        $portCode = strtoupper(trim($portCode)) ?: 'PLB';
        $prefix = "SPB/{$portCode}/{$year}/";

        $lastNumber = VesselMovement::withTrashed()
            ->where('spb_number', 'like', $prefix.'%')
            ->orderByDesc('spb_number')
            ->value('spb_number');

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
