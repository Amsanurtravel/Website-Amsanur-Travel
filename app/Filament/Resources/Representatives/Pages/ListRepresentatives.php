<?php

namespace App\Filament\Resources\Representatives\Pages;

use App\Filament\Resources\Representatives\RepresentativeResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListRepresentatives extends ListRecords
{
    protected static string $resource = RepresentativeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view')
                ->label('Lihat di situs')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->tooltip('Halaman Perwakilan di situs publik.')
                ->url(route('representatives'))
                ->openUrlInNewTab(),
            CreateAction::make(),
        ];
    }
}
