<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVesselMovementStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(['submit', 'approve', 'reject', 'complete', 'cancel'])],
            'reason' => ['nullable', 'string', 'max:1000', 'required_if:action,reject'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'action.required' => 'Aksi perubahan status wajib dipilih.',
            'action.in' => 'Aksi perubahan status tidak dikenali.',
            'reason.required_if' => 'Alasan penolakan wajib diisi.',
        ];
    }
}
