<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A switch to hide a package or article without losing its publish date, so
 * showing it again later does not move an old article to the top as "new".
 * Every existing row stays as it is (visible unless it is a draft).
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['packages', 'articles'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->boolean('is_published')->default(true)->after('published_at');
            });
        }
    }

    public function down(): void
    {
        foreach (['packages', 'articles'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn('is_published');
            });
        }
    }
};
