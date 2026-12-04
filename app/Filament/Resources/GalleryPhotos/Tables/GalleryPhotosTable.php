<?php

namespace App\Filament\Resources\GalleryPhotos\Tables;

use App\Filament\Actions\VisibilityBulkActions;
use App\Models\GalleryPhoto;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class GalleryPhotosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->paginated([24, 48, 96])
            ->defaultPaginationPageOption(24)
            ->columns([
                ImageColumn::make('thumbnail')
                    ->label('Foto')
                    ->getStateUsing(fn (GalleryPhoto $record): string => $record->url(480))
                    ->imageHeight(64),
                TextColumn::make('caption')
                    ->label('Keterangan')
                    ->placeholder('-')
                    ->searchable()
                    ->wrap(),
                ToggleColumn::make('is_published')
                    ->label('Tampil'),
                TextColumn::make('created_at')
                    ->label('Diunggah')
                    ->date('j M Y')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    ...VisibilityBulkActions::make('foto'),
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Belum ada foto')
            ->emptyStateDescription('Pakai tombol "Unggah banyak foto" untuk memasukkan beberapa foto sekaligus.');
    }
}
