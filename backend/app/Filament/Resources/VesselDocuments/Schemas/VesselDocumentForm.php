<?php

namespace App\Filament\Resources\VesselDocuments\Schemas;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Models\Vessel;
use App\Models\VesselMovement;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class VesselDocumentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Dokumen')
                    ->icon('heroicon-o-document-text')
                    ->columns(2)
                    ->schema([
                        Hidden::make('uploaded_by')
                            ->default(fn (): ?int => auth()->id()),
                        Select::make('vessel_id')
                            ->label('Kapal')
                            ->relationship('vessel', 'name')
                            ->getOptionLabelFromRecordUsing(fn (Vessel $record): string => $record->display_name)
                            ->searchable(['name', 'imo_number'])
                            ->preload()
                            ->required()
                            ->native(false),
                        Select::make('vessel_movement_id')
                            ->label('Terkait Pergerakan')
                            ->relationship('movement', 'spb_number')
                            ->getOptionLabelFromRecordUsing(fn (VesselMovement $record): string => "{$record->spb_number} — {$record->vessel?->name}")
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->placeholder('Tidak terkait pergerakan tertentu'),
                        TextInput::make('title')
                            ->label('Judul Dokumen')
                            ->required()
                            ->maxLength(150)
                            ->placeholder('Surat Persetujuan Berlayar'),
                        TextInput::make('document_number')
                            ->label('Nomor Dokumen')
                            ->required()
                            ->maxLength(80)
                            ->placeholder('SPB/TJP/2026/0001'),
                        Select::make('type')
                            ->label('Jenis Dokumen')
                            ->options(DocumentType::class)
                            ->required()
                            ->native(false),
                        TextInput::make('issued_by')
                            ->label('Diterbitkan Oleh')
                            ->maxLength(150)
                            ->placeholder('Kantor Kesyahbandaran dan Otoritas Pelabuhan'),
                        DatePicker::make('issued_at')
                            ->label('Tanggal Terbit')
                            ->native(false)
                            ->displayFormat('d M Y'),
                        DatePicker::make('expires_at')
                            ->label('Tanggal Berakhir')
                            ->native(false)
                            ->displayFormat('d M Y')
                            ->afterOrEqual('issued_at')
                            ->helperText('Status dokumen dihitung otomatis dari tanggal berakhir.'),
                        Select::make('status')
                            ->label('Status')
                            ->options(DocumentStatus::class)
                            ->default(DocumentStatus::Valid->value)
                            ->native(false)
                            ->helperText('Pilih "Dicabut" untuk membatalkan dokumen; status lainnya dihitung otomatis.'),
                    ]),
                Section::make('Berkas Dokumen')
                    ->icon('heroicon-o-paper-clip')
                    ->columns(2)
                    ->schema([
                        FileUpload::make('file_path')
                            ->label('Berkas PDF')
                            ->disk('local')
                            ->directory('vessel-documents')
                            ->visibility('private')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize(10240)
                            ->storeFileNamesIn('file_name')
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->helperText('Format PDF, maksimal 10 MB.')
                            ->columnSpanFull(),
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(4)
                            ->maxLength(2000)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
