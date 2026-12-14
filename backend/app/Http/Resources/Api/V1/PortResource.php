<?php

namespace App\Http\Resources\Api\V1;

use App\Enums\PortType;
use App\Models\Port;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Port
 */
class PortResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $type = PortType::tryFrom((string) $this->type);

        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'city' => $this->city,
            'province' => $this->province,
            'type' => $this->type,
            'type_label' => $type?->getLabel() ?? ucfirst((string) $this->type),
            'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            'coordinates' => $this->coordinates,
            'address' => $this->address,
            'phone' => $this->phone,
            'email' => $this->email,
            'description' => $this->description,
            'is_active' => (bool) $this->is_active,
            'display_name' => $this->display_name,
            'berths_count' => $this->whenCounted('berths'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
