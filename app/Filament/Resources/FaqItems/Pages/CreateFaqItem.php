<?php

namespace App\Filament\Resources\FaqItems\Pages;

use App\Filament\Resources\FaqItems\FaqItemResource;
use App\Models\FaqItem;
use Filament\Resources\Pages\CreateRecord;

class CreateFaqItem extends CreateRecord
{
    protected static string $resource = FaqItemResource::class;

    protected function afterFill(): void
    {
        // Opened from a tab of the list: start on that page.
        if (array_key_exists($page = (string) request()->query('page'), FaqItem::PAGES)) {
            $this->data['page'] = $page;
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index', ['tab' => $this->record->page]);
    }
}
