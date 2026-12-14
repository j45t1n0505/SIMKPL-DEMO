<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Observers\VesselDocumentObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ObservedBy(VesselDocumentObserver::class)]
class VesselDocument extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'vessel_id',
        'vessel_movement_id',
        'uploaded_by',
        'type',
        'title',
        'document_number',
        'file_path',
        'file_name',
        'mime_type',
        'file_size',
        'issued_at',
        'expires_at',
        'issued_by',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'type' => DocumentType::class,
            'status' => DocumentStatus::class,
            'file_size' => 'integer',
            'issued_at' => 'date',
            'expires_at' => 'date',
        ];
    }

    public function vessel(): BelongsTo
    {
        return $this->belongsTo(Vessel::class);
    }

    public function movement(): BelongsTo
    {
        return $this->belongsTo(VesselMovement::class, 'vessel_movement_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getDownloadUrlAttribute(): string
    {
        return route('documents.download', $this);
    }

    public function getPreviewUrlAttribute(): string
    {
        return route('documents.preview', $this);
    }

    public function getFileSizeForHumansAttribute(): string
    {
        $bytes = max((int) $this->file_size, 0);
        $units = ['B', 'KB', 'MB', 'GB'];

        $power = $bytes > 0 ? floor(log($bytes, 1024)) : 0;
        $power = (int) min($power, count($units) - 1);

        return number_format($bytes / (1024 ** $power), $power === 0 ? 0 : 1).' '.$units[$power];
    }

    public function scopeForVessel(Builder $query, int $vesselId): Builder
    {
        return $query->where('vessel_id', $vesselId);
    }

    public function scopeExpiringSoon(Builder $query): Builder
    {
        return $query->whereNotNull('expires_at')
            ->whereBetween('expires_at', [now()->toDateString(), now()->addDays(30)->toDateString()]);
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query->whereNotNull('expires_at')
            ->whereDate('expires_at', '<', now()->toDateString());
    }

    public function scopeValid(Builder $query): Builder
    {
        return $query->where('status', 'valid');
    }
}
