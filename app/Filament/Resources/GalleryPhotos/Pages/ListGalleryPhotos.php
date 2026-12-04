<?php

namespace App\Filament\Resources\GalleryPhotos\Pages;

use App\Filament\Resources\GalleryPhotos\GalleryPhotoResource;
use App\Models\GalleryPhoto;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListGalleryPhotos extends ListRecords
{
    protected static string $resource = GalleryPhotoResource::class;

    protected ?string $subheading = 'Seret baris untuk mengubah urutan. Empat foto teratas tampil di beranda, semuanya di halaman Galeri.';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view')
                ->label('Lihat di situs')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(route('gallery'))
                ->openUrlInNewTab()
                ->visible(fn (): bool => GalleryPhoto::where('is_published', true)->exists()),
            CreateAction::make()
                ->label('Satu foto')
                ->color('gray'),
            Action::make('bulkUpload')
                ->label('Unggah banyak foto')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->modalHeading('Unggah banyak foto')
                ->modalDescription('Pilih sampai 30 foto sekaligus. Foto baru tampil paling atas di galeri.')
                ->modalSubmitActionLabel('Simpan foto')
                ->schema([
                    GalleryPhotoResource::photoUpload('images')
                        ->label('Foto')
                        ->multiple()
                        ->maxFiles(30)
                        ->panelLayout('grid')
                        ->reorderable()
                        ->required(),
                    TextInput::make('caption')
                        ->label('Keterangan untuk semua foto ini (opsional)')
                        ->maxLength(120)
                        ->helperText('mis. "Umroh Desember 2026". Bisa diubah per foto setelahnya.'),
                ])
                ->action(function (array $data): void {
                    // Created last to first, so the first file chosen ends up on top.
                    foreach (array_reverse(array_values($data['images'])) as $path) {
                        GalleryPhoto::create(['image_path' => $path, 'caption' => $data['caption'] ?? null]);
                    }

                    Notification::make()
                        ->success()
                        ->title(count($data['images']).' foto ditambahkan')
                        ->send();
                }),
        ];
    }
}
