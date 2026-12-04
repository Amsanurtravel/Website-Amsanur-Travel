<?php

namespace App\Filament\Resources\GalleryPhotos\Schemas;

use App\Filament\Resources\GalleryPhotos\GalleryPhotoResource;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class GalleryPhotoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Foto')
                    ->columnSpanFull()
                    ->schema([
                        GalleryPhotoResource::photoUpload('image_path')
                            ->label('Foto')
                            ->required()
                            ->imageEditor()
                            ->helperText('Foto kegiatan jemaah: manasik, ibadah, ziarah, keberangkatan. Pasang hanya foto yang boleh ditampilkan. Ukuran kecil untuk HP dibuat otomatis.'),
                        TextInput::make('caption')
                            ->label('Keterangan')
                            ->maxLength(120)
                            ->helperText('Tampil di bawah foto, mis. "Manasik di Jakarta, Desember 2026".'),
                        TextInput::make('alt')
                            ->label('Gambaran isi foto (opsional)')
                            ->maxLength(200)
                            ->helperText('Dibacakan untuk pengunjung tunanetra dan dibaca Google, mis. "Jemaah berihram di depan Masjidil Haram". Kosongkan untuk memakai keterangan.'),
                        Toggle::make('is_published')
                            ->label('Tampilkan di situs')
                            ->default(true),
                    ]),
            ]);
    }
}
