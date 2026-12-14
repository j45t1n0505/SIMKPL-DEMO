<?php

namespace App\Http\Resources\Api\V1;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Models\VesselDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin VesselDocument
 */
class VesselDocumentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $type = DocumentType::tryFrom((string) $this->type);
        $status = DocumentStatus::tryFrom((string) $this->status);

        return [
            'id' => $this->id,
            'vessel_id' => $this->vessel_id,
            'vessel_movement_id' => $this->vessel_movement_id,
            'type' => $this->type,
            'type_label' => $type?->getLabel() ?? ucfirst((string) $this->type),
            'title' => $this->title,
            'document_number' => $this->document_number,
            'file_name' => $this->file_name,
            'mime_type' => $this->mime_type,
            'file_size' => $this->file_size,
            'file_size_label' => $this->file_size_for_humans,
            'issued_at' => $this->issued_at?->toDateString(),
            'expires_at' => $this->expires_at?->toDateString(),
            'issued_by' => $this->issued_by,
            'status' => $this->status,
            'status_label' => $status?->getLabel() ?? ucfirst((string) $this->status),
            'notes' => $this->notes,
            'download_url' => route('api.v1.vessel-documents.download', ['vesselDocument' => $this->id], false),
            'uploaded_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
