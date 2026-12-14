<?php

namespace App\Http\Controllers\Api\V1;

use App\Exports\VesselMovementExport;
use App\Http\Controllers\Api\V1\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexVesselMovementRequest;
use App\Http\Requests\Api\V1\QuickUpdateVesselMovementStatusRequest;
use App\Http\Requests\Api\V1\StoreVesselMovementRequest;
use App\Http\Requests\Api\V1\UpdateVesselMovementRequest;
use App\Http\Requests\Api\V1\UpdateVesselMovementStatusRequest;
use App\Http\Resources\Api\V1\VesselMovementResource;
use App\Models\VesselMovement;
use App\Services\VesselMovementService;
use App\Support\VesselMovementQuery;
use App\Support\VoyageTelemetry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class VesselMovementApiController extends Controller
{
    use ApiResponse;

    private const DETAIL_RELATIONS = [
        'vessel.shippingAgency',
        'port',
        'originPort',
        'destinationPort',
        'berth',
        'shippingAgency',
        'approvedBy:id,name,job_title',
    ];

    public function __construct(private readonly VesselMovementService $movements) {}

    public function index(IndexVesselMovementRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $perPage = (int) ($filters['per_page'] ?? config('api.default_per_page', 15));

        /** @var LengthAwarePaginator $paginator */
        $paginator = app(VesselMovementQuery::class)
            ->build($filters)
            ->paginate($perPage)
            ->withQueryString();

        $meta = $this->paginationMeta($paginator);
        $meta['sort_by'] = $filters['sort_by'] ?? 'created_at';
        $meta['sort_dir'] = $filters['sort_dir'] ?? 'desc';

        return $this->success(
            VesselMovementResource::collection($paginator->items())->resolve(),
            'Daftar pergerakan kapal berhasil dimuat.',
            200,
            $meta,
        );
    }

    public function show(VesselMovement $vesselMovement): JsonResponse
    {
        $this->authorize('view', $vesselMovement);

        return $this->success([
            'movement' => (new VesselMovementResource($this->loadMovement($vesselMovement)))->resolve(),
        ], 'Detail pergerakan kapal berhasil dimuat.');
    }

    public function store(StoreVesselMovementRequest $request): JsonResponse
    {
        $movement = $this->movements->create($request->validated());

        return $this->success([
            'movement' => (new VesselMovementResource($this->loadMovement($movement)))->resolve(),
        ], 'PKK berhasil dibuat. Nomor PKK dan SPB dibuat otomatis oleh sistem.', 201);
    }

    public function update(UpdateVesselMovementRequest $request, VesselMovement $vesselMovement): JsonResponse
    {
        $this->authorize('update', $vesselMovement);

        $movement = $this->movements->update($vesselMovement, $request->validated());

        return $this->success([
            'movement' => (new VesselMovementResource($this->loadMovement($movement)))->resolve(),
        ], 'Data pergerakan kapal berhasil diperbarui.');
    }

    public function destroy(VesselMovement $vesselMovement): JsonResponse
    {
        $this->authorize('delete', $vesselMovement);

        $this->movements->delete($vesselMovement);

        return $this->success(null, 'Pergerakan kapal berhasil dihapus.');
    }

    public function updateStatus(UpdateVesselMovementStatusRequest $request, VesselMovement $vesselMovement): JsonResponse
    {
        $action = (string) $request->validated('action');
        $reason = $request->validated('reason');

        match ($action) {
            'submit' => $this->authorize('update', $vesselMovement),
            'approve' => $this->authorize('approve', $vesselMovement),
            'reject' => $this->authorize('reject', $vesselMovement),
            'complete', 'cancel' => $this->authorize('update', $vesselMovement),
        };

        $movement = match ($action) {
            'submit' => $this->movements->submit($vesselMovement),
            'approve' => $this->movements->approve($vesselMovement, $request->user()),
            'reject' => $this->movements->reject($vesselMovement, $request->user(), (string) $reason),
            'complete' => $this->movements->complete($vesselMovement),
            'cancel' => $this->movements->cancel($vesselMovement, $reason),
        };

        $message = match ($action) {
            'submit' => 'Pengajuan SPB berhasil dikirim dan menunggu persetujuan.',
            'approve' => 'SPB berhasil disetujui dan diterbitkan.',
            'reject' => 'Pengajuan SPB ditolak.',
            'complete' => 'Pergerakan kapal ditandai selesai.',
            'cancel' => 'Pergerakan kapal dibatalkan.',
        };

        return $this->success([
            'movement' => (new VesselMovementResource($this->loadMovement($movement)))->resolve(),
        ], $message);
    }

    public function export(IndexVesselMovementRequest $request)
    {
        $this->authorize('export', VesselMovement::class);

        $filters = $request->validated();

        /** @var Builder<VesselMovement> $query */
        $query = app(VesselMovementQuery::class)->build($filters);

        $summary = VesselMovementQuery::summary($filters);
        $filename = 'laporan-pergerakan-kapal-'.now()->format('Ymd-His').'.xlsx';

        return Excel::download(
            new VesselMovementExport(
                $query,
                $summary,
                $request->user()?->name ?? 'SIMKPL Mobile',
            ),
            $filename,
        );
    }

    public function exportSingle(VesselMovement $vesselMovement)
    {
        $this->authorize('view', $vesselMovement);
        $this->authorize('export', VesselMovement::class);

        $filename = 'manifest-'.Str::slug((string) ($vesselMovement->reference_number ?? $vesselMovement->id)).'.xlsx';

        return Excel::download(
            new VesselMovementExport(
                VesselMovement::query()->whereKey($vesselMovement->getKey()),
                'Manifest PKK: '.($vesselMovement->reference_number ?? '-').' • SPB: '.($vesselMovement->spb_number ?? '-'),
                request()->user()?->name ?? 'SIMKPL Mobile',
            ),
            $filename,
        );
    }

    public function quickStatus(
        QuickUpdateVesselMovementStatusRequest $request,
        VesselMovement $vesselMovement,
    ): JsonResponse {
        $requestedAction = (string) ($request->validated('action') ?? 'auto');
        $resolvedAction = VoyageTelemetry::nextQuickAction($vesselMovement);

        if ($resolvedAction === null) {
            throw ValidationException::withMessages([
                'action' => 'Pergerakan ini tidak memiliki langkah quick-status berikutnya.',
            ]);
        }

        if ($requestedAction !== 'auto' && $requestedAction !== $resolvedAction) {
            throw ValidationException::withMessages([
                'action' => 'Aksi quick-status tidak sesuai dengan tahapan pergerakan saat ini.',
            ]);
        }

        match ($resolvedAction) {
            'approve' => $this->authorize('approve', $vesselMovement),
            default => $this->authorize('update', $vesselMovement),
        };

        $movement = $this->movements->quickStatus($vesselMovement, $request->user(), $requestedAction);

        $message = match ($resolvedAction) {
            'approve' => 'SPB berhasil diterbitkan dan kapal masuk fase anchorage.',
            'mark_arrived' => 'ATA berhasil dicatat. Kapal menuju dermaga.',
            'mark_berthed' => 'ATB berhasil dicatat. Kapal sandar dan siap berlayar.',
            'mark_departed' => 'ATD berhasil dicatat. Pergerakan kapal telah selesai.',
        };

        return $this->success([
            'movement' => (new VesselMovementResource($this->loadMovement($movement)))->resolve(),
            'applied_action' => $resolvedAction,
        ], $message);
    }

    private function loadMovement(VesselMovement $movement): VesselMovement
    {
        return $movement->refresh()
            ->load(self::DETAIL_RELATIONS)
            ->load([
                'documents' => fn ($query) => $query->orderByDesc('issued_at')->orderByDesc('id'),
            ])
            ->loadCount('documents');
    }
}
