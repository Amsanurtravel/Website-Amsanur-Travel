<?php

namespace Tests\Feature;

use App\Filament\Pages\ContactSettingsPage;
use App\Models\User;
use App\Support\ContactSettings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class ContactSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Filament::setCurrentPanel('admin');
    }

    public function test_guests_cannot_open_the_page(): void
    {
        $this->get('/admin/pengaturan-kontak')->assertRedirect('/admin/login');
    }

    public function test_saved_contact_details_appear_on_the_site(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/pengaturan-kontak')->assertOk()->assertSee('082112220576');

        Livewire::test(ContactSettingsPage::class)
            ->fillForm([
                'whatsapp' => '0813 9999 1234',
                'email' => 'info@contoh.id',
                'street' => 'Jl. Contoh No. 1',
                'saturday_opens' => null,
                'saturday_closes' => null,
                'socials.Facebook' => 'https://www.facebook.com/contoh',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        // Each request boots the app again; simulate that from the stored row.
        config(['site.email' => 'lama@contoh.id']);
        Cache::flush();
        ContactSettings::apply();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('info@contoh.id')
            ->assertSee('Jl. Contoh No. 1, Jakarta Pusat, DKI Jakarta 10440')
            ->assertSee('https://www.facebook.com/contoh', false);

        $this->get('/wa')->assertRedirectContains('https://wa.me/6281399991234');

        $this->assertNull(config('site.office.hours.1.opens'));
        $this->assertSame('09:00', config('site.office.hours.0.opens'));
    }

    public function test_it_rejects_a_broken_whatsapp_number_and_backwards_hours(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ContactSettingsPage::class)
            ->fillForm(['whatsapp' => '12345', 'weekdays_opens' => '17:00', 'weekdays_closes' => '09:00'])
            ->call('save')
            ->assertHasFormErrors(['whatsapp', 'weekdays_closes']);

        $this->assertDatabaseCount('settings', 0);
    }
}
