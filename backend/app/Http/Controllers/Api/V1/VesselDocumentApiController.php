<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\VesselDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class VesselDocumentApiController extends Controller
{
    use ApiResponse;

    public function download(VesselDocument $vesselDocument): BinaryFileResponse|JsonResponse
    {
        $this->authorize('download', $vesselDocument);

        $disk = Storage::disk('local');

        if (blank($vesselDocument->file_path) || ! $disk->exists($vesselDocument->file_path)) {
            return $this->error('Berkas dokumen tidak ditemukan pada penyimpanan server.', 404);
        }

        $name = $vesselDocument->file_name ?: basename((string) $vesselDocument->file_path);

        if (! str_ends_with(mb_strtolower($name), '.pdf') && mb_strtolower((string) $vesselDocument->mime_type) === 'application/pdf') {
            $name .= '.pdf';
        }

        $name = str_replace(['/', '\\', '"'], '-', $name);

        return response()->download($disk->path($vesselDocument->file_path), $name, [
            'Content-Type' => $vesselDocument->mime_type ?: 'application/octet-stream',
        ]);
    }
}
