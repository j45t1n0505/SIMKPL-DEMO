<?php

namespace Database\Seeders;

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Models\Berth;
use App\Models\Port;
use App\Models\User;
use App\Models\Vessel;
use App\Models\VesselMovement;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class VesselMovementSeeder extends Seeder
{
    public function run(): void
    {
        $vessels = Vessel::query()->orderBy('id')->get()->values();
        $ports = Port::query()->pluck('id', 'code');
        $berths = Berth::query()->pluck('id', 'code');
        $officer = User::query()->where('email', 'officer@simkpl.test')->firstOrFail();
        $admin = User::query()->where('email', 'admin@simkpl.test')->firstOrFail();

        $specs = [
            ['vessel' => 0, 'port' => 'TJP', 'type' => 'arrival', 'status' => 'completed', 'offset' => -60, 'time' => '08:15', 'voyage' => 'VOY-2026-001', 'purpose' => 'Bongkar muat petikemas', 'cargo' => 'Petikemas 20 feet dan 40 feet', 'tonnage' => 1250.50, 'crew' => 22, 'passengers' => 0],
            ['vessel' => 1, 'port' => 'TPS', 'type' => 'departure', 'status' => 'completed', 'offset' => -52, 'time' => '17:40', 'voyage' => 'VOY-2026-002', 'purpose' => 'Muat semen curah', 'cargo' => 'Semen curah dalam silo', 'tonnage' => 4200.00, 'crew' => 18, 'passengers' => 0],
            ['vessel' => 2, 'port' => 'TJP', 'type' => 'arrival', 'status' => 'completed', 'offset' => -44, 'time' => '06:50', 'voyage' => 'VOY-2026-003', 'purpose' => 'Transshipment petikemas', 'cargo' => 'Petikemas internasional', 'tonnage' => 2400.75, 'crew' => 25, 'passengers' => 0],
            ['vessel' => 3, 'port' => 'BTH', 'type' => 'departure', 'status' => 'completed', 'offset' => -37, 'time' => '18:10', 'voyage' => 'VOY-2026-004', 'purpose' => 'Distribusi barang elektronik', 'cargo' => 'Petikemas barang konsumsi', 'tonnage' => 980.20, 'crew' => 21, 'passengers' => 0],
            ['vessel' => 4, 'port' => 'MKS', 'type' => 'arrival', 'status' => 'completed', 'offset' => -30, 'time' => '09:25', 'voyage' => 'VOY-2026-005', 'purpose' => 'Bongkar bahan bangunan', 'cargo' => 'Semen dan besi beton', 'tonnage' => 3100.00, 'crew' => 16, 'passengers' => 0],
            ['vessel' => 5, 'port' => 'SMG', 'type' => 'departure', 'status' => 'completed', 'offset' => -24, 'time' => '16:20', 'voyage' => 'VOY-2026-006', 'purpose' => 'Pengisian bahan bakar', 'cargo' => 'Premium dan solar industri', 'tonnage' => 5200.00, 'crew' => 24, 'passengers' => 0],
            ['vessel' => 6, 'port' => 'BPN', 'type' => 'arrival', 'status' => 'completed', 'offset' => -18, 'time' => '11:05', 'voyage' => 'VOY-2026-007', 'purpose' => 'Bongkar muatan general cargo', 'cargo' => 'General cargo dan bahan pokok', 'tonnage' => 1800.40, 'crew' => 20, 'passengers' => 0],
            ['vessel' => 7, 'port' => 'TPS', 'type' => 'departure', 'status' => 'completed', 'offset' => -12, 'time' => '19:30', 'voyage' => 'VOY-2026-008', 'purpose' => 'Pengiriman petikemas ke Indonesia Timur', 'cargo' => 'Petikemas tujuan Makassar', 'tonnage' => 2100.00, 'crew' => 23, 'passengers' => 0],
            ['vessel' => 8, 'port' => 'TJP', 'type' => 'arrival', 'status' => 'approved', 'offset' => 0, 'time' => '07:30', 'voyage' => 'VOY-2026-009', 'purpose' => 'Naik turun penumpang', 'cargo' => null, 'tonnage' => null, 'crew' => 42, 'passengers' => 1450, 'live' => true, 'live_ata_hours' => 5, 'live_atb_hours' => 4],
            ['vessel' => 9, 'port' => 'TPS', 'type' => 'departure', 'status' => 'approved', 'offset' => 0, 'time' => '15:45', 'voyage' => 'VOY-2026-010', 'purpose' => 'Keberangkatan penumpang', 'cargo' => null, 'tonnage' => null, 'crew' => 44, 'passengers' => 1620, 'live' => true, 'live_ata_hours' => 6, 'live_atb_hours' => 5],
            ['vessel' => 10, 'port' => 'BTH', 'type' => 'arrival', 'status' => 'approved', 'offset' => 1, 'time' => '08:00', 'voyage' => 'VOY-2026-011', 'purpose' => 'Persinggahan dan bekal', 'cargo' => null, 'tonnage' => null, 'crew' => 46, 'passengers' => 1780, 'live' => true, 'live_ata_hours' => 7, 'live_atb_hours' => 6],
            ['vessel' => 11, 'port' => 'MKS', 'type' => 'departure', 'status' => 'approved', 'offset' => 2, 'time' => '17:00', 'voyage' => 'VOY-2026-012', 'purpose' => 'Keberangkatan feri', 'cargo' => null, 'tonnage' => null, 'crew' => 28, 'passengers' => 620, 'live' => true, 'live_ata_hours' => 9, 'live_atb_hours' => 8],
            ['vessel' => 12, 'port' => 'SMG', 'type' => 'arrival', 'status' => 'pending', 'offset' => 0, 'time' => '20:15', 'voyage' => 'VOY-2026-013', 'purpose' => 'Persinggahan feri malam', 'cargo' => null, 'tonnage' => null, 'crew' => 26, 'passengers' => 540],
            ['vessel' => 13, 'port' => 'BPN', 'type' => 'arrival', 'status' => 'pending', 'offset' => 2, 'time' => '10:00', 'voyage' => 'VOY-2026-014', 'purpose' => 'Bongkar muat tangki', 'cargo' => 'Bahan kimia cair', 'tonnage' => 3400.00, 'crew' => 25, 'passengers' => 0],
            ['vessel' => 14, 'port' => 'TJP', 'type' => 'departure', 'status' => 'pending', 'offset' => 3, 'time' => '14:00', 'voyage' => 'VOY-2026-015', 'purpose' => 'Distribusi bahan pokok', 'cargo' => 'Beras dan gula pasir', 'tonnage' => 1600.00, 'crew' => 19, 'passengers' => 0],
            ['vessel' => 0, 'port' => 'TPS', 'type' => 'arrival', 'status' => 'pending', 'offset' => 1, 'time' => '06:00', 'voyage' => 'VOY-2026-016', 'purpose' => 'Bongkar petikemas ekspor', 'cargo' => 'Petikemas ekspor', 'tonnage' => 1450.00, 'crew' => 22, 'passengers' => 0],
            ['vessel' => 1, 'port' => 'MKS', 'type' => 'arrival', 'status' => 'rejected', 'offset' => -9, 'time' => '09:00', 'voyage' => 'VOY-2026-017', 'purpose' => 'Muat hasil pertanian', 'cargo' => 'Kakao dan kopra', 'tonnage' => 2100.00, 'crew' => 18, 'passengers' => 0],
            ['vessel' => 2, 'port' => 'BTH', 'type' => 'departure', 'status' => 'rejected', 'offset' => -7, 'time' => '16:00', 'voyage' => 'VOY-2026-018', 'purpose' => 'Pengiriman petikemas transit', 'cargo' => 'Petikemas transit', 'tonnage' => 1900.00, 'crew' => 25, 'passengers' => 0],
            ['vessel' => 3, 'port' => 'SMG', 'type' => 'arrival', 'status' => 'rejected', 'offset' => -5, 'time' => '08:30', 'voyage' => 'VOY-2026-019', 'purpose' => 'Bongkar barang konsumsi', 'cargo' => 'Barang konsumsi', 'tonnage' => 1350.00, 'crew' => 21, 'passengers' => 0],
            ['vessel' => 4, 'port' => 'TJP', 'type' => 'arrival', 'status' => 'draft', 'offset' => 4, 'time' => '07:00', 'voyage' => 'VOY-2026-020', 'purpose' => 'Pengajuan jadwal bongkar', 'cargo' => 'Material konstruksi', 'tonnage' => 2500.00, 'crew' => 16, 'passengers' => 0],
            ['vessel' => 5, 'port' => 'BPN', 'type' => 'departure', 'status' => 'draft', 'offset' => 5, 'time' => '18:00', 'voyage' => 'VOY-2026-021', 'purpose' => 'Distribusi bahan bakar', 'cargo' => 'Solar industri', 'tonnage' => 4600.00, 'crew' => 24, 'passengers' => 0],
            ['vessel' => 6, 'port' => 'TPS', 'type' => 'arrival', 'status' => 'cancelled', 'offset' => -3, 'time' => '10:00', 'voyage' => 'VOY-2026-022', 'purpose' => 'Bongkar muatan general cargo', 'cargo' => 'General cargo', 'tonnage' => 900.00, 'crew' => 20, 'passengers' => 0],
            ['vessel' => 7, 'port' => 'TJP', 'type' => 'departure', 'status' => 'completed', 'offset' => -80, 'time' => '17:00', 'voyage' => 'VOY-2026-023', 'purpose' => 'Pengiriman petikemas', 'cargo' => 'Petikemas ekspor', 'tonnage' => 2200.00, 'crew' => 23, 'passengers' => 0],
            ['vessel' => 8, 'port' => 'TPS', 'type' => 'arrival', 'status' => 'completed', 'offset' => -70, 'time' => '07:45', 'voyage' => 'VOY-2026-024', 'purpose' => 'Naik turun penumpang', 'cargo' => null, 'tonnage' => null, 'crew' => 45, 'passengers' => 1700],
            ['vessel' => 9, 'port' => 'BTH', 'type' => 'departure', 'status' => 'completed', 'offset' => -65, 'time' => '18:30', 'voyage' => 'VOY-2026-025', 'purpose' => 'Keberangkatan penumpang', 'cargo' => null, 'tonnage' => null, 'crew' => 44, 'passengers' => 1550],
            ['vessel' => 10, 'port' => 'MKS', 'type' => 'arrival', 'status' => 'completed', 'offset' => -55, 'time' => '09:15', 'voyage' => 'VOY-2026-026', 'purpose' => 'Persinggahan penumpang', 'cargo' => null, 'tonnage' => null, 'crew' => 46, 'passengers' => 1820],
            ['vessel' => 11, 'port' => 'SMG', 'type' => 'arrival', 'status' => 'approved', 'offset' => 1, 'time' => '13:20', 'voyage' => 'VOY-2026-027', 'purpose' => 'Persinggahan feri siang', 'cargo' => null, 'tonnage' => null, 'crew' => 28, 'passengers' => 580],
            ['vessel' => 12, 'port' => 'BPN', 'type' => 'departure', 'status' => 'approved', 'offset' => 4, 'time' => '08:30', 'voyage' => 'VOY-2026-028', 'purpose' => 'Keberangkatan feri', 'cargo' => null, 'tonnage' => null, 'crew' => 26, 'passengers' => 610],
            ['vessel' => 13, 'port' => 'TJP', 'type' => 'arrival', 'status' => 'rejected', 'offset' => -15, 'time' => '11:45', 'voyage' => 'VOY-2026-029', 'purpose' => 'Bongkar bahan kimia', 'cargo' => 'Bahan kimia cair', 'tonnage' => 3200.00, 'crew' => 25, 'passengers' => 0],
            ['vessel' => 14, 'port' => 'TPS', 'type' => 'departure', 'status' => 'completed', 'offset' => -90, 'time' => '16:00', 'voyage' => 'VOY-2026-030', 'purpose' => 'Distribusi sembako', 'cargo' => 'Sembako dan tepung', 'tonnage' => 1500.00, 'crew' => 19, 'passengers' => 0],
            ['vessel' => 12, 'port' => 'TJP', 'type' => 'arrival', 'status' => 'approved', 'offset' => 0, 'time' => '09:10', 'voyage' => 'VOY-2026-031', 'purpose' => 'Bongkar petikemas internasional', 'cargo' => 'Petikemas 40 feet', 'tonnage' => 2750.00, 'crew' => 26, 'passengers' => 0, 'live' => true, 'live_ata_hours' => 3, 'live_atb_hours' => 2, 'berth' => 'TJP-02'],
            ['vessel' => 13, 'port' => 'TPS', 'type' => 'departure', 'status' => 'approved', 'offset' => 0, 'time' => '18:20', 'voyage' => 'VOY-2026-032', 'purpose' => 'Muat bahan kimia curah', 'cargo' => 'Bahan kimia cair', 'tonnage' => 3800.00, 'crew' => 25, 'passengers' => 0, 'live' => true, 'live_ata_hours' => 8, 'live_atb_hours' => 7, 'berth' => 'TPS-02'],
            ['vessel' => 0, 'port' => 'SMG', 'type' => 'arrival', 'status' => 'approved', 'offset' => 0, 'time' => '11:40', 'voyage' => 'VOY-2026-033', 'purpose' => 'Bongkar petikemas ekspor', 'cargo' => 'Petikemas ekspor', 'tonnage' => 1650.00, 'crew' => 22, 'passengers' => 0, 'live' => true, 'live_ata_hours' => 2, 'live_atb_hours' => 1, 'berth' => 'SMG-02'],
        ];

        $counters = [];
        $pkkCounters = [];
        $berthByPort = [
            'TJP' => 'TJP-01',
            'TPS' => 'TPS-01',
            'BTH' => 'BTH-01',
            'MKS' => 'MKS-01',
            'SMG' => 'SMG-01',
            'BPN' => 'BPN-01',
        ];
        $routeAlternates = [
            'TJP' => 'SMG',
            'TPS' => 'MKS',
            'BTH' => 'TJP',
            'MKS' => 'BTH',
            'SMG' => 'TPS',
            'BPN' => 'MKS',
        ];

        foreach ($specs as $spec) {
            $vessel = $vessels[$spec['vessel']];
            $portCode = $spec['port'];
            $status = MovementStatus::from($spec['status']);
            $type = MovementType::from($spec['type']);
            $eventAt = Carbon::now()->startOfDay()->addDays($spec['offset'])->setTimeFromTimeString($spec['time']);
            $counters[$portCode] = ($counters[$portCode] ?? 0) + 1;
            $spbNumber = sprintf('SPB/%s/%d/%04d', $portCode, (int) $eventAt->year, $counters[$portCode]);
            $pkkCounters[$portCode] = ($pkkCounters[$portCode] ?? 0) + 1;
            $pkkNumber = sprintf('PKK/%s/%d/%04d', $portCode, (int) $eventAt->year, $pkkCounters[$portCode]);

            $isCompleted = $status === MovementStatus::Completed;
            $isApproved = in_array($status, [MovementStatus::Approved, MovementStatus::Completed], true);
            $isRejected = $status === MovementStatus::Rejected;
            $isPending = $status === MovementStatus::Pending;
            $isLive = (bool) ($spec['live'] ?? false);

            $approvedAt = null;
            $submittedAt = null;
            $spbDate = null;
            $actualArrivalAt = null;
            $berthedAt = null;
            $actualDepartureAt = null;
            $liveDepartureAt = null;

            if ($isCompleted) {
                $approvedAt = $eventAt->copy()->subHours(10);
                $submittedAt = $eventAt->copy()->subHours(30);
                $spbDate = $approvedAt->toDateString();

                if ($type === MovementType::Arrival) {
                    $actualArrivalAt = $eventAt->copy()->addMinutes(20);
                    $berthedAt = $actualArrivalAt->copy()->addMinutes(40);
                    $actualDepartureAt = $berthedAt->copy()->addHours(6);
                } else {
                    $actualDepartureAt = $eventAt->copy()->addMinutes(15);
                    $berthedAt = $actualDepartureAt->copy()->subHours(7);
                    $actualArrivalAt = $berthedAt->copy()->subMinutes(40);
                }
            } elseif ($status === MovementStatus::Approved) {
                $approvedAt = now()->subHours(12);
                $submittedAt = now()->subHours(20);
                $spbDate = now()->toDateString();

                if ($isLive) {
                    $actualArrivalAt = now()->subHours((int) ($spec['live_ata_hours'] ?? 4));
                    $berthedAt = now()->subHours((int) ($spec['live_atb_hours'] ?? 3));
                    $liveDepartureAt = now()->addHours(8);
                }
            } elseif ($isPending) {
                $submittedAt = now()->subHours(4);
            } elseif ($isRejected) {
                $approvedAt = $eventAt->copy()->subHours(8);
                $submittedAt = $eventAt->copy()->subDay();
            } elseif ($status === MovementStatus::Cancelled) {
                $approvedAt = $eventAt->copy()->subDay();
                $submittedAt = $eventAt->copy()->subDays(2);
                $spbDate = $approvedAt->toDateString();
            }

            $rejectionReason = match ($spec['status']) {
                'rejected' => match ($spec['port']) {
                    'MKS' => 'Dokumen kelaiklautan belum diperbarui dan tidak sesuai masa berlaku.',
                    'BTH' => 'Jadwal tambat bertabrakan dengan kapal lain, mohon ajukan ulang.',
                    default => 'Manifest muatan tidak lengkap dan perlu diverifikasi ulang.',
                },
                'cancelled' => 'Pergerakan dibatalkan oleh agen karena perubahan jadwal pelayaran.',
                default => null,
            };

            VesselMovement::query()->updateOrCreate(
                ['spb_number' => $spbNumber],
                [
                    'vessel_id' => $vessel->id,
                    'port_id' => $ports[$portCode],
                    'origin_port_id' => $type === MovementType::Arrival
                        ? $ports[$routeAlternates[$portCode]]
                        : $ports[$portCode],
                    'destination_port_id' => $type === MovementType::Arrival
                        ? $ports[$portCode]
                        : $ports[$routeAlternates[$portCode]],
                    'berth_id' => $berths[$spec['berth'] ?? $berthByPort[$portCode]] ?? null,
                    'shipping_agency_id' => $vessel->shipping_agency_id,
                    'approved_by' => $isApproved ? $officer->id : ($isRejected ? $admin->id : null),
                    'reference_number' => $pkkNumber,
                    'spb_date' => $spbDate,
                    'movement_type' => $type->value,
                    'status' => $status->value,
                    'voyage_number' => $spec['voyage'],
                    'captain_name' => $vessel->master_name,
                    'arrival_at' => $type === MovementType::Arrival ? $eventAt : null,
                    'departure_at' => $liveDepartureAt ?? ($type === MovementType::Departure ? $eventAt : null),
                    'actual_arrival_at' => $actualArrivalAt,
                    'berthed_at' => $berthedAt,
                    'actual_departure_at' => $actualDepartureAt,
                    'crew_count' => $spec['crew'],
                    'passenger_count' => $spec['passengers'],
                    'cargo_description' => $spec['cargo'],
                    'cargo_tonnage' => $spec['tonnage'],
                    'purpose' => $spec['purpose'],
                    'notes' => $isCompleted ? 'Pergerakan selesai dan telah diverifikasi oleh petugas VTS.' : null,
                    'rejection_reason' => $rejectionReason,
                    'submitted_at' => $submittedAt,
                    'approved_at' => $approvedAt,
                ],
            );
        }
    }
}
