<?php

namespace App\Filament\Resources\ShippingAgencies\Schemas;

use App\Models\ShippingAgency;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ShippingAgencyInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Profil Agen Pelayaran')
                    ->icon('heroicon-o-building-storefront')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('code')->label('Kode')->badge()->color('info')->copyable(),
                        TextEntry::make('name')->label('Nama Perusahaan')->weight('bold')->size('lg')->columnSpan(2),
                        TextEntry::make('npwp')->label('NPWP')->placeholder('-'),
                        TextEntry::make('contact_person')->label('Kontak')->placeholder('-'),
                        TextEntry::make('is_active')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                            ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                        TextEntry::make('phone')->label('Telepon')->icon('heroicon-o-phone')->placeholder('-'),
                        TextEntry::make('email')->label('Email')->icon('heroicon-o-envelope')->placeholder('-')->copyable(),
                        TextEntry::make('city')->label('Kota'),
                        TextEntry::make('province')->label('Provinsi'),
                        TextEntry::make('address')->label('Alamat')->columnSpanFull()->placeholder('-'),
                        TextEntry::make('notes')->label('Catatan')->columnSpanFull()->placeholder('-'),
                    ]),
                Section::make('Ringkasan Operasional')
                    ->icon('heroicon-o-chart-bar')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('vessels_count')
                            ->label('Kapal Terdaftar')
                            ->state(fn (ShippingAgency $record): int => $record->vessels()->count())
                            ->numeric()
                            ->size('lg')
                            ->weight('bold'),
                        TextEntry::make('movements_count')
                            ->label('Total Pergerakan')
                            ->state(fn (ShippingAgency $record): int => $record->movements()->count())
                            ->numeric(),
                        TextEntry::make('documents_count')
                            ->label('Dokumen Kapal')
                            ->state(fn (ShippingAgency $record): int => $record->documents()->count())
                            ->numeric(),
                    ]),
                Section::make('Kapal Terdaftar')
                    ->icon('heroicon-o-paper-airplane')
                    ->collapsible()
                    ->schema([
                        RepeatableEntry::make('vessels')
                            ->hiddenLabel()
                            ->placeholder('Belum ada kapal terdaftar.')
                            ->columns(4)
                            ->schema([
                                TextEntry::make('name')->label('Kapal')->weight('semibold'),
                                TextEntry::make('imo_number')->label('IMO')->placeholder('-'),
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
