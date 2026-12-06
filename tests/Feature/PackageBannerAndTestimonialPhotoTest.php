<?php

namespace Tests\Feature;

use App\Filament\Resources\Packages\Pages\EditPackage;
use App\Filament\Resources\Representatives\Pages\ListRepresentatives;
use App\Filament\Resources\Testimonials\Pages\CreateTestimonial;
use App\Filament\Resources\Testimonials\Pages\ListTestimonials;
use App\Models\Package;
use App\Models\Testimonial;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The optional package banner, testimonial photos and the admin's links to the public pages.
 */
class PackageBannerAndTestimonialPhotoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');
        Filament::setCurrentPanel('admin');
        $this->actingAs(User::factory()->create());
    }

    public function test_a_package_gets_an_optional_landscape_banner(): void
    {
        $package = Package::factory()->create();

        Livewire::test(EditPackage::class, ['record' => $package->getKey()])
            ->fillForm([
                'banner_path' => UploadedFile::fake()->image('banner.jpg', 1600, 900),
                'banner_alt' => 'Jemaah di pelataran Masjid Nabawi',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $package->refresh();
        Storage::disk('public')->assertExists($package->banner_path);
        $this->assertStringStartsWith('packages/', $package->banner_path);
        $this->assertSame([1600, 900], [$package->banner_width, $package->banner_height]);

        $this->get(route('packages.show', $package))
            ->assertOk()
            ->assertSee('alt="Jemaah di pelataran Masjid Nabawi"', false)
            ->assertSee('<meta property="og:image" content="'.$package->bannerUrl().'">', false);
    }

    public function test_the_banner_is_optional_but_needs_a_caption(): void
    {
        $package = Package::factory()->create();

        $this->get(route('packages.show', $package))->assertOk()->assertDontSee('fetchpriority="high"', false);

        Livewire::test(EditPackage::class, ['record' => $package->getKey()])
            ->fillForm(['banner_path' => UploadedFile::fake()->image('banner.jpg', 1600, 900), 'banner_alt' => null])
            ->call('save')
            ->assertHasFormErrors(['banner_alt' => 'required']);

    }

    public function test_a_portrait_brochure_is_shown_whole_and_opens_full_screen(): void
    {
        $package = Package::factory()->create();

        Livewire::test(EditPackage::class, ['record' => $package->getKey()])
            ->fillForm(['banner_path' => UploadedFile::fake()->image('brosur.jpg', 1080, 1350), 'banner_alt' => 'Brosur Umroh Ekonomis 12 hari'])
            ->call('save')
            ->assertHasNoFormErrors();

        $package->refresh();
        $this->assertSame([1080, 1350], [$package->banner_width, $package->banner_height]);

        $this->get(route('packages.show', $package))
            ->assertOk()
            ->assertSee('width="1080" height="1350"', false)
            ->assertDontSee('aspect-video', false)
            ->assertSee('data-zoom="gambar-paket"', false)
            ->assertSee('<dialog id="gambar-paket"', false)
            ->assertSee('Perbesar gambar')
            ->assertSee('href="'.$package->bannerUrl().'" target="_blank"', false);
    }

    public function test_a_banner_shared_by_a_duplicated_package_survives_until_the_last_one_goes(): void
    {
        Storage::disk('public')->put('packages/sama.jpg', 'x');
        $first = Package::factory()->create(['banner_path' => 'packages/sama.jpg']);
        $copy = Package::factory()->create(['banner_path' => 'packages/sama.jpg']);

        $first->delete();
        Storage::disk('public')->assertExists('packages/sama.jpg');

        $copy->update(['banner_path' => null]);
        Storage::disk('public')->assertMissing('packages/sama.jpg');
    }

    public function test_a_testimonial_can_have_a_photo_and_falls_back_to_initials(): void
    {
        Livewire::test(CreateTestimonial::class)
            ->fillForm([
                'name' => 'Hj. Siti Aminah',
                'quote' => 'Pembimbingnya sabar.',
                'photo_path' => UploadedFile::fake()->image('foto.jpg', 400, 400),
                'is_published' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $withPhoto = Testimonial::sole();
        Storage::disk('public')->assertExists($withPhoto->photo_path);
        $this->assertStringStartsWith('testimonials/', $withPhoto->photo_path);

        $withoutPhoto = Testimonial::factory()->create(['name' => 'Bapak Ahmad Fauzi', 'is_published' => true]);
        $this->assertSame('AF', $withoutPhoto->initials());

        $this->get(route('home'))
            ->assertOk()
            ->assertSee($withPhoto->photoUrl(), false)
            ->assertSeeInOrder(['AF', 'Bapak Ahmad Fauzi']);

        $old = $withPhoto->photo_path;
        $withPhoto->update(['photo_path' => null]);
        Storage::disk('public')->assertMissing($old);
    }

    public function test_the_admin_lists_link_to_the_public_pages(): void
    {
        Livewire::test(ListRepresentatives::class)->assertActionHasUrl('view', route('representatives'));
        Livewire::test(ListTestimonials::class)->assertActionHasUrl('view', route('home').'#testimoni');
    }
}
