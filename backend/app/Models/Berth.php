<?php

namespace App\Models;

use App\Enums\MovementStatus;
use App\Observers\BerthObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ObservedBy(BerthObserver::class)]
class Berth extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'port_id',
        'code',
        'name',
        'type',
        'length_m',
        'depth_m',
        'capacity_gt',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'length_m' => 'decimal:2',
            'depth_m' => 'decimal:2',
            'capacity_gt' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function port(): BelongsTo
    {
        return $this->belongsTo(Port::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(VesselMovement::class);
    }

    public function currentMovement(): HasOne
    {
        return $this->hasOne(VesselMovement::class)
            ->where('status', MovementStatus::Approved->value)
            ->whereNotNull('berthed_at')
            ->whereNull('actual_departure_at')
            ->latestOfMany('berthed_at');
    }

    public function getAvailabilityStatusAttribute(): string
    {
        if (! $this->is_active) {
            return 'maintenance';
        }

        return $this->currentMovement !== null ? 'occupied' : 'available';
    }

    public function getAvailabilityLabelAttribute(): string
    {
        return match ($this->availability_status) {
            'occupied' => 'Occupied',
            'maintenance' => 'Maintenance',
            default => 'Available',
        };
    }

    public function getDisplayNameAttribute(): string
    {
        return "{$this->name} ({$this->code})";
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
