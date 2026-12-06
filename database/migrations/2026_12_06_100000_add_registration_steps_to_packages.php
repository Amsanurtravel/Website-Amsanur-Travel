<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "Cara mendaftar" on the package page becomes a list the client edits per
 * package, like "Persyaratan pendaftaran". Existing packages get the steps the
 * page showed until now. The payment step after them stays fixed in code.
 */
return new class extends Migration
{
    private const STEPS = [
        'Hubungi kami lewat WhatsApp dan sebutkan paket ini serta tipe kamar pilihan Anda.',
        'Siapkan dokumen yang diminta tim kami.',
    ];

    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->json('registration_steps')->nullable()->after('requirements');
        });

        $this->fillSteps();
    }

    /**
     * Packages saved before this change keep showing the same steps.
     */
    public function fillSteps(): void
    {
        // Query builder, so "Info paket diperbarui" on each page keeps its date.
        DB::table('packages')->whereNull('registration_steps')->update(['registration_steps' => json_encode(self::STEPS)]);
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn('registration_steps');
        });
    }
};
