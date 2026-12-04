<?php

namespace App\Filament\Pages;

use App\Support\HomeHero;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Image;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class HomeHeroSettingsPage extends Page
{
    protected static ?string $slug = 'pengaturan-beranda';

    protected static ?string $title = 'Bagian atas beranda';

    protected static ?string $navigationLabel = 'Bagian atas';

    protected static string|UnitEnum|null $navigationGroup = 'Beranda';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(HomeHero::formState());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Letaknya di situs')
                    ->description('Bagian pertama yang dilihat pengunjung beranda. Nomor di gambar sama dengan nomor kolom di bawah.')
                    ->collapsible()
                    ->schema([
                        Image::make(asset('images/admin/panduan-beranda.png'), 'Tangkapan layar bagian atas beranda dengan nomor 1 sampai 4 pada label kecil, judul, kalimat di bawah judul, dan foto latar')
                            ->imageWidth('100%')
                            ->imageHeight('auto'),
                    ]),
                Section::make('Tulisan')
                    ->schema([
                        TextInput::make('eyebrow')
                            ->label('1. Label kecil di atas judul')
                            ->maxLength(40)
                            ->helperText('Tampil berhuruf kapital. Kosongkan untuk menghilangkannya.'),
                        TextInput::make('heading')
                            ->label('2. Judul utama')
                            ->required()
                            ->maxLength(90)
                            ->helperText('Judul ini juga dibaca Google. Sebaiknya tetap memuat kata umroh, haji, atau Tanah Suci.'),
                        Textarea::make('subheading')
                            ->label('3. Kalimat di bawah judul')
                            ->required()
                            ->rows(2)
                            ->maxLength(200),
                    ]),
                Section::make('4. Foto latar (opsional)')
                    ->description('Foto berganti sendiri tiap 6 detik dengan efek memudar, dan pengunjung bisa menjedanya. Tanpa foto, latar tetap biru bermotif seperti sekarang.')
                    ->schema([
                        FileUpload::make('slides')
                            ->label('Foto')
                            ->multiple()
                            ->reorderable()
                            ->appendFiles()
                            ->maxFiles(HomeHero::MAX_SLIDES)
                            ->panelLayout('grid')
                            ->image()
                            // JPEG, PNG or WebP only: an SVG could carry a script on the site's own domain.
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->disk('public')
                            ->directory('hero')
                            ->visibility('public')
                            ->maxSize(20480)
                            ->automaticallyResizeImagesMode('contain')
                            ->automaticallyResizeImagesToWidth('2400')
                            ->automaticallyResizeImagesToHeight('2400')
                            ->automaticallyUpscaleImagesWhenResizing(false)
                            ->helperText('Paling banyak '.HomeHero::MAX_SLIDES.' foto mendatar (landscape), lebar minimal 1600 piksel. Taruh objek utama di tengah: di HP sisi kiri dan kanan foto terpotong. Foto akan digelapkan supaya tulisan tetap terbaca, jadi hindari foto yang sudah berisi tulisan. Seret untuk mengubah urutan.'),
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
                        Action::make('view')
                            ->label('Lihat beranda')
                            ->color('gray')
                            ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                            ->url(route('home'))
                            ->openUrlInNewTab(),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        HomeHero::save($this->form->getState());

        Notification::make()
            ->success()
            ->title('Beranda disimpan')
            ->body('Perubahan tampil di situs dalam sekitar 5 menit.')
            ->send();
    }
}
