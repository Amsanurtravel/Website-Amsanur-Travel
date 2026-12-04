<?php

namespace App\Filament\Resources\FaqItems\Pages;

use App\Filament\Resources\FaqItems\FaqItemResource;
use App\Models\FaqItem;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditFaqItem extends EditRecord
{
    protected static string $resource = FaqItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view')
                ->label('Lihat di situs')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (FaqItem $record): string => FaqItemResource::pageUrl($record->page))
                ->openUrlInNewTab(),
            DeleteAction::make()
                ->hidden(fn (FaqItem $record): bool => (bool) $record->anchor),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index', ['tab' => $this->record->page]);
    }
}
