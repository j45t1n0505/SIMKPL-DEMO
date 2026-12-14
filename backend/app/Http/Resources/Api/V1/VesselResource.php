<?php

namespace App\Http\Resources\Api\V1;

use App\Enums\VesselType;
use App\Models\Vessel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Vessel
 */
class VesselResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $type = VesselType::tryFrom((string) $this->type);

        return [
            'id' => $this->id,
            'shipping_agency_id' => $this->shipping_agency_id,
            'shipping_agency' => $this->whenLoaded('shippingAgency', fn () => new ShippingAgencyResource($this->shippingAgency)),
            'name' => $this->name,
            'registration_number' => $this->registration_number,
            'imo_number' => $this->imo_number,
            'mmsi' => $this->mmsi,
            'call_sign' => $this->call_sign,
            'flag' => $this->flag,
            'type' => $this->type,
            'type_label' => $type?->getLabel() ?? ucfirst((string) $this->type),
            'gross_tonnage' => $this->gross_tonnage !== null ? (float) $this->gross_tonnage : null,
            'net_tonnage' => $this->net_tonnage !== null ? (float) $this->net_tonnage : null,
            'length_overall' => $this->length_overall !== null ? (float) $this->length_overall : null,
            'breadth' => $this->breadth !== null ? (float) $this->breadth : null,
            'depth' => $this->depth !== null ? (float) $this->depth : null,
            'year_built' => $this->year_built,
            'owner_name' => $this->owner_name,
            'master_name' => $this->master_name,
            'is_active' => (bool) $this->is_active,
            'display_name' => $this->display_name,
            'notes' => $this->notes,
            'movements_count' => $this->whenCounted('movements'),
            'documents_count' => $this->whenCounted('documents'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
