<?php

namespace App\Filament\Resources\VesselDocuments\RelationManagers;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Filament\Resources\VesselDocuments\VesselDocumentResource;
use App\Models\VesselMovement;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DocumentsRelationManager extends RelationManager
{
    protected static string $relationship = 'documents';

    protected static ?string $relatedResource = VesselDocumentResource::class;

    protected static ?string $title = 'Dokumen Kapal';

    protected static ?bool $isLazyLoaded = false;

    public function form(Schema $schema): Schema
    {
        $owner = $this->getOwnerRecord();
        $isMovement = $owner instanceof VesselMovement;
        $vesselId = $isMovement ? $owner->vessel_id : $owner->getKey();

        return $schema
            ->components([
                Hidden::make('vessel_id')
                    ->default($vesselId),
                Hidden::make('vessel_movement_id')
                    ->default($isMovement ? $owner->getKey() : null),
                Hidden::make('uploaded_by')
                    ->default(fn (): ?int => auth()->id()),
                Section::make('Informasi Dokumen')
                    ->icon('heroicon-o-document-text')
                    ->columns(2)
                    ->schema([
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
                            ->directory("vessel-documents/{$vesselId}")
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
