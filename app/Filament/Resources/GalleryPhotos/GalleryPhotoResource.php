<?php

namespace App\Filament\Resources\GalleryPhotos;

use App\Filament\Resources\GalleryPhotos\Pages\CreateGalleryPhoto;
use App\Filament\Resources\GalleryPhotos\Pages\EditGalleryPhoto;
use App\Filament\Resources\GalleryPhotos\Pages\ListGalleryPhotos;
use App\Filament\Resources\GalleryPhotos\Schemas\GalleryPhotoForm;
use App\Filament\Resources\GalleryPhotos\Tables\GalleryPhotosTable;
use App\Models\GalleryPhoto;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class GalleryPhotoResource extends Resource
{
    protected static ?string $model = GalleryPhoto::class;

    protected static ?string $modelLabel = 'foto';

    protected static ?string $pluralModelLabel = 'foto galeri';

    protected static ?string $navigationLabel = 'Galeri foto';

    protected static string|UnitEnum|null $navigationGroup = 'Konten';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    public static function form(Schema $schema): Schema
    {
        return GalleryPhotoForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return GalleryPhotosTable::configure($table);
    }

    /**
     * One upload field for the single form and for "Unggah banyak foto". Phone photos are
     * shrunk in the browser to at most 2400 px before they are sent.
     */
    public static function photoUpload(string $name): FileUpload
    {
        return FileUpload::make($name)
            ->image()
            // JPEG, PNG or WebP only: an SVG could carry a script on the site's own domain.
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->disk('public')
            ->directory('gallery')
            ->visibility('public')
            ->maxSize(20480)
            ->automaticallyResizeImagesMode('contain')
            ->automaticallyResizeImagesToWidth('2400')
            ->automaticallyResizeImagesToHeight('2400')
            ->automaticallyUpscaleImagesWhenResizing(false);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGalleryPhotos::route('/'),
            'create' => CreateGalleryPhoto::route('/create'),
            'edit' => EditGalleryPhoto::route('/{record}/edit'),
        ];
    }
}
