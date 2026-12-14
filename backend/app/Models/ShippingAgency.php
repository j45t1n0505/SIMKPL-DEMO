<?php

namespace App\Models;

use App\Observers\ShippingAgencyObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ObservedBy(ShippingAgencyObserver::class)]
class ShippingAgency extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'npwp',
        'address',
        'city',
        'province',
        'phone',
        'email',
        'contact_person',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function vessels(): HasMany
    {
        return $this->hasMany(Vessel::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(VesselMovement::class);
    }

    public function documents(): HasManyThrough
    {
        return $this->hasManyThrough(VesselDocument::class, Vessel::class);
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
