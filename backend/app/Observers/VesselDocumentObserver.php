<?php

namespace App\Observers;

use App\Enums\DocumentStatus;
use App\Models\VesselDocument;
use Illuminate\Support\Facades\Storage;

class VesselDocumentObserver
{
    public function saving(VesselDocument $document): void
    {
        $document->document_number = trim((string) $document->document_number);
        $document->title = trim((string) $document->title);

        if (filled($document->file_path)) {
            $disk = Storage::disk('local');

            if ($disk->exists($document->file_path)) {
                $document->file_size = $disk->size($document->file_path);
                $document->mime_type = $disk->mimeType($document->file_path) ?: $document->mime_type;
                $document->file_name = $document->file_name ?: basename($document->file_path);
            }
        }

        $document->status = $this->resolveStatus($document);
    }

    public function updated(VesselDocument $document): void
    {
        if (! $document->wasChanged('file_path')) {
            return;
        }

        $oldPath = $document->getOriginal('file_path');

        if (filled($oldPath) && $oldPath !== $document->file_path) {
            Storage::disk('local')->delete($oldPath);
        }
    }

    public function forceDeleted(VesselDocument $document): void
    {
        if (filled($document->file_path)) {
            Storage::disk('local')->delete($document->file_path);
        }
    }

    private function resolveStatus(VesselDocument $document): string
    {
        $current = $document->status;

        if ($current === DocumentStatus::Revoked->value || $current === DocumentStatus::Revoked) {
            return DocumentStatus::Revoked->value;
        }

        if ($document->expires_at === null) {
            return DocumentStatus::Valid->value;
        }

        $expiresAt = $document->expires_at->copy()->endOfDay();

        if ($expiresAt->isPast()) {
            return DocumentStatus::Expired->value;
        }

        if ($expiresAt->lessThanOrEqualTo(now()->addDays(30)->endOfDay())) {
            return DocumentStatus::ExpiringSoon->value;
        }

        return DocumentStatus::Valid->value;
    }
}
