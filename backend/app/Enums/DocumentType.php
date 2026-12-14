<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum DocumentType: string implements HasColor, HasIcon, HasLabel
{
    case SailingPermit = 'surat_persetujuan_berlayar';
    case VesselCertificate = 'sertifikat_kapal';
    case Seaworthiness = 'sertifikat_kelaiklautan';
    case CrewList = 'daftar_abk';
    case CargoManifest = 'manifest_muatan';
    case HealthCertificate = 'surat_kesehatan_kapal';
    case NationalityCertificate = 'sertifikat_kebangsaan';
    case Other = 'lainnya';

    public function getLabel(): string
    {
        return match ($this) {
            self::SailingPermit => 'Surat Persetujuan Berlayar',
            self::VesselCertificate => 'Sertifikat Kapal',
            self::Seaworthiness => 'Sertifikat Kelaiklautan',
            self::CrewList => 'Daftar ABK',
            self::CargoManifest => 'Manifest Muatan',
            self::HealthCertificate => 'Surat Kesehatan Kapal',
            self::NationalityCertificate => 'Sertifikat Kebangsaan',
            self::Other => 'Dokumen Lainnya',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::SailingPermit => 'info',
            self::VesselCertificate => 'success',
            self::Seaworthiness => 'warning',
            self::CrewList => 'primary',
            self::CargoManifest => 'gray',
            self::HealthCertificate => 'success',
            self::NationalityCertificate => 'info',
            self::Other => 'gray',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::SailingPermit => 'heroicon-o-document-check',
            self::VesselCertificate => 'heroicon-o-identification',
            self::Seaworthiness => 'heroicon-o-shield-check',
            self::CrewList => 'heroicon-o-users',
            self::CargoManifest => 'heroicon-o-clipboard-document-list',
            self::HealthCertificate => 'heroicon-o-heart',
            self::NationalityCertificate => 'heroicon-o-flag',
            self::Other => 'heroicon-o-document',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case): array => [$case->value => $case->getLabel()])
            ->all();
    }
}
