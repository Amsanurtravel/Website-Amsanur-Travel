<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Package;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The head office on Google Maps (credibility, local search) and /llms.txt
 * (a plain summary for AI assistants).
 */
class OfficeMapAndLlmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_the_office_map_shows_on_home_about_and_legal(): void
    {
        $embed = e(config('site.office.maps_embed_url'));

        foreach (['home', 'about', 'legal'] as $route) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee('<iframe', false)
                ->assertSee($embed, false)
                ->assertSee('loading="lazy"', false)
                ->assertSee('Petunjuk arah');
        }

        $this->assertStringStartsWith('https://maps.google.com/maps?q=PT.%20Amsa%20Nur%20Indah%20Mandiri', config('site.office.maps_embed_url'));
    }

    public function test_no_map_when_the_place_is_not_set(): void
    {
        config(['site.office.maps_embed_url' => null]);

        $this->get(route('home'))->assertOk()->assertDontSee('<iframe', false);
    }

    public function test_the_privacy_page_mentions_the_google_maps_cookies(): void
    {
        $this->get(route('privacy'))->assertOk()->assertSee('Google Maps');
    }

    public function test_the_structured_data_has_the_map_coordinates_and_memberships(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('"@type":"GeoCoordinates","latitude":-6.1974126,"longitude":106.855927', false)
            ->assertSee('"hasMap":"https://www.google.com/maps/search/?api=1', false)
            ->assertSee('"memberOf"', false)
            ->assertSee('berizin resmi Kementerian Agama RI (PPIU 1031 Tahun 2019 dan PIHK 147 Tahun 2020)', false);
    }

    public function test_llms_txt_summarises_the_company_from_the_site_itself(): void
    {
        $this->seed(ContentSeeder::class);
        $package = Package::published()->upcoming()->inDepartureOrder()->first();
        $article = Article::factory()->create(['published_at' => now()->subDay()]);
        $draft = Article::factory()->create(['published_at' => null]);

        $this->get('/llms.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('# '.config('site.brand'), false)
            ->assertSee('PPIU (Penyelenggara Perjalanan Ibadah Umrah): Nomor 1031 Tahun 2019', false)
            ->assertSee('WhatsApp: '.config('site.phone'), false)
            ->assertSee(config('site.office.address'), false)
            ->assertSee(route('packages.show', $package), false)
            ->assertSee(route('articles.show', $article), false)
            ->assertDontSee($draft->title, false);
    }
}
