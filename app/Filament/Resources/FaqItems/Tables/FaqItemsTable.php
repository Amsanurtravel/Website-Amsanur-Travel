<?php

namespace App\Filament\Resources\FaqItems\Tables;

use App\Filament\Actions\VisibilityBulkActions;
use App\Models\FaqItem;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class FaqItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->paginated(false)
            ->columns([
                TextColumn::make('question')
                    ->label('Pertanyaan')
                    ->description(fn (FaqItem $record): string => Str::limit($record->answer, 110))
                    ->searchable(['question', 'answer'])
                    ->wrap(),
                TextColumn::make('page')
                    ->label('Halaman')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => FaqItem::PAGES[$state] ?? $state),
                IconColumn::make('is_published')
                    ->label('Tampil')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    ...VisibilityBulkActions::make('pertanyaan'),
                    DeleteBulkAction::make(),
                ]),
            ])
            ->checkIfRecordIsSelectableUsing(fn (FaqItem $record): bool => ! $record->anchor)
            ->emptyStateHeading('Belum ada pertanyaan di halaman ini');
    }
}
