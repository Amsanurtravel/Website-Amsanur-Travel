<?php

namespace App\Filament\Resources\FaqItems\Schemas;

use App\Models\FaqItem;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FaqItemForm
{
    public static function configure(Schema $schema): Schema
    {
        $anchored = fn (?FaqItem $record): bool => (bool) $record?->anchor;

        return $schema
            ->components([
                Callout::make('Pertanyaan ini dipakai tautan "Cek keaslian izin"')
                    ->description('Tautan di bagian atas dan bawah setiap halaman membuka pertanyaan ini. Isinya boleh diubah, tapi pertanyaan ini tidak bisa dipindah, disembunyikan, atau dihapus.')
                    ->info()
                    ->visible($anchored)
                    ->columnSpanFull(),

                Section::make('Tanya jawab')
                    ->columnSpanFull()
                    ->schema([
                        Select::make('page')
                            ->label('Tampil di halaman')
                            ->options(FaqItem::PAGES)
                            ->default('home')
                            ->required()
                            ->native(false)
                            ->disabled($anchored)
                            ->dehydrated(fn (?FaqItem $record): bool => ! $record?->anchor),
                        TextInput::make('question')
                            ->label('Pertanyaan')
                            ->required()
                            ->maxLength(200)
                            ->helperText('Tulis seperti yang ditanyakan calon jemaah, mis. "Apakah bisa membayar dengan cicilan?"'),
                        Textarea::make('answer')
                            ->label('Jawaban')
                            ->required()
                            ->rows(6)
                            ->maxLength(2000)
                            ->helperText('Jawaban juga dibaca Google. Tulis yang pasti saja: jangan menjanjikan harga, kuota, atau jadwal yang belum tetap. Baris kosong memisahkan paragraf.'),
                        Toggle::make('is_published')
                            ->label('Tampilkan di situs')
                            ->default(true)
                            ->disabled($anchored)
                            ->dehydrated(fn (?FaqItem $record): bool => ! $record?->anchor),
                    ]),
            ]);
    }
}
