<?php

namespace App\Support;

use App\Enums\MovementStatus;
use App\Models\VesselMovement;

/**
 * Single source of truth for the five voyage phases used by the VTS client.
 *
 * The progress values intentionally mirror the boarding-pass route animation:
 * scheduled 10%, anchored 30%, berthed 55%, cleared 85%, departed 100%.
 */
final class VoyageTelemetry
{
    /**
     * @return array{
     *     phase: string,
     *     label: string,
     *     progress: int,
     *     tone: string,
     *     caption: string
     * }
     */
    public static function phase(VesselMovement $movement): array
    {
        $status = $movement->status instanceof MovementStatus
            ? $movement->status
            : MovementStatus::tryFrom((string) $movement->status);

        if ($status === MovementStatus::Cancelled) {
            return self::make('cancelled', 'Dibatalkan', 0, 'alert', 'Pergerakan dibatalkan oleh operator.');
        }

        if ($status === MovementStatus::Rejected) {
            return self::make('cancelled', 'Ditolak', 0, 'alert', 'Pengajuan SPB ditolak dan perlu diperbaiki.');
        }

        if ($status === MovementStatus::Completed || $movement->actual_departure_at !== null) {
            return self::make('departed', 'Berangkat', 100, 'spb', 'Kapal telah meninggalkan pelabuhan.');
        }

        if ($movement->berthed_at !== null) {
            return self::make('cleared', 'SPB Terbit', 85, 'spb', 'Kapal sandar dan dokumen SPB telah diterbitkan.');
        }

        if ($movement->actual_arrival_at !== null) {
            return self::make('berthed', 'Sandar', 55, 'radar', 'Kapal tiba dan menuju dermaga.');
        }

        if ($status === MovementStatus::Approved) {
            return self::make('anchored', 'Anchorage', 30, 'harbor', 'SPB terbit, kapal menuju area anchorage.');
        }

        return self::make('scheduled', 'Jadwal Masuk', 10, 'radar', 'Menunggu verifikasi dan penerbitan SPB.');
    }

    /**
     * Determine the single next quick action for a movement.
     */
    public static function nextQuickAction(VesselMovement $movement): ?string
    {
        $status = $movement->status instanceof MovementStatus
            ? $movement->status
            : MovementStatus::tryFrom((string) $movement->status);

        if ($status === null) {
            return null;
        }

        if (in_array($status, [MovementStatus::Draft, MovementStatus::Pending], true)) {
            return 'approve';
        }

        if ($status !== MovementStatus::Approved) {
            return null;
        }

        if ($movement->actual_arrival_at === null) {
            return 'mark_arrived';
        }

        if ($movement->berthed_at === null) {
            return 'mark_berthed';
        }

        if ($movement->actual_departure_at === null) {
            return 'mark_departed';
        }

        return null;
    }

    /**
     * @return array{
     *     action: string,
     *     label: string,
     *     description: string,
     *     tone: string,
     *     icon: string,
     *     next_phase: string,
     *     next_progress: int
     * }|null
     */
    public static function quickAction(VesselMovement $movement, bool $canUpdate, bool $canApprove): ?array
    {
        $action = self::nextQuickAction($movement);

        if ($action === null) {
            return null;
        }

        if ($action === 'approve' ? ! $canApprove : ! $canUpdate) {
            return null;
        }

        return match ($action) {
            'approve' => [
                'action' => 'approve',
                'label' => 'Terbitkan SPB',
                'description' => 'Setujui pengajuan dan terbitkan Surat Persetujuan Berlayar.',
                'tone' => 'harbor',
                'icon' => 'shield-check',
                'next_phase' => 'anchored',
                'next_progress' => 30,
            ],
            'mark_arrived' => [
                'action' => 'mark_arrived',
                'label' => 'Catat ATA',
                'description' => 'Catat waktu tiba aktual kapal di perairan pelabuhan.',
                'tone' => 'radar',
                'icon' => 'anchor',
                'next_phase' => 'berthed',
                'next_progress' => 55,
            ],
            'mark_berthed' => [
                'action' => 'mark_berthed',
                'label' => 'Catat ATB',
                'description' => 'Catat waktu tambat aktual kapal pada dermaga.',
                'tone' => 'radar',
                'icon' => 'ship',
                'next_phase' => 'cleared',
                'next_progress' => 85,
            ],
            'mark_departed' => [
                'action' => 'mark_departed',
                'label' => 'Catat ATD',
                'description' => 'Catat keberangkatan aktual dan selesaikan pergerakan.',
                'tone' => 'spb',
                'icon' => 'navigation',
                'next_phase' => 'departed',
                'next_progress' => 100,
            ],
            default => null,
        };
    }

    /**
     * @return array{phase: string, label: string, progress: int, tone: string, caption: string}
     */
    private static function make(string $phase, string $label, int $progress, string $tone, string $caption): array
    {
        return [
            'phase' => $phase,
            'label' => $label,
            'progress' => $progress,
            'tone' => $tone,
            'caption' => $caption,
        ];
    }
}
