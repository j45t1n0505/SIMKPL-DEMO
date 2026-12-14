<?php

namespace App\Http\Requests\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $login = $this->input('login')
            ?? $this->input('email')
            ?? $this->input('username');

        $this->merge([
            'login' => is_string($login) ? Str::lower(trim($login)) : $login,
            'device_name' => $this->filled('device_name')
                ? Str::limit(trim((string) $this->input('device_name')), 100, '')
                : 'SIMKPL Mobile',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string', 'min:6', 'max:255'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $login = (string) $this->input('login');

            $user = User::query()
                ->where('email', $login)
                ->orWhere('username', $login)
                ->first();

            if ($user !== null && ! $user->is_active) {
                $validator->errors()->add('login', 'Akun Anda nonaktif. Hubungi administrator SIMKPL.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'login.required' => 'Email atau username wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ];
    }
}
