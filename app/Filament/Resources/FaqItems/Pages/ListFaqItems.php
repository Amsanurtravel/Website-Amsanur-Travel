<?php

namespace App\Filament\Resources\FaqItems\Pages;

use App\Filament\Resources\FaqItems\FaqItemResource;
use App\Models\FaqItem;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListFaqItems extends ListRecords
{
    protected static string $resource = FaqItemResource::class;

    protected ?string $subheading = 'Pilih halamannya, lalu seret baris untuk mengubah urutan pertanyaan.';

    public function getTabs(): array
    {
        return collect(FaqItem::PAGES)
            ->map(fn (string $label, string $page): Tab => Tab::make($label)
                ->badge(FaqItem::where('page', $page)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('page', $page)))
            ->all();
    }

    public function getDefaultActiveTab(): string
    {
        return 'home';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view')
                ->label('Lihat di situs')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (): string => FaqItemResource::pageUrl($this->activeTab ?? 'home'))
                ->openUrlInNewTab(),
            CreateAction::make()
                ->url(fn (): string => FaqItemResource::getUrl('create', ['page' => $this->activeTab ?? 'home'])),
        ];
    }
}
