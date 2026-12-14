<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class HealthController extends Controller
{
    use ApiResponse;

    public function __invoke(): JsonResponse
    {
        return $this->success([
            'app_name' => config('app.name', 'SIMKPL'),
            'api_version' => config('api.version', 'v1'),
            'server_time' => now()->toIso8601String(),
            'timezone' => config('app.timezone'),
            'status' => 'operational',
        ], 'SIMKPL API siap melayani.');
    }
}
