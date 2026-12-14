<?php

namespace App\Models;

use App\Observers\PortObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ObservedBy(PortObserver::class)]
class Port extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'city',
        'province',
        'type',
        'latitude',
        'longitude',
        'address',
        'phone',
        'email',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_active' => 'boolean',
        ];
    }

    public function berths(): HasMany
    {
        return $this->hasMany(Berth::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(VesselMovement::class);
    }

    public function activeBerths(): HasMany
    {
        return $this->berths()->where('is_active', true);
    }

    public function getDisplayNameAttribute(): string
    {
        return "{$this->name} — {$this->city}";
    }

    public function getCoordinatesAttribute(): ?string
    {
        if ($this->latitude === null || $this->longitude === null) {
            return null;
        }

        return number_format((float) $this->latitude, 5).', '.number_format((float) $this->longitude, 5);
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
                ->orWhere('code', 'like', "%{$term}%")
                ->orWhere('city', 'like', "%{$term}%")
                ->orWhere('province', 'like', "%{$term}%");
        });
    }
}
