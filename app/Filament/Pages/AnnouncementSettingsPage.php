<?php

namespace App\Filament\Pages;

use App\Support\Announcement;
use App\Support\Settings;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Image;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class AnnouncementSettingsPage extends Page
{
    protected static ?string $slug = 'pengumuman';

    protected static ?string $title = 'Pengumuman singkat';

    protected ?string $subheading = 'Pita kuning berisi satu kalimat pendek di paling atas semua halaman situs. Pakai untuk kabar penting yang sifatnya sementara, misalnya kantor libur atau promo terbatas. Pengumuman bisa dinyalakan dan dimatikan kapan saja, atau dijadwalkan supaya tampil dan hilang sendiri.';

    protected static ?string $navigationLabel = 'Pengumuman singkat';

    protected static string|UnitEnum|null $navigationGroup = 'Beranda';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(array_merge(['enabled' => false], Settings::get(Announcement::KEY)));
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Letaknya di situs')
                    ->description('Pita kuning di paling atas setiap halaman, di atas baris izin resmi. Contoh dari situs:')
                    ->collapsible()
                    ->schema([
                        Image::make(asset('images/admin/panduan-pengumuman.png'), 'Tangkapan layar situs dengan pita pengumuman kuning di bagian paling atas, diberi kotak merah')
                            ->imageWidth('100%')
                            ->imageHeight('auto'),
                    ]),
                Section::make('Pengumuman')
                    ->schema([
                        Toggle::make('enabled')
                            ->label('Tampilkan pengumuman')
                            ->live(),
                        TextInput::make('text')
                            ->label('Isi pengumuman')
                            ->maxLength(120)
                            ->requiredIf('enabled', true)
                            ->placeholder('mis. Kantor tutup 25 Desember. Pendaftaran tetap lewat WhatsApp.')
                            ->helperText('Satu kalimat pendek, paling banyak 120 huruf. Di HP, kalimat panjang memakan layar.'),
                        TextInput::make('link_url')
                            ->label('Tautan (opsional)')
                            ->maxLength(300)
                            ->placeholder('https://amsanurtravel.com/paket/...')
                            ->helperText('Halaman yang dibuka saat tautan diketuk, mis. halaman paket promo. Kosongkan bila tidak perlu.')
                            ->rule('regex:~^(https?://|/)\S+$~i')
                            ->validationMessages(['regex' => 'Tautan harus diawali https:// atau /.'])
                            ->live(onBlur: true),
                        TextInput::make('link_label')
                            ->label('Tulisan tautan')
                            ->maxLength(30)
                            ->placeholder('Selengkapnya')
                            ->visible(fn (Get $get): bool => filled($get('link_url'))),
                    ]),
                Section::make('Jadwal tayang (opsional)')
                    ->description('Isi bila pengumuman hanya perlu tampil sementara, misalnya selama kantor libur. Klik kolom, pilih tanggal di kalender, lalu atur jam dan menit di bawahnya. Semua jam memakai WIB.')
                    ->columns(['md' => 2])
                    ->schema([
                        static::schedulePicker('starts_at')
                            ->label('Mulai tampil')
                            ->helperText('Contoh: 24 Des 2026, 08.00. Kosongkan bila ingin langsung tampil begitu disimpan.'),
                        static::schedulePicker('ends_at')
                            ->label('Berhenti tampil')
                            ->helperText('Contoh: 26 Des 2026, 00.00, artinya hilang tepat saat tanggal 26 dimulai. Kosongkan bila tidak ada batas.')
                            ->after('starts_at')
                            ->validationMessages(['after' => 'Waktu berhenti harus sesudah waktu mulai.']),
                        Text::make(fn (Get $get): string => static::scheduleSummary($get('starts_at'), $get('ends_at')))
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    private static function schedulePicker(string $name): DateTimePicker
    {
        return DateTimePicker::make($name)
            ->native(false)
            ->seconds(false)
            ->displayFormat('j M Y, H.i')
            ->placeholder('Pilih tanggal dan jam')
            ->prefixIcon(Heroicon::OutlinedCalendarDays)
            ->suffix('WIB')
            ->live();
    }

    /**
     * The schedule in one plain sentence, so the client can check it before saving.
     */
    public static function scheduleSummary(mixed $start, mixed $end): string
    {
        $format = fn (mixed $value): string => Carbon::parse($value, config('app.timezone'))->translatedFormat('l, j F Y \p\u\k\u\l H.i').' WIB';

        $summary = match (true) {
            filled($start) && filled($end) => 'Pengumuman tampil mulai '.$format($start).' sampai '.$format($end).'.',
            filled($start) => 'Pengumuman mulai tampil '.$format($start).' dan terus tampil sampai Anda mematikannya.',
            filled($end) => 'Pengumuman tampil begitu disimpan sampai '.$format($end).'.',
            default => 'Tanpa jadwal, pengumuman tampil terus selama "Tampilkan pengumuman" menyala.',
        };

        if (filled($end) && Carbon::parse($end, config('app.timezone'))->isPast()) {
            $summary .= ' Waktu berhenti ini sudah lewat, jadi pengumuman tidak akan tampil.';
        }

        return $summary;
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Simpan')->submit('save')->keyBindings(['mod+s']),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        Settings::put(Announcement::KEY, $this->form->getState());

        Notification::make()
            ->success()
            ->title('Pengumuman disimpan')
            ->body(Announcement::current() ? 'Tampil di situs dalam sekitar 5 menit.' : 'Saat ini tidak tampil di situs (nonaktif atau di luar jadwal).')
            ->send();
    }
}
