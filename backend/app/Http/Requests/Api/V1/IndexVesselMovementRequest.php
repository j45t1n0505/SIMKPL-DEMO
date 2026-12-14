<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Enums\VesselType;
use App\Models\VesselMovement;
use App\Support\VesselMovementQuery;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class IndexVesselMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', VesselMovement::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'string', 'max:200'],
            'movement_type' => ['nullable', Rule::in(array_column(MovementType::cases(), 'value'))],
            'port_id' => ['nullable', 'integer', Rule::exists('ports', 'id')->whereNull('deleted_at')],
            'berth_id' => ['nullable', 'integer', Rule::exists('berths', 'id')->whereNull('deleted_at')],
            'shipping_agency_id' => ['nullable', 'integer', Rule::exists('shipping_agencies', 'id')->whereNull('deleted_at')],
            'vessel_type' => ['nullable', Rule::in(array_column(VesselType::cases(), 'value'))],
            'traffic' => ['nullable', Rule::in(['scheduled', 'berthed', 'live', 'ready_departure', 'departed'])],
            'eta_from' => ['nullable', 'date'],
            'eta_to' => ['nullable', 'date', 'after_or_equal:eta_from'],
            'etd_from' => ['nullable', 'date'],
            'etd_to' => ['nullable', 'date', 'after_or_equal:etd_from'],
            'atd_from' => ['nullable', 'date'],
            'atd_to' => ['nullable', 'date', 'after_or_equal:atd_from'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'sort_by' => ['nullable', Rule::in(VesselMovementQuery::SORTABLE)],
            'sort_dir' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.(int) config('api.max_per_page', 100)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (! $this->filled('status')) {
                return;
            }

            foreach (explode(',', (string) $this->input('status')) as $status) {
                $status = trim($status);

                if ($status === '' || $status === 'all') {
                    continue;
                }

                if (MovementStatus::tryFrom($status) === null) {
                    $validator->errors()->add('status', "Status kapal '{$status}' tidak dikenali.");
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date_to.after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal awal.',
            'eta_to.after_or_equal' => 'Batas ETA akhir harus sama atau setelah ETA awal.',
            'etd_to.after_or_equal' => 'Batas ETD akhir harus sama atau setelah ETD awal.',
            'atd_to.after_or_equal' => 'Batas ATD akhir harus sama atau setelah ATD awal.',
        ];
    }
}
