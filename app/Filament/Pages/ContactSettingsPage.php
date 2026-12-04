<?php

namespace App\Filament\Pages;

use App\Support\ContactSettings;
use App\Support\WhatsApp;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class ContactSettingsPage extends Page
{
    protected static ?string $slug = 'pengaturan-kontak';

    protected static ?string $title = 'Pengaturan kontak';

    protected static ?string $navigationLabel = 'Kontak';

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(ContactSettings::current());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('WhatsApp')
                    ->description('Dipakai semua tombol WhatsApp di situs.')
                    ->schema([
                        TextInput::make('whatsapp')
                            ->label('Nomor WhatsApp')
                            ->tel()
                            ->required()
                            ->placeholder('0812xxxxxxxx')
                            ->helperText('Boleh ditulis 0812… atau 62812…. Cek dulu nomornya aktif di WhatsApp sebelum disimpan.')
                            ->rule(fn () => function (string $attribute, $value, $fail) {
                                if (! WhatsApp::isValid($value)) {
                                    $fail('Nomor WhatsApp tidak valid.');
                                }
                            }),
                        Textarea::make('whatsapp_message')
                            ->label('Pesan pembuka')
                            ->helperText('Teks yang otomatis terisi saat pengunjung membuka WhatsApp.')
                            ->required()
                            ->rows(2)
                            ->maxLength(300),
                    ]),
                Section::make('Telepon dan email')
                    ->columns(['md' => 3])
                    ->schema([
                        TextInput::make('phone')->label('Telepon utama')->tel()->required()->maxLength(30),
                        TextInput::make('office_phone')->label('Telepon kantor')->tel()->maxLength(30),
                        TextInput::make('email')->label('Email')->email()->required()->maxLength(100),
                    ]),
                Section::make('Alamat kantor')
                    ->description('Peta di situs tetap mengarah ke listing Google Maps kantor. Kalau kantor pindah, kabari pengembang supaya petanya ikut diganti.')
                    ->columns(['md' => 3])
                    ->schema([
                        TextInput::make('street')->label('Jalan, RT/RW, kelurahan, kecamatan')->required()->maxLength(200)->columnSpanFull(),
                        TextInput::make('locality')->label('Kota')->required()->maxLength(60),
                        TextInput::make('region')->label('Provinsi')->required()->maxLength(60),
                        TextInput::make('postal_code')->label('Kode pos')->maxLength(10),
                    ]),
                Section::make('Jam buka')
                    ->description('Kosongkan jam buka untuk hari yang tutup.')
                    ->schema(collect(ContactSettings::HOURS)->map(fn (string $row, int $i) => Grid::make(['default' => 2])->schema([
                        TimePicker::make("{$row}_opens")->label(ContactSettings::dayLabel($i).', buka')->seconds(false)->format('H:i'),
                        TimePicker::make("{$row}_closes")->label('Tutup')->seconds(false)->format('H:i')
                            ->requiredWith("{$row}_opens")
                            ->after("{$row}_opens"),
                    ]))->all()),
                Section::make('Media sosial dan ulasan')
                    ->description('Kosongkan yang tidak dipakai, ikonnya otomatis tersembunyi.')
                    ->columns(['md' => 2])
                    ->schema([
                        ...collect(ContactSettings::SOCIALS)->map(fn (string $name) => TextInput::make("socials.{$name}")
                            ->label($name)->url()->maxLength(200)->placeholder('https://'))->all(),
                        TextInput::make('reviews_url')
                            ->label('Link ulasan Google')
                            ->helperText('Dari Google Business Profile, menu "Minta ulasan".')
                            ->url()->maxLength(300)->columnSpanFull(),
                    ]),
            ]);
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
        ContactSettings::save($this->form->getState());

        Notification::make()
            ->success()
            ->title('Kontak disimpan')
            ->body('Situs memakai data baru dalam beberapa menit.')
            ->send();
    }
}
