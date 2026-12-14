<?php

namespace App\Models;

use App\Observers\VesselObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ObservedBy(VesselObserver::class)]
class Vessel extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'shipping_agency_id',
        'name',
        'registration_number',
        'imo_number',
        'mmsi',
        'call_sign',
        'flag',
        'type',
        'gross_tonnage',
        'net_tonnage',
        'length_overall',
        'breadth',
        'depth',
        'year_built',
        'owner_name',
        'master_name',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'gross_tonnage' => 'decimal:2',
            'net_tonnage' => 'decimal:2',
            'length_overall' => 'decimal:2',
            'breadth' => 'decimal:2',
            'depth' => 'decimal:2',
            'year_built' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function shippingAgency(): BelongsTo
    {
        return $this->belongsTo(ShippingAgency::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(VesselMovement::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(VesselDocument::class);
    }

    public function latestMovement()
    {
        return $this->hasOne(VesselMovement::class)->latestOfMany();
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->imo_number
            ? "{$this->name} (IMO {$this->imo_number})"
            : $this->name;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('name', 'like', "%{$term}%")
                ->orWhere('imo_number', 'like', "%{$term}%")
                ->orWhere('call_sign', 'like', "%{$term}%")
                ->orWhere('registration_number', 'like', "%{$term}%");
        });
    }
}
