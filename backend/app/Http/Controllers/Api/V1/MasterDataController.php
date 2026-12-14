<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\BerthType;
use App\Enums\DocumentType;
use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Enums\PortType;
use App\Enums\VesselType;
use App\Http\Controllers\Api\V1\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\BerthResource;
use App\Http\Resources\Api\V1\PortResource;
use App\Http\Resources\Api\V1\ShippingAgencyResource;
use App\Http\Resources\Api\V1\VesselResource;
use App\Models\Berth;
use App\Models\Port;
use App\Models\ShippingAgency;
use App\Models\Vessel;
use App\Models\VesselMovement;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MasterDataController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', VesselMovement::class);

        $ports = Port::query()
            ->active()
            ->withCount('berths')
            ->orderBy('name')
            ->get();

        $berths = Berth::query()
            ->with(['port', 'currentMovement.vessel'])
            ->orderBy('port_id')
            ->orderBy('name')
            ->get();

        $agencies = ShippingAgency::query()
            ->active()
            ->withCount('vessels')
            ->orderBy('name')
            ->get();

        $vessels = Vessel::query()
            ->active()
            ->with('shippingAgency')
            ->withCount(['movements', 'documents'])
            ->orderBy('name')
            ->get();

        return $this->success([
            'ports' => PortResource::collection($ports)->resolve(),
            'berths' => BerthResource::collection($berths)->resolve(),
            'shipping_agencies' => ShippingAgencyResource::collection($agencies)->resolve(),
            'vessels' => VesselResource::collection($vessels)->resolve(),
            'options' => [
                'vessel_types' => $this->options(VesselType::cases()),
                'berth_types' => $this->options(BerthType::cases()),
                'port_types' => $this->options(PortType::cases()),
                'document_types' => $this->options(DocumentType::cases()),
                'movement_types' => $this->options(MovementType::cases()),
                'movement_statuses' => $this->options(MovementStatus::cases()),
            ],
            'counts' => [
                'ports' => $ports->count(),
                'berths' => $berths->count(),
                'active_berths' => $berths->where('is_active', true)->count(),
                'occupied_berths' => $berths->filter(fn (Berth $berth): bool => $berth->availability_status === 'occupied')->count(),
                'maintenance_berths' => $berths->filter(fn (Berth $berth): bool => $berth->availability_status === 'maintenance')->count(),
                'shipping_agencies' => $agencies->count(),
                'vessels' => $vessels->count(),
            ],
            'generated_at' => now()->toIso8601String(),
        ], 'Master data maritim berhasil dimuat.');
    }

    /**
     * @param  array<int, HasLabel>  $cases
     * @return array<int, array{value: string, label: string}>
     */
    private function options(array $cases): array
    {
        return collect($cases)
            ->map(fn ($case): array => [
                'value' => $case->value,
                'label' => $case->getLabel(),
            ])
            ->values()
            ->all();
    }
}
