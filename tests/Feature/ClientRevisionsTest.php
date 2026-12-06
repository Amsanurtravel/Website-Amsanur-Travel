<?php

namespace Tests\Feature;

use App\Filament\Pages\AnnouncementSettingsPage;
use App\Filament\Resources\Articles\Pages\ListArticles;
use App\Filament\Resources\FaqItems\Pages\ListFaqItems;
use App\Filament\Resources\GalleryPhotos\Pages\ListGalleryPhotos;
use App\Filament\Resources\Mentors\Pages\ListMentors;
use App\Filament\Resources\Packages\Pages\ListPackages;
use App\Filament\Resources\Representatives\Pages\ListRepresentatives;
use App\Filament\Resources\Testimonials\Pages\ListTestimonials;
use App\Models\Article;
use App\Models\FaqItem;
use App\Models\GalleryPhoto;
use App\Models\Mentor;
use App\Models\Package;
use App\Models\Representative;
use App\Models\Testimonial;
use App\Models\User;
use App\Support\ResponsiveImage;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The client's second round of admin requests: show and hide many rows at
 * once, a clearer announcement schedule, cover photos for the guides, and no
 * scam warning box on the licence page.
 */
class ClientRevisionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Filament::setCurrentPanel('admin');
        Storage::fake('public');
    }

    private function signIn(): void
    {
        $this->actingAs(User::factory()->create());
    }

    public function test_ticked_rows_can_be_hidden_and_shown_in_every_list(): void
    {
        $this->signIn();

        $lists = [
            [ListFaqItems::class, FaqItem::where('page', 'home')->take(2)->get(), 'is_published'],
            [ListGalleryPhotos::class, GalleryPhoto::factory()->count(2)->create(), 'is_published'],
            [ListTestimonials::class, Testimonial::factory()->count(2)->create(), 'is_published'],
            [ListMentors::class, Mentor::factory()->count(2)->create(), 'is_active'],
            [ListRepresentatives::class, Representative::factory()->count(2)->create(), 'is_active'],
            [ListPackages::class, Package::factory()->count(2)->create(), 'is_published'],
            [ListArticles::class, Article::factory()->count(2)->create(), 'is_published'],
        ];

        foreach ($lists as [$page, $records, $column]) {
            Livewire::test($page)->callTableBulkAction('hide', $records)->assertNotified('2 '.match ($page) {
                ListFaqItems::class => 'pertanyaan',
                ListGalleryPhotos::class => 'foto',
                ListTestimonials::class => 'testimoni',
                ListMentors::class => 'pembimbing',
                ListRepresentatives::class => 'perwakilan',
                ListPackages::class => 'paket',
                ListArticles::class => 'artikel',
            }.' disembunyikan dari situs');
            $records->each(fn ($record) => $this->assertFalse($record->fresh()->{$column}, $page));

            Livewire::test($page)->callTableBulkAction('show', $records)->assertNotified();
            $records->each(fn ($record) => $this->assertTrue($record->fresh()->{$column}, $page));
        }
    }

    public function test_a_hidden_package_or_article_leaves_the_site_but_keeps_its_date(): void
    {
        $package = Package::factory()->create();
        $article = Article::factory()->create(['published_at' => now()->subMonth()]);
        $publishedAt = $article->published_at->toDateTimeString();

        $package->update(['is_published' => false]);
        $article->update(['is_published' => false]);

        $this->assertSame(['hidden', 'hidden'], [$package->status, $article->status]);
        $this->get(route('packages.show', $package))->assertNotFound();
        $this->get(route('articles.show', $article))->assertNotFound();
        $this->get(route('sitemap'))->assertDontSee(route('packages.show', $package))->assertDontSee(route('articles.show', $article));

        $article->update(['is_published' => true]);

        $this->assertSame($publishedAt, $article->fresh()->published_at->toDateTimeString());
        $this->get(route('articles.show', $article))->assertOk();
    }

    public function test_sample_testimonials_never_go_on_the_site(): void
    {
        $this->signIn();

        $sample = Testimonial::factory()->create(['name' => '[Contoh] H. Bambang', 'is_published' => true]);
        $this->assertFalse($sample->fresh()->is_published);

        Livewire::test(ListTestimonials::class)
            ->callTableBulkAction('show', [$sample])
            ->assertNotified('Tidak ada yang berubah');

        $this->assertFalse($sample->fresh()->is_published);
        $this->get(route('home'))->assertDontSee('[Contoh] H. Bambang');
    }

    public function test_the_announcement_schedule_is_spelled_out_in_wib(): void
    {
        $this->signIn();
        $this->travelTo('2026-12-20 09:00');

        Livewire::test(AnnouncementSettingsPage::class)
            ->assertSee('Tanpa jadwal, pengumuman tampil terus')
            ->assertSee('Semua jam memakai WIB')
            ->fillForm(['starts_at' => '2026-12-24 08:00', 'ends_at' => '2026-12-26 00:00'])
            ->assertSee('Pengumuman tampil mulai Kamis, 24 Desember 2026 pukul 08.00 WIB sampai Sabtu, 26 Desember 2026 pukul 00.00 WIB.');

        $this->assertStringEndsWith('jadi pengumuman tidak akan tampil.', AnnouncementSettingsPage::scheduleSummary(null, '2026-12-19 00:00'));
    }

    public function test_the_home_page_settings_have_their_own_group_below_packages(): void
    {
        $this->signIn();

        $this->get('/admin')
            ->assertOk()
            ->assertSeeInOrder(['Paket', 'Beranda', 'Bagian atas', 'Pengumuman singkat', 'Konten', 'Artikel', 'Profil', 'Pembimbing', 'Testimoni', 'Perwakilan daerah', 'Kontak'])
            ->assertDontSee('>Pengaturan<', false)
            ->assertSee('Dasbor Admin');

        $this->get('/admin/pengumuman')
            ->assertOk()
            ->assertSeeInOrder(['Pita kuning berisi satu kalimat pendek di paling atas semua halaman situs.', 'Letaknya di situs']);
    }

    public function test_the_back_to_top_button_swaps_colours_once_tapped(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee("b.addEventListener('click',()=>b.classList.add('is-pressed'))", false)
            ->assertSee("if(!v)b.classList.remove('is-pressed')", false);
    }

    public function test_every_package_says_cancellations_follow_kemenhaj_rules(): void
    {
        $umrah = Package::factory()->create();
        $haji = Package::factory()->hajiKhusus()->create(['registration_steps' => []]);

        $this->get(route('packages.show', $umrah))
            ->assertOk()
            ->assertSeeInOrder(['Cara mendaftar', 'Pembatalan', 'Prosedur pembatalan mengikuti regulasi Kementerian Haji dan Umrah RI (Kemenhaj).']);

        $this->get(route('packages.show', $haji))
            ->assertOk()
            ->assertSee('Prosedur pembatalan mengikuti regulasi');

        $this->get(route('packages.show', Package::factory()->departed()->create()))
            ->assertOk()
            ->assertDontSee('Prosedur pembatalan');
    }

    public function test_the_footer_has_a_quiet_link_to_the_admin_login(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.url('/admin/login').'" rel="nofollow"', false);

        $this->get('/admin/login')->assertOk();
    }

    public function test_the_licence_page_has_no_scam_warning_box(): void
    {
        $this->get(route('legal'))->assertOk()->assertDontSee('Waspada penipuan');
    }

    public function test_an_article_cover_gets_small_copies_and_a_credit_line(): void
    {
        $path = UploadedFile::fake()->image('sampul.jpg', 1800, 1200)->store('articles', 'public');
        $article = Article::factory()->create(['cover_path' => $path, 'cover_alt' => 'Kakbah', 'cover_credit' => 'Foto ilustrasi: Sam Riz/Unsplash']);

        foreach (Article::COVER_WIDTHS as $width) {
            Storage::disk('public')->assertExists(ResponsiveImage::variantPath($path, $width));
        }

        $this->get(route('articles.show', $article))
            ->assertSee('-1600.webp 1600w', false)
            ->assertSee('<figcaption class="mt-2 text-sm text-slate-500">Foto ilustrasi: Sam Riz/Unsplash</figcaption>', false);
        $this->get(route('articles.index'))->assertSee('-480.webp 480w', false);

        // A new cover replaces the old file and its copies.
        $new = UploadedFile::fake()->image('baru.jpg', 1200, 800)->store('articles', 'public');
        $article->update(['cover_path' => $new]);

        Storage::disk('public')->assertMissing($path);
        Storage::disk('public')->assertMissing(ResponsiveImage::variantPath($path, 480));
        Storage::disk('public')->assertExists(ResponsiveImage::variantPath($new, 480));
    }

    public function test_the_guides_get_their_photos_once(): void
    {
        $migration = require database_path('migrations/2026_12_05_120000_add_cover_credit_and_covers_to_articles.php');

        foreach (array_keys($migration::COVERS) as $slug) {
            $this->assertFileExists(database_path("seeders/content/covers/{$slug}.jpg"));
        }

        $guide = Article::factory()->create(['slug' => 'menabung-untuk-umrah', 'updated_at' => now()->subWeek()]);
        $withCover = Article::factory()->create(['slug' => 'kalender-umrah-1448-h', 'cover_path' => 'articles/foto-klien.jpg']);
        $updatedAt = $guide->fresh()->updated_at->toDateTimeString();

        $migration->attachCovers();

        $guide->refresh();
        $this->assertSame('articles/menabung-untuk-umrah.jpg', $guide->cover_path);
        $this->assertSame([1600, 1068], [$guide->cover_width, $guide->cover_height]);
        $this->assertSame('Foto ilustrasi: Towfiqu barbhuiya/Unsplash', $guide->cover_credit);
        $this->assertSame($updatedAt, $guide->updated_at->toDateTimeString());
        Storage::disk('public')->assertExists('articles/menabung-untuk-umrah-480.webp');

        $this->assertSame('articles/foto-klien.jpg', $withCover->fresh()->cover_path);
    }
}
