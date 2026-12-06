<?php

namespace Tests\Feature;

use App\Filament\Resources\Packages\Pages\CreatePackage;
use App\Filament\Resources\Packages\Pages\EditPackage;
use App\Models\Package;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * "Cara mendaftar" on the package page: the client edits the steps of each
 * package, and the payment step at the end always points to the official
 * account.
 */
class RegistrationStepsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Filament::setCurrentPanel('admin');
    }

    private function signIn(): void
    {
        $this->actingAs(User::factory()->create());
    }

    public function test_a_package_shows_the_usual_steps_until_someone_changes_them(): void
    {
        $package = Package::factory()->create();

        $this->assertSame(Package::REGISTRATION_STEPS, $package->registration_steps);

        $this->get(route('packages.show', $package))
            ->assertOk()
            ->assertSeeInOrder([
                'Cara mendaftar',
                '>1</span> <span class="pt-0.5">Hubungi kami lewat WhatsApp dan sebutkan paket ini serta tipe kamar pilihan Anda.',
                '>2</span> <span class="pt-0.5">Siapkan dokumen yang diminta tim kami.',
                '>3</span>',
                'Lakukan pembayaran hanya ke rekening atas nama PT Amsa Nur Indah Mandiri, lalu simpan bukti setorannya.',
                'Lihat rekening resmi',
            ], false);
    }

    public function test_the_page_shows_the_steps_from_the_admin_then_the_fixed_payment_step(): void
    {
        $umrah = Package::factory()->create(['registration_steps' => ['Datang ke kantor kami di Jakarta Selatan.', 'Isi formulir <b>pendaftaran</b>.', 'Ikuti manasik.']]);

        $this->get(route('packages.show', $umrah))
            ->assertOk()
            ->assertSeeInOrder([
                'Cara mendaftar',
                '>1</span> <span class="pt-0.5">Datang ke kantor kami di Jakarta Selatan.',
                '>2</span> <span class="pt-0.5">Isi formulir &lt;b&gt;pendaftaran&lt;/b&gt;.',
                '>3</span> <span class="pt-0.5">Ikuti manasik.',
                '>4</span>',
                'Lakukan pembayaran hanya ke rekening atas nama PT Amsa Nur Indah Mandiri',
            ], false)
            ->assertDontSee('Hubungi kami lewat WhatsApp dan sebutkan paket ini');

        // Umroh with every step removed: the payment step is still there, as step 1.
        $empty = Package::factory()->create(['registration_steps' => []]);

        $this->get(route('packages.show', $empty))
            ->assertOk()
            ->assertSeeInOrder(['Cara mendaftar', '>1</span>', 'Lakukan pembayaran hanya ke rekening', 'Lihat rekening resmi'], false)
            ->assertDontSee('>2</span> <span class="pt-0.5">', false);

        // Haji khusus has no fixed step (the client found it confusing), so no steps means no section.
        $haji = Package::factory()->hajiKhusus()->create(['registration_steps' => ['Konsultasi di kantor kami.']]);

        $this->get(route('packages.show', $haji))
            ->assertOk()
            ->assertSee('>1</span> <span class="pt-0.5">Konsultasi di kantor kami.', false)
            ->assertDontSee('bank penerima setoran atas nama Menteri, dan bukti setorannya')
            ->assertDontSee('>2</span> <span class="pt-0.5">', false);

        $haji->update(['registration_steps' => []]);

        $this->get(route('packages.show', $haji))->assertOk()->assertDontSee('id="cara-daftar"', false);
    }

    public function test_a_new_package_starts_with_the_usual_steps_and_staff_can_change_them(): void
    {
        Repeater::fake();
        $this->signIn();

        Livewire::test(CreatePackage::class)
            ->assertSchemaStateSet(['registration_steps' => array_map(fn (string $step): array => ['item' => $step], Package::REGISTRATION_STEPS)])
            ->assertSee('Langkah terakhir tampil otomatis')
            ->assertSee('Lakukan pembayaran hanya ke rekening atas nama PT Amsa Nur Indah Mandiri')
            ->fillForm(['type' => Package::HAJI_KHUSUS])
            ->assertDontSee('Langkah terakhir tampil otomatis')
            ->fillForm([
                'name' => 'Haji Khusus Plus',
                'currency' => 'USD',
                'registration_steps' => [['item' => 'Konsultasi di kantor kami.'], ['item' => 'Daftarkan nomor porsi bersama tim kami.']],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(['Konsultasi di kantor kami.', 'Daftarkan nomor porsi bersama tim kami.'], Package::sole()->registration_steps);
    }

    public function test_staff_can_edit_and_remove_steps_of_an_existing_package(): void
    {
        Repeater::fake();
        $this->signIn();
        $package = Package::factory()->create();

        Livewire::test(EditPackage::class, ['record' => $package->getKey()])
            ->assertSchemaStateSet(['registration_steps' => array_map(fn (string $step): array => ['item' => $step], Package::REGISTRATION_STEPS)])
            ->fillForm(['registration_steps' => [['item' => 'Siapkan paspor yang masih berlaku 8 bulan.']]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(['Siapkan paspor yang masih berlaku 8 bulan.'], $package->fresh()->registration_steps);

        Livewire::test(EditPackage::class, ['record' => $package->getKey()])
            ->fillForm(['registration_steps' => []])
            ->call('save')
            ->assertHasNoFormErrors();

        // Removed on purpose, so nothing fills the usual steps back in.
        $this->assertSame([], $package->fresh()->registration_steps);
    }

    public function test_a_step_may_be_a_long_sentence_but_not_a_paragraph(): void
    {
        Repeater::fake();
        $this->signIn();
        $package = Package::factory()->create();

        Livewire::test(EditPackage::class, ['record' => $package->getKey()])
            ->fillForm(['registration_steps' => [['item' => str_repeat('a', 301)]]])
            ->call('save')
            ->assertHasFormErrors(['registration_steps.0.item' => 'max']);

        Livewire::test(EditPackage::class, ['record' => $package->getKey()])
            ->fillForm(['registration_steps' => [['item' => str_repeat('a', 250)]]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame([str_repeat('a', 250)], $package->fresh()->registration_steps);
    }

    public function test_packages_saved_before_the_change_keep_the_same_steps(): void
    {
        $migration = require database_path('migrations/2026_12_06_100000_add_registration_steps_to_packages.php');

        $old = Package::factory()->create();
        $edited = Package::factory()->create(['registration_steps' => ['Langkah dari klien.']]);
        DB::table('packages')->where('id', $old->id)->update(['registration_steps' => null, 'updated_at' => now()->subWeek()]);
        $updatedAt = $old->fresh()->updated_at->toDateTimeString();

        $migration->fillSteps();

        $this->assertSame(Package::REGISTRATION_STEPS, $old->fresh()->registration_steps);
        $this->assertSame($updatedAt, $old->fresh()->updated_at->toDateTimeString());
        $this->assertSame(['Langkah dari klien.'], $edited->fresh()->registration_steps);
    }
}
