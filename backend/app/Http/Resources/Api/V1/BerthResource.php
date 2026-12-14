<?php

namespace App\Http\Resources\Api\V1;

use App\Enums\BerthType;
use App\Models\Berth;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Berth
 */
class BerthResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $type = BerthType::tryFrom((string) $this->type);
        $availability = $this->availability_status;

        return [
            'id' => $this->id,
            'port_id' => $this->port_id,
            'port' => $this->whenLoaded('port', fn () => new PortResource($this->port)),
            'code' => $this->code,
            'name' => $this->name,
            'type' => $this->type,
            'type_label' => $type?->getLabel() ?? ucfirst((string) $this->type),
            'length_m' => $this->length_m !== null ? (float) $this->length_m : null,
            'depth_m' => $this->depth_m !== null ? (float) $this->depth_m : null,
            'capacity_gt' => $this->capacity_gt,
            'is_active' => (bool) $this->is_active,
            'notes' => $this->notes,
            'display_name' => $this->display_name,
            'availability_status' => $availability,
            'availability_label' => $this->availability_label,
            'current_movement' => $this->whenLoaded('currentMovement', fn () => $this->currentMovement === null ? null : [
                'id' => $this->currentMovement->id,
                'reference_number' => $this->currentMovement->reference_number,
                'vessel_name' => $this->currentMovement->vessel?->name,
                'berthed_at' => $this->currentMovement->berthed_at?->toIso8601String(),
                'departure_at' => $this->currentMovement->departure_at?->toIso8601String(),
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
