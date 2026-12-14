<?php

namespace App\Http\Requests\Api\V1\Concerns;

use App\Models\Berth;
use App\Models\VesselMovement;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

trait ValidatesVesselMovement
{
    protected function normalizeMovementInput(): void
    {
        $data = $this->all();

        foreach ([
            'berth_id',
            'shipping_agency_id',
            'origin_port_id',
            'destination_port_id',
            'spb_date',
            'voyage_number',
            'captain_name',
            'arrival_at',
            'departure_at',
            'actual_arrival_at',
            'berthed_at',
            'actual_departure_at',
            'crew_count',
            'passenger_count',
            'cargo_description',
            'cargo_tonnage',
            'purpose',
            'notes',
        ] as $key) {
            if (array_key_exists($key, $data) && $data[$key] === '') {
                $data[$key] = null;
            }
        }

        if (! empty($data['voyage_number'])) {
            $data['voyage_number'] = mb_strtoupper(trim((string) $data['voyage_number']));
        }

        if (! empty($data['captain_name'])) {
            $data['captain_name'] = trim((string) $data['captain_name']);
        }

        $this->replace($data);
    }

    protected function validateMovementIntegrity(Validator $validator): void
    {
        if ($validator->errors()->isNotEmpty()) {
            return;
        }

        $movement = $this->route('vesselMovement');
        $movement = $movement instanceof VesselMovement ? $movement : null;

        $portId = $this->has('port_id') ? $this->input('port_id') : $movement?->port_id;
        $berthId = $this->has('berth_id') ? $this->input('berth_id') : $movement?->berth_id;

        if (filled($portId) && filled($berthId)) {
            $berthIsValid = Berth::query()
                ->whereKey($berthId)
                ->where('port_id', $portId)
                ->whereNull('deleted_at')
                ->exists();

            if (! $berthIsValid) {
                $validator->errors()->add('berth_id', 'Dermaga yang dipilih tidak berada di pelabuhan singgah.');
            }
        }

        $originId = $this->has('origin_port_id') ? $this->input('origin_port_id') : $movement?->origin_port_id;
        $destinationId = $this->has('destination_port_id') ? $this->input('destination_port_id') : $movement?->destination_port_id;

        if (filled($originId) && filled($destinationId) && (int) $originId === (int) $destinationId) {
            $validator->errors()->add('destination_port_id', 'Pelabuhan asal dan pelabuhan tujuan tidak boleh sama.');
        }

        $arrival = $this->dateValue('arrival_at', $movement?->arrival_at);
        $departure = $this->dateValue('departure_at', $movement?->departure_at);
        $actualArrival = $this->dateValue('actual_arrival_at', $movement?->actual_arrival_at);
        $berthed = $this->dateValue('berthed_at', $movement?->berthed_at);
        $actualDeparture = $this->dateValue('actual_departure_at', $movement?->actual_departure_at);

        if ($arrival !== null && $departure !== null && $departure->lt($arrival)) {
            $validator->errors()->add('departure_at', 'ETD tidak boleh lebih awal daripada ETA.');
        }

        if ($actualArrival !== null && $berthed !== null && $berthed->lt($actualArrival)) {
            $validator->errors()->add('berthed_at', 'ATB tidak boleh lebih awal daripada ATA.');
        }

        if ($berthed !== null && $actualDeparture !== null && $actualDeparture->lt($berthed)) {
            $validator->errors()->add('actual_departure_at', 'ATD tidak boleh lebih awal daripada ATB.');
        }

        if ($actualDeparture !== null && $berthed === null) {
            $validator->errors()->add('berthed_at', 'Isi waktu tambat (ATB) sebelum waktu berangkat aktual (ATD).');
        }
    }

    private function dateValue(string $key, mixed $fallback): ?Carbon
    {
        if ($this->has($key)) {
            return filled($this->input($key)) ? Carbon::parse((string) $this->input($key)) : null;
        }

        if ($fallback instanceof Carbon) {
            return $fallback;
        }

        return $fallback !== null ? Carbon::parse((string) $fallback) : null;
    }
}
