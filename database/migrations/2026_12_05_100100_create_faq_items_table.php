<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faq_items', function (Blueprint $table) {
            $table->id();
            $table->string('page', 20)->index();
            $table->string('question');
            $table->text('answer');
            // Fixed target of a link elsewhere on the site, e.g. "cara-cek-izin".
            $table->string('anchor', 50)->nullable()->unique();
            $table->integer('sort')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        // The questions that were written in app/Support/Faq.php until December 2026.
        $legalName = 'PT Amsa Nur Indah Mandiri';

        $items = [
            'home' => [
                ['Apakah Amsa Nur memiliki izin resmi?', "Ya. {$legalName} memegang izin PPIU Nomor 1031 Tahun 2019 untuk umroh dan izin PIHK Nomor 147 Tahun 2020 untuk haji khusus. Anda bisa mengecek sendiri keaslian izin tersebut; caranya ada di halaman Legalitas."],
                ['Apa saja yang sudah termasuk dalam harga paket umroh?', 'Pada paket umroh ekonomis kami: tiket pesawat kelas ekonomi pulang-pergi, visa umroh, hotel sesuai paket, manasik dan bermalam di hotel Jakarta sebelum berangkat, serta umroh tiga kali. Rincian lengkap setiap keberangkatan ada di halaman paketnya, karena isinya bisa sedikit berbeda.'],
                ['Biaya apa yang belum termasuk?', 'Transportasi dari luar Jakarta, paspor dan vaksin, keperluan pribadi, serta tur di luar program. Selain itu ada biaya perlengkapan dan asuransi Rp 1.750.000 per orang di luar harga paket umroh.'],
                ['Dokumen apa yang perlu disiapkan untuk umroh?', 'Paspor yang masih berlaku minimal 6 bulan dari tanggal keberangkatan, bukti vaksin meningitis dan polio, surat keterangan sehat dari dokter, serta kartu BPJS Kesehatan (JKN) yang aktif. Visa umroh kami urus sebagai bagian dari paket.'],
                ['Apa bedanya harga quad, triple, dan double?', 'Harga dihitung per orang sesuai jumlah penghuni kamar hotel: quad berarti sekamar berempat, triple sekamar bertiga, dan double sekamar berdua. Semakin sedikit penghuni kamar, semakin tinggi harganya.'],
                ['Apakah harga paket bisa berubah?', 'Bisa. Harga dapat berubah sewaktu-waktu menyesuaikan kebijakan Kerajaan Arab Saudi dan maskapai. Harga yang berlaku dikonfirmasi oleh tim kami saat Anda mendaftar.'],
                ['Bagaimana cara mendaftar?', 'Hubungi kami lewat WhatsApp resmi dan sebutkan paket serta tanggal keberangkatan yang Anda pilih. Tim kami akan menjelaskan dokumen yang perlu disiapkan dan cara pembayarannya.'],
                ['Ke rekening mana saya membayar?', "Sesuai aturan, biaya umroh disetor ke rekening penampungan atas nama {$legalName} di bank penerima setoran, dan Anda menerima bukti setorannya. Jangan mentransfer ke rekening pribadi atas nama siapa pun, dan pastikan nomor rekening lewat nomor WhatsApp resmi yang tercantum di situs ini."],
            ],
            'legal' => [
                ['Apa itu PPIU dan PIHK?', 'PPIU (Penyelenggara Perjalanan Ibadah Umrah) adalah izin bagi travel untuk memberangkatkan jemaah umroh. PIHK (Penyelenggara Ibadah Haji Khusus) adalah izin untuk menyelenggarakan haji khusus. Travel tanpa izin tersebut tidak boleh memberangkatkan jemaah.'],
                ['Bagaimana cara mengecek izin travel?', 'Lewat aplikasi resmi Kementerian Haji dan Umrah, SatuHaji: buka Layanan, pilih Umrah & Haji Khusus, lalu Penyelenggara Umrah (PPIU), dan cari nama travel. Bisa juga lewat halaman publik SISKOPATUH. Pastikan nama perusahaan, nomor izin, status aktif, dan akreditasinya cocok.', 'cara-cek-izin'],
                ['Mengapa saya perlu mengecek izin travel sendiri?', 'Karena nomor izin bisa saja dicantumkan oleh pihak yang tidak berhak. Dengan mengecek sendiri lewat kanal resmi pemerintah, Anda memastikan nama travel, nomor izin, dan statusnya cocok sebelum membayar.'],
                ['Bagaimana memastikan pembayaran saya aman?', "Bayar hanya ke rekening atas nama {$legalName}, simpan bukti transfer, dan minta kuitansi resmi. Jika ada yang meminta transfer ke rekening pribadi atau menawarkan harga yang jauh di bawah kewajaran, hentikan dan hubungi nomor resmi kami."],
            ],
            'haji' => [
                ['Apa itu haji khusus (haji plus)?', 'Haji khusus adalah haji dengan kuota resmi pemerintah yang diselenggarakan oleh travel berizin PIHK. Jemaah mendapat nomor porsi resmi, masa tunggu yang lebih singkat daripada haji reguler, dan layanan yang lebih lengkap.'],
                ['Berapa lama daftar tunggu haji khusus di Amsa Nur?', 'Perkiraan antrean saat ini sekitar 6 sampai 7 tahun sejak nomor porsi terbit. Tahun keberangkatan mengikuti nomor porsi dan kuota yang ditetapkan pemerintah.'],
                ['Bagaimana pembayaran setoran awal haji khusus?', 'Sesuai aturan pemerintah, setoran awal Bipih Khusus (USD 4.000 per Januari 2026) dibayarkan ke bank penerima setoran atas nama Menteri, bukan ke rekening travel, dan bukti setorannya memuat nomor porsi Anda. Pelunasan dilakukan mengikuti tahun keberangkatan. Biaya layanan paket kami dijelaskan terpisah oleh tim kami sebelum Anda menyetor.'],
                ['Apa syarat mendaftar haji khusus?', 'Beragama Islam, berusia minimal 12 tahun saat mendaftar, dan terdaftar sebagai peserta aktif BPJS Kesehatan (JKN). Lalu kirimkan KTP, Kartu Keluarga, akta lahir atau akta nikah, dan paspor (bila sudah ada) lewat WhatsApp atau email.'],
                ['Apa beda haji khusus dan haji furoda?', 'Haji khusus memakai kuota resmi Indonesia dengan nomor porsi dan antrean. Haji furoda memakai visa nonkuota yang sepenuhnya ditentukan Arab Saudi, tanpa nomor porsi, sehingga kepastiannya rendah: pada 2025 dan 2026 Arab Saudi tidak menerbitkan visa furoda. Menurut aturan, jemaah visa nonkuota tetap harus berangkat melalui PIHK berizin.'],
            ],
        ];

        foreach ($items as $page => $questions) {
            foreach ($questions as $sort => $item) {
                DB::table('faq_items')->insert([
                    'page' => $page,
                    'question' => $item[0],
                    'answer' => $item[1],
                    'anchor' => $item[2] ?? null,
                    'sort' => $sort,
                    'is_published' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('faq_items');
    }
};
