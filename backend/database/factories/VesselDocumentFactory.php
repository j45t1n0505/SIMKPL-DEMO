<?php

namespace Database\Factories;

use App\Enums\DocumentType;
use App\Models\Vessel;
use App\Models\VesselDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VesselDocument>
 */
class VesselDocumentFactory extends Factory
{
    protected $model = VesselDocument::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $issuedAt = now()->subMonths(2);

        return [
            'vessel_id' => Vessel::factory(),
            'vessel_movement_id' => null,
            'uploaded_by' => null,
            'type' => DocumentType::VesselCertificate->value,
            'title' => 'Sertifikat Kapal',
            'document_number' => fake()->unique()->bothify('DOC/####/????'),
            'file_path' => 'vessel-documents/sample-document.pdf',
            'file_name' => 'sertifikat-kapal.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 0,
            'issued_at' => $issuedAt->toDateString(),
            'expires_at' => $issuedAt->copy()->addYear()->toDateString(),
            'issued_by' => 'Kantor Kesyahbandaran dan Otoritas Pelabuhan',
            'status' => 'valid',
            'notes' => null,
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (): array => [
            'issued_at' => now()->subYears(2)->toDateString(),
            'expires_at' => now()->subMonth()->toDateString(),
        ]);
    }

    public function expiringSoon(): static
    {
        return $this->state(fn (): array => [
            'issued_at' => now()->subYear()->toDateString(),
            'expires_at' => now()->addDays(14)->toDateString(),
        ]);
    }

    public function ofType(DocumentType $type): static
    {
        return $this->state(fn (): array => [
            'type' => $type->value,
            'title' => $type->getLabel(),
        ]);
    }
}
