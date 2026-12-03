<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Mentor;
use App\Models\Package;
use App\Models\WhatsappClick;
use App\Support\WhatsApp;
use Database\Seeders\ArticleSeeder;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Testing\PendingCommand;
use Tests\TestCase;

/**
 * The static copy of the public site for the client preview on Vercel
 * (php artisan site:export), and the 404 page it ships with.
 */
class StaticExportTest extends TestCase
{
    use RefreshDatabase;

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->folder = storage_path('framework/testing/ekspor-'.Str::lower(Str::random(8)));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_the_public_site_is_exported_as_static_files(): void
    {
        $this->seed(ContentSeeder::class);
        $next = Package::published()->upcoming()->inDepartureOrder()->first();

        $this->export()->assertSuccessful();

        foreach (['index', 'umroh', 'haji-khusus', 'legalitas', 'tentang-kami', 'perwakilan', 'pembimbing', 'kebijakan-privasi', 'paket/'.$next->slug] as $page) {
            $this->assertFileExists("{$this->folder}/{$page}.html");
        }

        foreach (['favicon.ico', 'apple-touch-icon.png', 'images/og-amsa-nur.jpg', 'images/amsa-nur-logo.png', 'images/jemaah/ziarah-madinah-480.webp'] as $file) {
            $this->assertFileEquals(public_path($file), "{$this->folder}/{$file}");
        }

        // WhatsApp buttons skip the click counter: there is no server behind a static copy.
        $home = File::get("{$this->folder}/index.html");
        $this->assertStringContainsString('href="https://pratinjau.test/umroh"', $home);
        $this->assertStringNotContainsString('https://pratinjau.test/wa', $home);
        $this->assertStringContainsString('https://wa.me/'.WhatsApp::number(config('site.whatsapp')).'?text=', $home);
        $this->assertSame(0, WhatsappClick::count());

        $this->assertStringContainsString('Disallow: /', File::get("{$this->folder}/robots.txt"));
        $this->assertStringContainsString('https://pratinjau.test/legalitas', File::get("{$this->folder}/llms.txt"));
        $this->assertStringContainsString('<loc>https://pratinjau.test/legalitas</loc>', File::get("{$this->folder}/sitemap.xml"));
        $this->assertStringContainsString('Halaman tidak ditemukan', File::get("{$this->folder}/404.html"));
        $this->assertFileDoesNotExist("{$this->folder}.partial");
    }

    public function test_only_the_preview_loads_vercel_analytics(): void
    {
        $script = '<script defer src="/_vercel/insights/script.js"></script>';

        // The live app (any other host) does not load a script only Vercel can serve.
        $this->get('/')->assertDontSee($script, false);

        $this->export()->assertSuccessful();

        $this->assertStringContainsString($script, File::get("{$this->folder}/index.html"));
        $this->assertStringContainsString($script, File::get("{$this->folder}/404.html"));
        $this->assertStringContainsString('tanpa cookie', File::get("{$this->folder}/kebijakan-privasi.html"));
    }

    public function test_a_copy_for_an_ordinary_host_has_htaccess_and_no_vercel_script(): void
    {
        $this->export(['--host' => 'apache'])->assertSuccessful();

        $htaccess = File::get("{$this->folder}/.htaccess");
        $this->assertStringContainsString('ErrorDocument 404 /404.html', $htaccess);
        $this->assertStringContainsString('RewriteCond %{REQUEST_FILENAME}.html -f', $htaccess);
        $this->assertStringNotContainsString('{{robots}}', $htaccess);

        // Not open to Google until the client says so.
        $this->assertStringContainsString('X-Robots-Tag "noindex, nofollow"', $htaccess);
        $this->assertStringContainsString('Disallow: /', File::get("{$this->folder}/robots.txt"));
        $this->assertStringNotContainsString('Disallow: /admin', File::get("{$this->folder}/robots.txt"));

        $this->assertStringNotContainsString('/_vercel/', File::get("{$this->folder}/index.html"));
        $this->assertStringNotContainsString('Vercel', File::get("{$this->folder}/kebijakan-privasi.html"));
    }

