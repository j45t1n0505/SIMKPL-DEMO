<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Http\Controllers\Api\V1\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\VesselMovementResource;
use App\Models\Berth;
use App\Models\Vessel;
use App\Models\VesselDocument;
use App\Models\VesselMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardApiController extends Controller
{
    use ApiResponse;

    public function stats(Request $request): JsonResponse
    {
        $this->authorize('viewAny', VesselMovement::class);

        $start = today()->copy()->subDays(6)->startOfDay();
        $end = today()->copy()->endOfDay();

        $arrivalsByDate = VesselMovement::query()
            ->where('movement_type', MovementType::Arrival->value)
            ->whereBetween('arrival_at', [$start, $end])
            ->selectRaw('DATE(arrival_at) as movement_date, COUNT(*) as aggregate')
            ->groupBy('movement_date')
            ->pluck('aggregate', 'movement_date');

        $departuresByDate = VesselMovement::query()
            ->where('movement_type', MovementType::Departure->value)
            ->whereBetween('departure_at', [$start, $end])
            ->selectRaw('DATE(departure_at) as movement_date, COUNT(*) as aggregate')
            ->groupBy('movement_date')
            ->pluck('aggregate', 'movement_date');

        $dayLabels = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

        $chart = collect(range(6, 0))->map(function (int $daysAgo) use ($arrivalsByDate, $departuresByDate, $dayLabels): array {
            $date = today()->subDays($daysAgo);
            $key = $date->toDateString();

            return [
                'date' => $key,
                'day' => $dayLabels[$date->dayOfWeek],
                'label' => $date->format('d M'),
                'arrivals' => (int) ($arrivalsByDate[$key] ?? 0),
                'departures' => (int) ($departuresByDate[$key] ?? 0),
                'total' => (int) ($arrivalsByDate[$key] ?? 0) + (int) ($departuresByDate[$key] ?? 0),
            ];
        })->values()->all();

        $tonnageThisMonth = (float) VesselMovement::query()
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->whereNotIn('status', [MovementStatus::Cancelled->value, MovementStatus::Rejected->value])
            ->sum('cargo_tonnage');

        $liveTraffic = VesselMovement::query()
            ->with([
                'vessel.shippingAgency',
                'port',
                'originPort',
                'destinationPort',
                'berth',
                'shippingAgency',
                'approvedBy:id,name,job_title',
            ])
            ->withCount('documents')
            ->where('status', MovementStatus::Approved->value)
            ->whereNotNull('berthed_at')
            ->whereNull('actual_departure_at')
            ->orderByDesc('berthed_at')
            ->limit(30)
            ->get();

        return $this->success([
            'stats' => [
                'total_ships_berthed' => VesselMovement::query()
                    ->where('status', MovementStatus::Approved->value)
                    ->whereNotNull('berthed_at')
                    ->whereNull('actual_departure_at')
                    ->count(),
                'eta_today' => VesselMovement::query()
                    ->where('movement_type', MovementType::Arrival->value)
                    ->whereDate('arrival_at', today())
                    ->whereNotIn('status', [MovementStatus::Cancelled->value, MovementStatus::Rejected->value])
                    ->count(),
                'etd_today' => VesselMovement::query()
                    ->where('movement_type', MovementType::Departure->value)
                    ->whereDate('departure_at', today())
                    ->whereNotIn('status', [MovementStatus::Cancelled->value, MovementStatus::Rejected->value])
                    ->count(),
                'total_tonnage_month' => round($tonnageThisMonth, 2),
                'tonnage_unit' => 'ton',
                'pending_spb' => VesselMovement::query()->where('status', MovementStatus::Pending->value)->count(),
                'total_vessels' => Vessel::query()->active()->count(),
                'active_berths' => Berth::query()->active()->count(),
                'documents_expiring_30_days' => VesselDocument::query()->expiringSoon()->count(),
                'generated_at' => now()->toIso8601String(),
                'timezone' => config('app.timezone'),
            ],
            'traffic_chart' => $chart,
            'live_traffic' => VesselMovementResource::collection($liveTraffic)->resolve(),
        ], 'Statistik dashboard SIMKPL berhasil dimuat.');
    }
}
