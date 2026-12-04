<?php

use App\Support\ResponsiveImage;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * A credit line under article covers, and a cover photo for each of the
 * twelve guides written for the site. The photos are free Unsplash photos
 * (see database/seeders/content/covers/SUMBER.md). An article that already
 * has a cover, or no longer exists, is left alone.
 */
return new class extends Migration
{
    /**
     * slug => [alt text, credit]
     */
    public const COVERS = [
        'cara-cek-travel-umrah-dan-haji-resmi' => ['Seseorang memeriksa informasi di layar ponsel', 'Foto ilustrasi: Kelli McClintock/Unsplash'],
        'syarat-dan-dokumen-umrah' => ['Paspor Indonesia terselip di pegangan koper di bandara', 'Foto ilustrasi: Yazid N/Unsplash'],
        'memahami-biaya-paket-umrah' => ['Kamar hotel dengan empat tempat tidur berjajar', 'Foto ilustrasi: Loyd Benedict Benedicto/Unsplash'],
        'umrah-mandiri-atau-lewat-travel-resmi' => ['Rombongan jemaah berpakaian putih berjalan bersama', 'Foto ilustrasi: Windi Setyawan/Unsplash'],
        'umrah-libur-akhir-tahun' => ['Kakbah dan pelataran Masjidil Haram di Makkah', 'Foto ilustrasi: Sam Riz/Unsplash'],
        'menabung-untuk-umrah' => ['Toples kaca berisi uang koin dengan tunas tanaman di atasnya', 'Foto ilustrasi: Towfiqu barbhuiya/Unsplash'],
        'kalender-umrah-1448-h' => ['Buku agenda terbuka di halaman kalender bulanan', 'Foto ilustrasi: Eric Rothermel/Unsplash'],
        'daftar-haji-khusus-awal-tahun' => ['Jemaah haji berpakaian ihram memadati bukit di Padang Arafah', 'Foto ilustrasi: ekrem osmanoglu/Unsplash'],
        'umrah-ramadhan-2027' => ['Kakbah di malam hari dikelilingi jemaah yang bertawaf', 'Foto ilustrasi: Mseesquare Shahiq/Unsplash'],
        'raudhah-dan-itikaf-saat-ramadhan' => ['Kubah Hijau dan menara Masjid Nabawi di Madinah', 'Foto ilustrasi: djonk creative/Unsplash'],
        'umrah-bersama-orang-tua-lansia' => ['Tangan mengambil obat dari kotak obat harian', 'Foto ilustrasi: Laurynas Me/Unsplash'],
        'puasa-saat-umrah-ramadhan' => ['Kurma dalam mangkuk putih', 'Foto ilustrasi: VD Photography/Unsplash'],
    ];

    /**
     * The widths in Article::COVER_WIDTHS when this was written.
     */
    private const WIDTHS = [480, 960, 1600];

    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->string('cover_credit')->nullable()->after('cover_height');
        });

        $this->attachCovers();
    }

    public function attachCovers(): void
    {
        $disk = Storage::disk('public');

        foreach (self::COVERS as $slug => [$alt, $credit]) {
            $source = database_path("seeders/content/covers/{$slug}.jpg");
            $article = DB::table('articles')->where('slug', $slug)->first(['id', 'cover_path']);

            if (! $article || filled($article->cover_path) || ! is_file($source)) {
                continue;
            }

            $path = "articles/{$slug}.jpg";
            $disk->put($path, file_get_contents($source));
            [$width, $height] = ResponsiveImage::generate($path, self::WIDTHS) ?? [null, null];

            // updated_at stays: a new photo is not a change to the text, so the page keeps its date.
            DB::table('articles')->where('id', $article->id)->update([
                'cover_path' => $path,
                'cover_alt' => $alt,
                'cover_width' => $width,
                'cover_height' => $height,
                'cover_credit' => $credit,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn('cover_credit');
        });
    }
};
