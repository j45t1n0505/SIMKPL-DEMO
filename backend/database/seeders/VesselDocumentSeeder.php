<?php

namespace Database\Seeders;

use App\Enums\DocumentType;
use App\Enums\MovementStatus;
use App\Models\Port;
use App\Models\User;
use App\Models\Vessel;
use App\Models\VesselDocument;
use App\Models\VesselMovement;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class VesselDocumentSeeder extends Seeder
{
    public function run(): void
    {
        $vessels = Vessel::query()->orderBy('id')->get()->values();
        $ports = Port::query()->orderBy('id')->get()->values();
        $officer = User::query()->where('email', 'officer@simkpl.test')->firstOrFail();
        $issuedBy = 'Kantor Kesyahbandaran dan Otoritas Pelabuhan';
        $issuerName = $officer->name;
        $issuerNip = '19780512 200312 1 004';
        $year = (int) now()->year;
        $counters = [];

        $baseTypes = [
            ['type' => DocumentType::Seaworthiness, 'prefix' => 'SKL', 'title' => 'Sertifikat Kelaiklautan', 'validMonths' => 9, 'issuedMonths' => 15],
            ['type' => DocumentType::VesselCertificate, 'prefix' => 'SKP', 'title' => 'Sertifikat Kapal', 'validMonths' => 18, 'issuedMonths' => 24],
            ['type' => DocumentType::NationalityCertificate, 'prefix' => 'SKB', 'title' => 'Sertifikat Kebangsaan', 'validMonths' => null, 'issuedMonths' => 36],
        ];

        foreach ($vessels as $index => $vessel) {
            $port = $ports[$index % $ports->count()];

            $documents = [];

            foreach ($baseTypes as $baseType) {
                $issuedAt = now()->subMonths($baseType['issuedMonths'])->startOfDay();
                $expiresAt = $baseType['validMonths'] !== null
                    ? $issuedAt->copy()->addMonths($baseType['validMonths'])
                    : null;

                $documents[] = [
                    'type' => $baseType['type'],
                    'prefix' => $baseType['prefix'],
                    'title' => $baseType['title'],
                    'issued_at' => $issuedAt,
                    'expires_at' => $expiresAt,
                    'movement' => null,
                ];
            }

            if ($index % 3 === 0) {
                $issuedAt = now()->subMonths(10)->startOfDay();
                $expiresAt = $index % 6 === 0
                    ? now()->subDays(10)->startOfDay()
                    : now()->addDays(20)->startOfDay();

                $documents[] = [
                    'type' => DocumentType::HealthCertificate,
                    'prefix' => 'SKK',
                    'title' => 'Surat Kesehatan Kapal',
                    'issued_at' => $issuedAt,
                    'expires_at' => $expiresAt,
                    'movement' => null,
                ];
            }

            foreach ($documents as $document) {
                $documentsKey = $document['prefix'].'-'.$port->code;
                $counters[$documentsKey] = ($counters[$documentsKey] ?? 0) + 1;
                $documentNumber = sprintf('%s/%s/%d/%03d', $document['prefix'], $port->code, $year, $counters[$documentsKey]);

                $this->writeDocument(
                    vessel: $vessel,
                    port: $port,
                    movement: null,
                    type: $document['type'],
                    title: $document['title'],
                    documentNumber: $documentNumber,
                    issuedAt: $document['issued_at'],
                    expiresAt: $document['expires_at'],
                    notes: 'Dokumen diterbitkan melalui SIMKPL dan diverifikasi oleh petugas kesyahbandaran.',
                    issuedBy: $issuedBy,
                    issuerName: $issuerName,
                    issuerNip: $issuerNip,
                    uploadedBy: $officer->id,
                );
            }
        }

        $movements = VesselMovement::query()
            ->with(['vessel', 'port'])
            ->whereIn('status', [MovementStatus::Approved, MovementStatus::Completed])
            ->orderBy('id')
            ->get();

        foreach ($movements as $movement) {
            $issuedAt = ($movement->spb_date ?? $movement->arrival_at ?? $movement->departure_at ?? now())->copy()->startOfDay();
            $expiresAt = $issuedAt->copy()->addDays(7);

            $this->writeDocument(
                vessel: $movement->vessel,
                port: $movement->port,
                movement: $movement,
                type: DocumentType::SailingPermit,
                title: 'Surat Persetujuan Berlayar',
                documentNumber: (string) $movement->spb_number,
                issuedAt: $issuedAt,
                expiresAt: $expiresAt,
                notes: 'SPB diterbitkan untuk voyage '.$movement->voyage_number.' dengan tujuan pelayaran sesuai dokumen manifest.',
                issuedBy: $issuedBy,
                issuerName: $issuerName,
                issuerNip: $issuerNip,
                uploadedBy: $officer->id,
            );
        }
    }

    private function writeDocument(
        Vessel $vessel,
        Port $port,
        ?VesselMovement $movement,
        DocumentType $type,
        string $title,
        string $documentNumber,
        Carbon $issuedAt,
        ?Carbon $expiresAt,
        string $notes,
        string $issuedBy,
        string $issuerName,
        string $issuerNip,
        int $uploadedBy,
    ): void {
        $path = sprintf(
            'vessel-documents/%d/%s.pdf',
            $vessel->id,
            Str::slug($documentNumber),
        );

        $pdf = Pdf::loadView('pdf.vessel-document', [
            'title' => $title,
            'documentNumber' => $documentNumber,
            'statusLabel' => 'Dokumen Resmi',
            'vesselName' => $vessel->name,
            'imo' => $vessel->imo_number ?: '-',
            'callSign' => $vessel->call_sign ?: '-',
            'flag' => $vessel->flag,
            'owner' => $vessel->owner_name ?: '-',
            'master' => $vessel->master_name ?: '-',
            'portName' => $port->name,
            'typeLabel' => $type->getLabel(),
            'issuedAt' => $issuedAt->translatedFormat('d F Y'),
            'expiresAt' => $expiresAt?->translatedFormat('d F Y') ?? 'Tidak berjangka',
            'movementNumber' => $movement?->spb_number,
            'notes' => $notes,
            'issuedBy' => $issuedBy,
            'issuerName' => $issuerName,
            'issuerNip' => $issuerNip,
            'generatedAt' => now()->translatedFormat('d F Y H:i'),
        ])->setPaper('a4', 'portrait');

        Storage::disk('local')->put($path, $pdf->output());

        VesselDocument::query()->updateOrCreate(
            ['document_number' => $documentNumber],
            [
                'vessel_id' => $vessel->id,
                'vessel_movement_id' => $movement?->id,
                'uploaded_by' => $uploadedBy,
                'type' => $type->value,
                'title' => $title,
                'file_path' => $path,
                'file_name' => Str::slug($title.' '.$vessel->name).'.pdf',
                'mime_type' => 'application/pdf',
                'file_size' => 0,
                'issued_at' => $issuedAt->toDateString(),
                'expires_at' => $expiresAt?->toDateString(),
                'issued_by' => $issuedBy,
                'notes' => $notes,
            ],
        );
    }
}