    public function test_an_indexable_copy_lets_search_engines_in(): void
    {
        $this->export(['--host' => 'apache', '--indexable' => true])->assertSuccessful();

        $this->assertStringNotContainsString('X-Robots-Tag', File::get("{$this->folder}/.htaccess"));
        $this->assertStringContainsString('Sitemap: https://pratinjau.test/sitemap.xml', File::get("{$this->folder}/robots.txt"));
        $this->assertStringContainsString('Disallow: /admin', File::get("{$this->folder}/robots.txt"));

        // Back to the real environment once the export is done.
        $this->assertTrue(app()->environment('testing'));
    }

    public function test_the_vercel_preview_is_never_indexable_and_the_host_must_be_known(): void
    {
        $this->export(['--indexable' => true])->assertFailed();
        $this->export(['--host' => 'netlify'])->assertFailed();

        $this->assertDirectoryDoesNotExist($this->folder);
    }

    public function test_uploaded_photos_are_copied_with_the_preview_address(): void
    {
        $photo = 'mentors/uji-ekspor-'.Str::lower(Str::random(6)).'.jpg';
        File::ensureDirectoryExists(storage_path('app/public/mentors'));
        File::copy(public_path('images/og-amsa-nur.jpg'), storage_path("app/public/{$photo}"));

        try {
            Mentor::factory()->create(['photo_path' => $photo]);

            $this->export()->assertSuccessful();

            $this->assertStringContainsString("https://pratinjau.test/storage/{$photo}", File::get("{$this->folder}/pembimbing.html"));
            $this->assertFileEquals(storage_path("app/public/{$photo}"), "{$this->folder}/storage/{$photo}");
        } finally {
            File::delete(storage_path("app/public/{$photo}"));
        }
    }

    public function test_umrah_filters_become_pages_of_their_own(): void
    {
        // 35 days apart, so always two different months.
        $soon = Package::factory()->create(['departure_date' => today()->addDays(10)]);
        Package::factory()->create(['departure_date' => today()->addDays(45)]);
        $month = $soon->departure_date->format('Y-m');

        $this->export()->assertSuccessful();

        $umrah = File::get("{$this->folder}/umroh.html");
        $this->assertStringContainsString("href=\"https://pratinjau.test/umroh/filter/bulan-{$month}\"", $umrah);
        $this->assertStringContainsString('href="https://pratinjau.test/umroh/filter/urut-harga"', $umrah);
        $this->assertStringNotContainsString('umroh?', $umrah);

        $filtered = File::get("{$this->folder}/umroh/filter/bulan-{$month}.html");
        $this->assertStringContainsString('<meta name="robots" content="noindex, follow">', $filtered);
        $this->assertStringContainsString($soon->name, $filtered);
        $this->assertFileExists("{$this->folder}/umroh/filter/urut-harga.html");
    }

    public function test_a_new_export_replaces_the_previous_one(): void
    {
        $this->export()->assertSuccessful();
        File::put("{$this->folder}/sisa-lama.html", 'lama');

        $this->export()->assertSuccessful();

        $this->assertFileExists("{$this->folder}/index.html");
        $this->assertFileDoesNotExist("{$this->folder}/sisa-lama.html");
    }

    public function test_a_folder_that_is_not_an_export_is_never_replaced(): void
    {
        File::ensureDirectoryExists($this->folder);
        File::put("{$this->folder}/catatan.txt", 'penting');

        $this->export()->assertFailed();

        $this->assertFileExists("{$this->folder}/catatan.txt");
        $this->assertFileDoesNotExist("{$this->folder}/index.html");
    }

    public function test_placeholder_articles_never_reach_the_preview(): void
    {
        $this->seed(ArticleSeeder::class);

        $this->export()->assertFailed();
        $this->assertDirectoryDoesNotExist($this->folder);

        // Back to drafts, as in the admin: the export goes ahead.
        Article::where('slug', 'like', 'contoh-%')->update(['published_at' => null]);
        $this->export()->assertSuccessful();
    }

    public function test_an_invalid_address_is_refused(): void
    {
        $this->artisan('site:export', ['--url' => 'pratinjau-tanpa-https', '--path' => $this->folder])->assertFailed();

        $this->assertDirectoryDoesNotExist($this->folder);
    }

    public function test_missing_pages_show_the_site_404_page(): void
    {
        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee(route('umrah.index'), false);
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function export(array $options = []): PendingCommand
    {
        return $this->artisan('site:export', ['--url' => 'https://pratinjau.test', '--path' => $this->folder] + $options);
    }
}
