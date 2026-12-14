<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\MovementType;
use App\Http\Requests\Api\V1\Concerns\ValidatesVesselMovement;
use App\Models\VesselMovement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class VesselMovementPayloadRequest extends FormRequest
{
    use ValidatesVesselMovement;

    protected bool $updating = false;

    public function authorize(): bool
    {
        if ($this->updating) {
            $movement = $this->movement();

            return $movement !== null && ($this->user()?->can('update', $movement) ?? false);
        }

        return $this->user()?->can('create', VesselMovement::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeMovementInput();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $presence = $this->updating ? ['sometimes'] : ['required'];

        return [
            'vessel_id' => array_merge($presence, [
                'integer',
                Rule::exists('vessels', 'id')->whereNull('deleted_at'),
            ]),
            'port_id' => array_merge($presence, [
                'integer',
                Rule::exists('ports', 'id')->whereNull('deleted_at'),
            ]),
            'movement_type' => array_merge($presence, [
                Rule::in(array_column(MovementType::cases(), 'value')),
            ]),
            'berth_id' => ['nullable', 'integer', Rule::exists('berths', 'id')->whereNull('deleted_at')],
            'shipping_agency_id' => ['nullable', 'integer', Rule::exists('shipping_agencies', 'id')->whereNull('deleted_at')],
            'origin_port_id' => ['nullable', 'integer', Rule::exists('ports', 'id')->whereNull('deleted_at')],
            'destination_port_id' => ['nullable', 'integer', Rule::exists('ports', 'id')->whereNull('deleted_at')],
            'spb_date' => ['nullable', 'date'],
            'voyage_number' => ['nullable', 'string', 'max:40'],
            'captain_name' => ['nullable', 'string', 'max:120'],
            'arrival_at' => ['nullable', 'date'],
            'departure_at' => ['nullable', 'date'],
            'actual_arrival_at' => ['nullable', 'date'],
            'berthed_at' => ['nullable', 'date'],
            'actual_departure_at' => ['nullable', 'date'],
            'crew_count' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'passenger_count' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'cargo_description' => ['nullable', 'string', 'max:2000'],
            'cargo_tonnage' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'purpose' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(fn (Validator $validator) => $this->validateMovementIntegrity($validator));
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'vessel_id.required' => 'Kapal wajib dipilih.',
            'vessel_id.exists' => 'Kapal tidak ditemukan atau sudah dihapus.',
            'port_id.required' => 'Pelabuhan singgah wajib dipilih.',
            'port_id.exists' => 'Pelabuhan tidak ditemukan atau sudah dihapus.',
            'movement_type.required' => 'Jenis pergerakan wajib dipilih.',
            'movement_type.in' => 'Jenis pergerakan tidak dikenali.',
            'berth_id.exists' => 'Dermaga tidak ditemukan atau sudah dihapus.',
            'shipping_agency_id.exists' => 'Agen pelayaran tidak ditemukan atau sudah dihapus.',
            'origin_port_id.exists' => 'Pelabuhan asal tidak ditemukan.',
            'destination_port_id.exists' => 'Pelabuhan tujuan tidak ditemukan.',
            'crew_count.max' => 'Jumlah ABK maksimal 9.999 orang.',
            'passenger_count.max' => 'Jumlah penumpang maksimal 9.999 orang.',
            'cargo_tonnage.numeric' => 'Tonase muatan harus berupa angka.',
            'cargo_tonnage.min' => 'Tonase muatan tidak boleh negatif.',
        ];
    }

    protected function movement(): ?VesselMovement
    {
        $movement = $this->route('vesselMovement');

        return $movement instanceof VesselMovement ? $movement : null;
    }
}
