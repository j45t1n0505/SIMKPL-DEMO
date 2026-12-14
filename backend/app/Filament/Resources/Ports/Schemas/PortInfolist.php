<?php

namespace App\Filament\Resources\Ports\Schemas;

use App\Models\Port;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PortInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Profil Pelabuhan')
                    ->icon('heroicon-o-building-office-2')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('code')
                            ->label('Kode')
                            ->badge()
                            ->color('info')
                            ->copyable(),
                        TextEntry::make('name')
                            ->label('Nama Pelabuhan')
                            ->weight('bold')
                            ->size('lg')
                            ->columnSpan(2),
                        TextEntry::make('type')
                            ->label('Jenis')
                            ->badge(),
                        TextEntry::make('city')
                            ->label('Kota/Kabupaten'),
                        TextEntry::make('province')
                            ->label('Provinsi'),
                        TextEntry::make('coordinates')
                            ->label('Koordinat')
                            ->placeholder('Belum diisi'),
                        TextEntry::make('phone')
                            ->label('Telepon')
                            ->placeholder('-')
                            ->icon('heroicon-o-phone'),
                        TextEntry::make('email')
                            ->label('Email')
                            ->placeholder('-')
                            ->icon('heroicon-o-envelope')
                            ->copyable(),
                        TextEntry::make('is_active')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                            ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                        TextEntry::make('address')
                            ->label('Alamat')
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('description')
                            ->label('Deskripsi')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ]),
                Grid::make(3)
                    ->schema([
                        Section::make('Statistik Dermaga')
                            ->icon('heroicon-o-rectangle-stack')
                            ->schema([
                                TextEntry::make('berths_count')
                                    ->label('Total Dermaga')
                                    ->state(fn (Port $record): int => $record->berths()->count())
                                    ->numeric()
                                    ->size('lg')
                                    ->weight('bold'),
                                TextEntry::make('active_berths_count')
                                    ->label('Dermaga Aktif')
                                    ->state(fn (Port $record): int => $record->berths()->where('is_active', true)->count())
                                    ->numeric(),
                            ]),
                        Section::make('Statistik Pergerakan')
                            ->icon('heroicon-o-arrow-path')
                            ->schema([
                                TextEntry::make('movements_count')
                                    ->label('Total Pergerakan')
                                    ->state(fn (Port $record): int => $record->movements()->count())
                                    ->numeric()
                                    ->size('lg')
                                    ->weight('bold'),
                                TextEntry::make('pending_movements_count')
                                    ->label('Menunggu SPB')
                                    ->state(fn (Port $record): int => $record->movements()->pending()->count())
                                    ->badge()
                                    ->color('warning'),
                            ]),
                        Section::make('Audit')
                            ->icon('heroicon-o-clock')
                            ->schema([
                                TextEntry::make('created_at')->label('Dibuat')->dateTime('d M Y H:i'),
                                TextEntry::make('updated_at')->label('Diperbarui')->dateTime('d M Y H:i'),
                                TextEntry::make('deleted_at')->label('Diarsipkan')->dateTime('d M Y H:i')->placeholder('Tidak diarsipkan'),
                            ]),
                    ]),
                Section::make('Dermaga Terdaftar')
                    ->icon('heroicon-o-rectangle-stack')
                    ->collapsible()
                    ->schema([
                        RepeatableEntry::make('berths')
                            ->hiddenLabel()
                            ->placeholder('Belum ada dermaga terdaftar.')
                            ->columns(4)
                            ->schema([
                                TextEntry::make('code')->label('Kode')->badge()->color('gray'),
                                TextEntry::make('name')->label('Nama Dermaga')->weight('semibold'),
                                TextEntry::make('type')->label('Jenis')->badge(),
                                TextEntry::make('is_active')
                                    ->label('Status')
                                    ->badge()
                                    ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                            ]),
                    ]),
            ]);
    }
}
