<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    /**
     * The eight photos that lived in config/site.php ('gallery') until
     * December 2026, from the 2024 company profile.
     */
    private const PHOTOS = [
        ['ziarah-madinah', 960, 640, 'Ziarah di sekitar kota Madinah', 'Rombongan jemaah membentangkan spanduk Jamaah Umroh PT Amsa Nur Indah Mandiri di depan sebuah masjid di Madinah'],
        ['ibadah-makkah', 960, 640, 'Beribadah di Makkah', 'Jemaah Amsa Nur berpakaian ihram saat beribadah di Makkah'],
        ['manasik-jakarta', 960, 640, 'Manasik di Jakarta sebelum berangkat', 'Jemaah mengikuti manasik umroh di aula hotel di Jakarta'],
        ['masjid-nabawi', 960, 640, 'Beribadah di Madinah (Raudhah)', 'Jemaah pria Amsa Nur berfoto bersama di dalam Masjid Nabawi'],
        ['ziarah-makkah', 960, 640, 'Ziarah di sekitar kota Makkah', 'Rombongan jemaah dengan spanduk Amsa Nur di kaki bukit saat ziarah di sekitar Makkah'],
        ['bandara', 864, 576, 'Hari pertama: Jakarta–Jeddah–Makkah', 'Rombongan jemaah berfoto dengan spanduk Selamat Datang Jamaah Umroh di bandara'],
        ['qiyamul-lail', 960, 640, 'Pelatihan qiyamul lail di Makkah', 'Jemaah salat berjamaah saat pelatihan qiyamul lail'],
        ['pelataran-nabawi', 960, 640, 'Beribadah di Madinah', 'Jemaah duduk di pelataran Masjid Nabawi pada malam hari'],
    ];

    public function up(): void
    {
        Schema::create('gallery_photos', function (Blueprint $table) {
            $table->id();
            $table->string('image_path');
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->string('caption')->nullable();
            $table->string('alt')->nullable();
            $table->integer('sort')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        // Tests build their own photos; copying files there would touch the real storage folder.
        if (app()->runningUnitTests()) {
            return;
        }

        $disk = Storage::disk('public');

        foreach (self::PHOTOS as $sort => [$file, $width, $height, $caption, $alt]) {
            $source = public_path("images/jemaah/{$file}-960.webp");

            if (! is_file($source)) {
                continue;
            }

            $disk->put("gallery/{$file}.webp", file_get_contents($source));
            $disk->put("gallery/{$file}-960.webp", file_get_contents($source));
            $disk->put("gallery/{$file}-480.webp", file_get_contents(public_path("images/jemaah/{$file}-480.webp")));

            DB::table('gallery_photos')->insert([
                'image_path' => "gallery/{$file}.webp",
                'width' => $width,
                'height' => $height,
                'caption' => $caption,
                'alt' => $alt,
                'sort' => $sort,
                'is_published' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery_photos');
    }
};
