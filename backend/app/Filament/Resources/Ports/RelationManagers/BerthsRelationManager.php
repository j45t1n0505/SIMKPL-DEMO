<?php

namespace App\Filament\Resources\Ports\RelationManagers;

use App\Enums\BerthType;
use App\Filament\Resources\Berths\BerthResource;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BerthsRelationManager extends RelationManager
{
    protected static string $relationship = 'berths';

    protected static ?string $relatedResource = BerthResource::class;

    protected static ?string $title = 'Dermaga Pelabuhan';

    protected static ?bool $isLazyLoaded = false;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Dermaga')
                    ->icon('heroicon-o-rectangle-stack')
                    ->columns(2)
                    ->schema([
                        TextInput::make('code')
                            ->label('Kode Dermaga')
                            ->required()
                            ->maxLength(25)
                            ->unique(ignoreRecord: true)
                            ->placeholder('TJP-01'),
                        TextInput::make('name')
                            ->label('Nama Dermaga')
                            ->required()
                            ->maxLength(100)
                            ->placeholder('Dermaga Utara 01'),
                        Select::make('type')
                            ->label('Jenis Dermaga')
                            ->options(BerthType::class)
                            ->default(BerthType::Pier->value)
                            ->required()
                            ->native(false),
                        Toggle::make('is_active')
                            ->label('Dermaga Aktif')
                            ->default(true),
                    ]),
                Section::make('Spesifikasi Teknis')
                    ->icon('heroicon-o-wrench-screwdriver')
                    ->columns(3)
                    ->schema([
                        TextInput::make('length_m')
                            ->label('Panjang')
                            ->numeric()
                            ->minValue(0)
                            ->step('0.01')
                            ->suffix('m'),
                        TextInput::make('depth_m')
                            ->label('Kedalaman')
                            ->numeric()
                            ->minValue(0)
                            ->step('0.01')
                            ->suffix('m'),
                        TextInput::make('capacity_gt')
                            ->label('Kapasitas')
                            ->numeric()
                            ->minValue(0)
                            ->suffix('GT'),
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(3)
                            ->maxLength(2000)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
