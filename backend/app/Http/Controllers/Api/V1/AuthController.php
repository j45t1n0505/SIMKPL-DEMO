<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use App\Support\AccessControl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    use ApiResponse;

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        $login = (string) $credentials['login'];

        $user = User::query()
            ->where('email', $login)
            ->orWhere('username', $login)
            ->first();

        if ($user === null || ! Hash::check((string) $credentials['password'], (string) $user->password)) {
            throw ValidationException::withMessages([
                'login' => 'Email/username atau kata sandi tidak sesuai.',
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'login' => 'Akun Anda nonaktif. Hubungi administrator SIMKPL.',
            ]);
        }

        if (Hash::needsRehash((string) $user->password)) {
            $user->forceFill(['password' => Hash::make((string) $credentials['password'])])->saveQuietly();
        }

        $expiresAt = now()->addDays((int) config('api.token_expiration_days', 30));
        $token = $user->createToken(
            (string) ($credentials['device_name'] ?? 'SIMKPL Mobile'),
            ['*'],
            $expiresAt,
        );

        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        $user->loadMissing(['roles', 'permissions']);

        return $this->success([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt->toIso8601String(),
            'user' => (new UserResource($user))->resolve(),
            'roles' => AccessControl::roles($user),
            'permissions' => AccessControl::permissions($user),
            'capabilities' => AccessControl::capabilities($user),
        ], 'Login berhasil. Selamat bertugas di SIMKPL Maritime.');
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();

        if ($token !== null && method_exists($token, 'delete')) {
            $token->delete();
        }

        return $this->success(null, 'Logout berhasil. Token aktif telah dicabut.');
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->loadMissing(['roles', 'permissions']);

        return $this->success([
            'user' => (new UserResource($user))->resolve(),
            'roles' => AccessControl::roles($user),
            'permissions' => AccessControl::permissions($user),
            'capabilities' => AccessControl::capabilities($user),
        ], 'Sesi aktif.');
    }
}
