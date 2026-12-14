<?php

namespace App\Models;

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Observers\VesselMovementObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

#[ObservedBy(VesselMovementObserver::class)]
class VesselMovement extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'vessel_id',
        'port_id',
        'origin_port_id',
        'destination_port_id',
        'berth_id',
        'shipping_agency_id',
        'approved_by',
        'reference_number',
        'spb_number',
        'spb_date',
        'movement_type',
        'status',
        'voyage_number',
        'captain_name',
        'arrival_at',
        'departure_at',
        'actual_arrival_at',
        'actual_departure_at',
        'berthed_at',
        'crew_count',
        'passenger_count',
        'cargo_description',
        'cargo_tonnage',
        'purpose',
        'notes',
        'rejection_reason',
        'submitted_at',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'movement_type' => MovementType::class,
            'status' => MovementStatus::class,
            'spb_date' => 'date',
            'arrival_at' => 'datetime',
            'departure_at' => 'datetime',
            'actual_arrival_at' => 'datetime',
            'actual_departure_at' => 'datetime',
            'berthed_at' => 'datetime',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'crew_count' => 'integer',
            'passenger_count' => 'integer',
            'cargo_tonnage' => 'decimal:2',
        ];
    }

    protected $attributes = [
        'status' => 'draft',
        'movement_type' => 'arrival',
        'crew_count' => 0,
        'passenger_count' => 0,
    ];

    public function vessel(): BelongsTo
    {
        return $this->belongsTo(Vessel::class);
    }

    public function port(): BelongsTo
    {
        return $this->belongsTo(Port::class);
    }

    public function berth(): BelongsTo
    {
        return $this->belongsTo(Berth::class);
    }

    public function originPort(): BelongsTo
    {
        return $this->belongsTo(Port::class, 'origin_port_id');
    }

    public function destinationPort(): BelongsTo
    {
        return $this->belongsTo(Port::class, 'destination_port_id');
    }

    public function shippingAgency(): BelongsTo
    {
        return $this->belongsTo(ShippingAgency::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(VesselDocument::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->status->getLabel();
    }

    public function getMovementTypeLabelAttribute(): string
    {
        return $this->movement_type->getLabel();
    }

    public function getScheduleAttribute(): ?string
    {
        $date = $this->movement_type === MovementType::Arrival
            ? $this->arrival_at
            : $this->departure_at;

        return $date?->translatedFormat('d M Y H:i');
    }

    public function getEtaAttribute(): ?Carbon
    {
        return $this->arrival_at;
    }

    public function getAtaAttribute(): ?Carbon
    {
        return $this->actual_arrival_at;
    }

    public function getAtbAttribute(): ?Carbon
    {
        return $this->berthed_at;
    }

    public function getEtdAttribute(): ?Carbon
    {
        return $this->departure_at;
    }

    public function getAtdAttribute(): ?Carbon
    {
        return $this->actual_departure_at;
    }

    public function getCargoTypeAttribute(): ?string
    {
        return $this->cargo_description;
    }

    public function getTonnageAttribute(): ?float
    {
        return $this->cargo_tonnage !== null ? (float) $this->cargo_tonnage : null;
    }

    public function getDurationAtBerthAttribute(): ?float
    {
        $departure = $this->actual_departure_at ?? $this->departure_at;

        if ($this->berthed_at === null || $departure === null) {
            return null;
        }

        return round($this->berthed_at->diffInMinutes($departure) / 60, 2);
    }

    public function getRouteLabelAttribute(): string
    {
        $origin = $this->originPort?->name;
        $destination = $this->destinationPort?->name;

        if (blank($origin) && blank($destination)) {
            return $this->port?->name ?? '-';
        }

        return ($origin ?: '—').' → '.($destination ?: '—');
    }

    public function isApproved(): bool
    {
        return in_array($this->status, [MovementStatus::Approved, MovementStatus::Completed], true);
    }

    public function isPending(): bool
    {
        return $this->status === MovementStatus::Pending;
    }

    public function canBeApproved(): bool
    {
        return $this->status->canBeApproved();
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', MovementStatus::Pending);
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->whereIn('status', [MovementStatus::Approved, MovementStatus::Completed]);
    }

    public function scopeArrivals(Builder $query): Builder
    {
        return $query->where('movement_type', MovementType::Arrival);
    }

    public function scopeDepartures(Builder $query): Builder
    {
        return $query->where('movement_type', MovementType::Departure);
    }

    public function scopeToday(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->whereDate('arrival_at', today())
                ->orWhereDate('departure_at', today());
        });
    }

    public function scopeThisMonth(Builder $query): Builder
    {
        return $query->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()]);
    }
}
