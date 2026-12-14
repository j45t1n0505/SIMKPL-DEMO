<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Http\Controllers\Api\V1\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\BerthRadarResource;
use App\Http\Resources\Api\V1\VesselMovementResource;
use App\Models\Berth;
use App\Models\Port;
use App\Models\Vessel;
use App\Models\VesselDocument;
use App\Models\VesselMovement;
use App\Support\AccessControl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardApiController extends Controller
{
    use ApiResponse;

    /**
     * @var list<string>
     */
    private const MOVEMENT_RELATIONS = [
        'vessel.shippingAgency',
        'port',
        'originPort',
        'destinationPort',
        'berth',
        'shippingAgency',
        'approvedBy:id,name,job_title',
    ];

    public function stats(Request $request): JsonResponse
    {
        $this->authorize('viewAny', VesselMovement::class);

        $chart = $this->trafficChart();

        $tonnageThisMonth = (float) VesselMovement::query()
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->whereNotIn('status', [MovementStatus::Cancelled->value, MovementStatus::Rejected->value])
            ->sum('cargo_tonnage');

        $liveTraffic = VesselMovement::query()
            ->with(self::MOVEMENT_RELATIONS)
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

    public function v2Overview(Request $request): JsonResponse
    {
        $this->authorize('viewAny', VesselMovement::class);

        $validated = $request->validate([
            'port_id' => ['nullable', 'integer', 'exists:ports,id'],
        ]);

        $portId = filled($validated['port_id'] ?? null) ? (int) $validated['port_id'] : null;
        $selectedPort = $portId !== null ? Port::query()->find($portId) : null;
        $user = $request->user();

        $berthBase = Berth::query()->when($portId !== null, fn (Builder $query) => $query->where('port_id', $portId));
        $totalBerths = (clone $berthBase)->count();
        $activeBerthCount = (clone $berthBase)->where('is_active', true)->count();
        $occupiedBerths = (clone $berthBase)->whereHas('currentMovement')->count();
        $maintenanceBerths = max(0, $totalBerths - $activeBerthCount);
        $availableBerths = max(0, $activeBerthCount - $occupiedBerths);
        $occupancyRate = $totalBerths > 0 ? round(($occupiedBerths / $totalBerths) * 100, 1) : 0.0;

        $radarBerths = (clone $berthBase)
            ->with([
                'port:id,code,name,city',
                'currentMovement',
                'currentMovement.vessel.shippingAgency:id,name',
                'currentMovement.originPort:id,name',
                'currentMovement.destinationPort:id,name',
            ])
            ->orderBy('port_id')
            ->orderBy('code')
            ->limit(24)
            ->get();

        $movementBase = VesselMovement::query()
            ->when($portId !== null, fn (Builder $query) => $query->where('port_id', $portId));

        $tonnageThisMonth = (float) (clone $movementBase)
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->whereNotIn('status', [MovementStatus::Cancelled->value, MovementStatus::Rejected->value])
            ->sum('cargo_tonnage');

        $etaToday = (clone $movementBase)
            ->where('movement_type', MovementType::Arrival->value)
            ->whereDate('arrival_at', today())
            ->whereNotIn('status', [MovementStatus::Cancelled->value, MovementStatus::Rejected->value])
            ->count();

        $etdToday = (clone $movementBase)
            ->where('movement_type', MovementType::Departure->value)
            ->whereDate('departure_at', today())
            ->whereNotIn('status', [MovementStatus::Cancelled->value, MovementStatus::Rejected->value])
            ->count();

        $pendingSpb = (clone $movementBase)->where('status', MovementStatus::Pending->value)->count();
        $readyDeparture = (clone $movementBase)
            ->where('status', MovementStatus::Approved->value)
            ->whereNotNull('berthed_at')
            ->whereNull('actual_departure_at')
            ->count();

        $activeVessels = (clone $movementBase)
            ->with(self::MOVEMENT_RELATIONS)
            ->withCount('documents')
            ->where('status', MovementStatus::Approved->value)
            ->whereNull('actual_departure_at')
            ->orderByRaw('COALESCE(berthed_at, actual_arrival_at, arrival_at, departure_at) ASC')
            ->limit(24)
            ->get();

        $recentMovements = (clone $movementBase)
            ->with(self::MOVEMENT_RELATIONS)
            ->withCount('documents')
            ->whereNotIn('status', [MovementStatus::Cancelled->value])
            ->orderByDesc('updated_at')
            ->limit(6)
            ->get();

        return $this->success([
            'stats' => [
                'total_ships_berthed' => $occupiedBerths,
                'occupancy_rate' => $occupancyRate,
                'occupied_berths' => $occupiedBerths,
                'available_berths' => $availableBerths,
                'maintenance_berths' => $maintenanceBerths,
                'total_berths' => $totalBerths,
                'active_berths' => $activeBerthCount,
                'eta_today' => $etaToday,
                'etd_today' => $etdToday,
                'pending_spb' => $pendingSpb,
                'ready_departure' => $readyDeparture,
                'total_tonnage_month' => round($tonnageThisMonth, 2),
                'tonnage_unit' => 'ton',
                'total_vessels' => Vessel::query()->active()->count(),
                'documents_expiring_30_days' => VesselDocument::query()->expiringSoon()->count(),
                'generated_at' => now()->toIso8601String(),
                'timezone' => config('app.timezone'),
            ],
            'port' => $selectedPort !== null ? [
                'id' => $selectedPort->id,
                'code' => $selectedPort->code,
                'name' => $selectedPort->name,
                'city' => $selectedPort->city,
            ] : null,
            'berths' => BerthRadarResource::collection($radarBerths)->resolve(),
            'traffic_chart' => $this->trafficChart(),
            'active_vessels' => VesselMovementResource::collection($activeVessels)->resolve(),
            'recent_movements' => VesselMovementResource::collection($recentMovements)->resolve(),
            'capabilities' => AccessControl::capabilities($user),
        ], 'Overview VTS 2.0 berhasil dimuat.');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function trafficChart(): array
    {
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

        return collect(range(6, 0))->map(function (int $daysAgo) use ($arrivalsByDate, $departuresByDate, $dayLabels): array {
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
    }
}
