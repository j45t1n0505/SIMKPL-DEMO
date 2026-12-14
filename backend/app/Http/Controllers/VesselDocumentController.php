<?php

namespace App\Http\Controllers;

use App\Models\VesselDocument;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class VesselDocumentController extends Controller
{
    use AuthorizesRequests;

    public function preview(VesselDocument $document): BinaryFileResponse
    {
        $this->authorize('preview', $document);

        $disk = Storage::disk('local');

        abort_unless(filled($document->file_path) && $disk->exists($document->file_path), 404, 'Berkas dokumen tidak ditemukan.');

        return response()->file($disk->path($document->file_path), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$this->safeFileName($document).'"',
        ]);
    }

    public function download(VesselDocument $document): BinaryFileResponse
    {
        $this->authorize('download', $document);

        $disk = Storage::disk('local');

        abort_unless(filled($document->file_path) && $disk->exists($document->file_path), 404, 'Berkas dokumen tidak ditemukan.');

        return response()->download($disk->path($document->file_path), $this->safeFileName($document), [
            'Content-Type' => $document->mime_type ?: 'application/pdf',
        ]);
    }

    private function safeFileName(VesselDocument $document): string
    {
        $name = $document->file_name ?: basename((string) $document->file_path);

        if (! str_ends_with(mb_strtolower($name), '.pdf')) {
            $name .= '.pdf';
        }

        return str_replace(['/', '\\', '"'], '-', $name);
    }
}
