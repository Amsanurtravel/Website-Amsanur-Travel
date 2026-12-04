<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Optional landscape photo at the top of the package page (activities or facilities).
        Schema::table('packages', function (Blueprint $table) {
            $table->string('banner_path')->nullable()->after('summary');
            $table->string('banner_alt')->nullable()->after('banner_path');
            $table->unsignedSmallInteger('banner_width')->nullable()->after('banner_alt');
            $table->unsignedSmallInteger('banner_height')->nullable()->after('banner_width');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn(['banner_path', 'banner_alt', 'banner_width', 'banner_height']);
        });
    }
};
