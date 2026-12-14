<?php

namespace App\Services;

use App\Models\VesselDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class VesselDocumentService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?UploadedFile $file = null, ?int $userId = null): VesselDocument
    {
        return DB::transaction(function () use ($data, $file, $userId): VesselDocument {
            $data['uploaded_by'] = $data['uploaded_by'] ?? $userId;

            if ($file !== null) {
                $data = array_merge($data, $this->storeFile($file, (int) $data['vessel_id']));
            }

            return VesselDocument::create($data);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(VesselDocument $document, array $data, ?UploadedFile $file = null): VesselDocument
    {
        return DB::transaction(function () use ($document, $data, $file): VesselDocument {
            $oldPath = $document->file_path;

            if ($file !== null) {
                $data = array_merge($data, $this->storeFile($file, $document->vessel_id));
            }

            $document->update($data);

            if ($file !== null && $oldPath && $oldPath !== $document->file_path) {
                Storage::disk('local')->delete($oldPath);
            }

            return $document->refresh();
        });
    }

    public function delete(VesselDocument $document): void
    {
        DB::transaction(fn () => $document->delete());
    }

    public function forceDelete(VesselDocument $document): void
    {
        DB::transaction(function () use ($document): void {
            $path = $document->file_path;
            $document->forceDelete();

            if ($path) {
                Storage::disk('local')->delete($path);
            }
        });
    }

    /**
     * @return array{file_path: string, file_name: string, mime_type: string, file_size: int}
     */
    private function storeFile(UploadedFile $file, int $vesselId): array
    {
        $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        $fileName = ($name ?: 'dokumen').'-'.now()->format('YmdHis').'.'.$file->getClientOriginalExtension();
        $path = $file->storeAs("vessel-documents/{$vesselId}", $fileName, 'local');

        return [
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType() ?: 'application/pdf',
            'file_size' => $file->getSize() ?: 0,
        ];
    }
}
