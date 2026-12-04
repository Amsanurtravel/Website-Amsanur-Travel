<?php

namespace Tests\Feature;

use App\Filament\Pages\AnnouncementSettingsPage;
use App\Filament\Pages\HomeHeroSettingsPage;
use App\Filament\Resources\FaqItems\Pages\CreateFaqItem;
use App\Filament\Resources\FaqItems\Pages\ListFaqItems;
use App\Filament\Resources\GalleryPhotos\Pages\ListGalleryPhotos;
use App\Models\FaqItem;
use App\Models\GalleryPhoto;
use App\Models\User;
use App\Support\HomeHero;
use App\Support\ResponsiveImage;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Gallery, FAQ, announcement and home hero: content the client edits in the admin panel.
 */
class ClientContentTest extends TestCase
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

    public function test_the_admin_pages_open(): void
    {
        $this->signIn();

        foreach (['/admin/gallery-photos', '/admin/gallery-photos/create', '/admin/faq-items', '/admin/faq-items/create', '/admin/pengumuman', '/admin/pengaturan-beranda'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get('/admin/pengumuman')->assertSee('images/admin/panduan-pengumuman.png');
        $this->get('/admin/pengaturan-beranda')->assertSee('images/admin/panduan-beranda.png');
    }

    public function test_photos_uploaded_together_get_small_copies_and_appear_on_the_site(): void
    {
        $this->signIn();

        Livewire::test(ListGalleryPhotos::class)
            ->callAction('bulkUpload', data: [
                'images' => [UploadedFile::fake()->image('satu.jpg', 1800, 1200), UploadedFile::fake()->image('dua.jpg', 1200, 800)],
                'caption' => 'Umroh Desember 2026',
            ])
            ->assertHasNoActionErrors()
            ->assertNotified();

        $photos = GalleryPhoto::published()->get();
        $this->assertCount(2, $photos);
        $this->assertSame('Umroh Desember 2026', $photos->first()->caption);

        $large = $photos->firstWhere('width', 1800);
        $this->assertSame(1200, $large->height);
        foreach (GalleryPhoto::WIDTHS as $width) {
            Storage::disk('public')->assertExists(ResponsiveImage::variantPath($large->image_path, $width));
            $this->assertSame($width, getimagesize(Storage::disk('public')->path(ResponsiveImage::variantPath($large->image_path, $width)))[0]);
        }

        // The small original is not upscaled, and its srcset says how wide each copy really is.
        $small = $photos->firstWhere('width', 1200);
        $this->assertStringContainsString('-1600.webp 1200w', $small->srcset());

        $this->get(route('home'))->assertOk()->assertSee('Bersama jemaah Amsa Nur')->assertSee('-480.webp 480w', false);
        $this->get(route('gallery'))->assertOk()->assertSee('Galeri dokumentasi jemaah')->assertSee('Umroh Desember 2026')->assertSee('aria-label="Breadcrumb"', false);
        $this->get(route('sitemap'))->assertSee(route('gallery'));
    }

    public function test_the_gallery_page_pages_and_hides_unpublished_photos(): void
    {
        GalleryPhoto::factory()->count(25)->create();
        GalleryPhoto::factory()->create(['caption' => 'Foto yang disembunyikan', 'is_published' => false]);

        $home = $this->get(route('home'))->assertOk()->assertSee('Semua 25 foto');
        $this->assertSame(4, substr_count($home->getContent(), '(buka foto ukuran besar)'));

        $first = $this->get(route('gallery'))->assertOk()->assertDontSee('Foto yang disembunyikan')->assertSee('Berikutnya');
        $this->assertSame(24, substr_count($first->getContent(), '(buka foto ukuran besar)'));

        $this->get(route('gallery', ['page' => 2]))->assertOk()->assertSee('rel="canonical" href="'.route('gallery', ['page' => 2]).'"', false);
        $this->get(route('gallery', ['page' => 3]))->assertNotFound();
    }

    public function test_without_photos_there_is_no_gallery_page(): void
    {
        $this->get(route('gallery'))->assertNotFound();
        $this->get(route('home'))->assertOk()->assertDontSee('Bersama jemaah Amsa Nur')->assertDontSee(route('gallery'));
        $this->get(route('sitemap'))->assertDontSee(route('gallery'));
    }

    public function test_deleting_a_photo_deletes_its_files(): void
    {
        $path = UploadedFile::fake()->image('foto.jpg', 1000, 700)->store('gallery', 'public');
        $photo = GalleryPhoto::create(['image_path' => $path]);
        Storage::disk('public')->assertExists(ResponsiveImage::variantPath($path, 480));

        $photo->delete();

        Storage::disk('public')->assertMissing($path);
        Storage::disk('public')->assertMissing(ResponsiveImage::variantPath($path, 480));
    }

    public function test_the_faq_from_the_migration_is_on_its_pages(): void
    {
        $this->assertSame(17, FaqItem::count());

        $this->get(route('home'))->assertSee('Apakah Amsa Nur memiliki izin resmi?')->assertSee('"@type":"FAQPage"', false);
        $this->get(route('haji.index'))->assertSee('Apa itu haji khusus (haji plus)?');
        $this->get(route('legal'))->assertSee('id="cara-cek-izin" open', false);
    }

    public function test_the_client_adds_and_hides_questions(): void
    {
        $this->signIn();

        Livewire::withQueryParams(['page' => 'haji'])
            ->test(CreateFaqItem::class)
            ->assertSchemaStateSet(['page' => 'haji'])
            ->fillForm(['question' => 'Apakah bisa mendaftar untuk orang tua?', 'answer' => "Bisa.\n\nKirim dokumen lewat WhatsApp."])
            ->call('create')
            ->assertHasNoFormErrors();

        $item = FaqItem::firstWhere('question', 'Apakah bisa mendaftar untuk orang tua?');
        $this->assertSame('haji', $item->page);
        $this->assertSame(FaqItem::where('page', 'haji')->max('sort'), $item->sort);

        $this->get(route('haji.index'))->assertSee('Apakah bisa mendaftar untuk orang tua?')->assertSee('Bisa.<br>', false);

        $item->update(['is_published' => false]);
        $this->get(route('haji.index'))->assertDontSee('Apakah bisa mendaftar untuk orang tua?');

        Livewire::test(ListFaqItems::class)->set('activeTab', 'legal')->assertCanSeeTableRecords(FaqItem::where('page', 'legal')->get())->assertCountTableRecords(4);
    }

    public function test_the_question_behind_the_licence_check_link_stays(): void
    {
        $item = FaqItem::firstWhere('anchor', 'cara-cek-izin');

        $item->update(['page' => 'home', 'is_published' => false, 'answer' => 'Jawaban baru.']);
        $item->refresh();
        $this->assertSame(['legal', true, 'Jawaban baru.'], [$item->page, $item->is_published, $item->answer]);

        $item->delete();
        $this->assertModelExists($item);
    }

    public function test_a_page_without_questions_shows_no_faq(): void
    {
        FaqItem::where('page', 'home')->delete();

        $this->get(route('home'))->assertOk()->assertDontSee('Pertanyaan yang sering diajukan')->assertDontSee('FAQPage');
    }

    public function test_the_announcement_shows_on_every_page_within_its_schedule(): void
    {
        $this->signIn();
        $this->get(route('home'))->assertDontSee('data-announcement', false);

        Livewire::test(AnnouncementSettingsPage::class)
            ->fillForm([
                'enabled' => true,
                'text' => 'Kantor tutup 25 Desember.',
                'link_url' => '/umroh',
                'link_label' => 'Lihat jadwal',
                'starts_at' => '2026-12-20 00:00',
                'ends_at' => '2026-12-26 00:00',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->travelTo('2026-12-19 23:00');
        $this->get(route('home'))->assertDontSee('Kantor tutup 25 Desember.');

        $this->travelTo('2026-12-24 10:00');
        foreach ([route('home'), route('legal'), route('umrah.index')] as $url) {
            $this->get($url)->assertSee('data-announcement', false)->assertSee('Kantor tutup 25 Desember.')->assertSee('Lihat jadwal');
        }

        $this->travelTo('2026-12-26 00:00');
        $this->get(route('home'))->assertDontSee('Kantor tutup 25 Desember.');
    }

    public function test_the_announcement_rejects_unsafe_links_and_needs_text(): void
    {
        $this->signIn();

        Livewire::test(AnnouncementSettingsPage::class)
            ->fillForm(['enabled' => true, 'text' => '', 'link_url' => 'javascript:alert(1)'])
            ->call('save')
            ->assertHasFormErrors(['text', 'link_url']);
    }

    public function test_the_hero_keeps_its_text_and_pattern_until_the_client_changes_it(): void
    {
        $this->get(route('home'))
            ->assertSee(HomeHero::DEFAULT_HEADING)
            ->assertSee(config('site.tagline'))
            ->assertDontSee('data-hero', false);
    }

    public function test_the_client_changes_the_hero_text_and_photos(): void
    {
        $this->signIn();

        Livewire::test(HomeHeroSettingsPage::class)
            ->fillForm([
                'eyebrow' => '',
                'heading' => 'Umroh Ramadhan bersama Amsa Nur',
                'subheading' => 'Kalimat baru di bawah judul.',
                'slides' => [UploadedFile::fake()->image('a.jpg', 1920, 1080), UploadedFile::fake()->image('b.jpg', 1280, 720)],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $slides = HomeHero::formState()['slides'];
        $this->assertCount(2, $slides);
        foreach (HomeHero::WIDTHS as $width) {
            Storage::disk('public')->assertExists(ResponsiveImage::variantPath($slides[0], $width));
        }

        $home = $this->get(route('home'))
            ->assertSee('<h1 class="font-serif text-4xl leading-tight font-bold md:text-5xl">Umroh Ramadhan bersama Amsa Nur</h1>', false)
            ->assertSee('Kalimat baru di bawah judul.')
            ->assertDontSee('Umroh &amp; Haji Khusus</p>', false)
            ->assertSee('data-hero', false)
            ->assertSee('data-hero-toggle', false)
            ->assertSee('fetchpriority="high"', false);

        // Only the first photo loads with the page; the script loads the rest afterwards.
        $this->assertSame(1, substr_count($home->getContent(), ' srcset="'.Storage::disk('public')->url('hero/')));
        $this->assertSame(1, substr_count($home->getContent(), 'data-srcset="'));

        // Removing a photo deletes it and its copies.
        Livewire::test(HomeHeroSettingsPage::class)
            ->fillForm(['slides' => [$slides[1]]])
            ->call('save')
            ->assertHasNoFormErrors();

        Storage::disk('public')->assertMissing($slides[0]);
        Storage::disk('public')->assertMissing(ResponsiveImage::variantPath($slides[0], 800));
        $this->get(route('home'))->assertSee('data-hero', false)->assertDontSee('data-hero-toggle', false);
    }
}
