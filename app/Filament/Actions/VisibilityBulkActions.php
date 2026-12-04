<?php

namespace App\Filament\Actions;

use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * "Tampilkan di situs" and "Sembunyikan dari situs" for the rows ticked in a
 * table, next to "Hapus". Each record is saved on its own, so model rules
 * still apply (the FAQ behind the licence-check link stays visible).
 */
class VisibilityBulkActions
{
    /**
     * @param  string  $noun  What one row is, e.g. "paket", for the notification.
     * @param  string  $column  The boolean that puts the record on the site.
     * @return list<BulkAction>
     */
    public static function make(string $noun, string $column = 'is_published'): array
    {
        return [
            BulkAction::make('show')
                ->label('Tampilkan di situs')
                ->icon(Heroicon::OutlinedEye)
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedEye)
                ->modalHeading('Tampilkan di situs?')
                ->modalDescription("Semua {$noun} yang dipilih akan tampil lagi di situs.")
                ->modalSubmitActionLabel('Tampilkan')
                ->action(fn (Collection $records) => static::apply($records, $column, true, $noun))
                ->deselectRecordsAfterCompletion(),
            BulkAction::make('hide')
                ->label('Sembunyikan dari situs')
                ->icon(Heroicon::OutlinedEyeSlash)
                ->color('gray')
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedEyeSlash)
                ->modalHeading('Sembunyikan dari situs?')
                ->modalDescription("Semua {$noun} yang dipilih tidak tampil lagi di situs, tapi tidak dihapus. Anda bisa menampilkannya lagi kapan saja.")
                ->modalSubmitActionLabel('Sembunyikan')
                ->action(fn (Collection $records) => static::apply($records, $column, false, $noun))
                ->deselectRecordsAfterCompletion(),
        ];
    }

    /**
     * @param  Collection<int, Model>  $records
     */
    private static function apply(Collection $records, string $column, bool $visible, string $noun): void
    {
        [$already, $pending] = $records->partition(fn (Model $record): bool => (bool) $record->getAttribute($column) === $visible);

        // A model may refuse the change (a sample testimonial never goes on the site).
        $changed = $pending->filter(fn (Model $record): bool => $record->update([$column => $visible]) && $record->wasChanged($column))->count();
        $refused = $pending->count() - $changed;

        Notification::make()
            ->color($changed > 0 ? 'success' : 'warning')
            ->icon($changed > 0 ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedInformationCircle)
            ->title($changed > 0 ? "{$changed} {$noun} ".($visible ? 'ditampilkan di situs' : 'disembunyikan dari situs') : 'Tidak ada yang berubah')
            ->body(collect([
                $changed > 0 ? 'Perubahan tampil di situs dalam sekitar 5 menit.' : null,
                $already->isNotEmpty() ? "{$already->count()} {$noun} memang sudah ".($visible ? 'tampil.' : 'tersembunyi.') : null,
                $refused > 0 ? "{$refused} {$noun} ".($visible ? 'tidak bisa ditampilkan karena hanya contoh.' : 'dikunci dan tetap tampil.') : null,
            ])->filter()->implode(' '))
            ->send();
    }
}
