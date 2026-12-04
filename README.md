# Website Amsa Nur Tour & Travel

Situs PT Amsa Nur Indah Mandiri (umroh dan haji khusus). Dibangun dengan Laravel 13 (PHP 8.5), panel admin Filament 5 di `/admin`, Tailwind 4, dan SQLite.

## Menjalankan di komputer

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

Buat akun admin dengan `php artisan make:filament-user`.

## Pratinjau untuk klien (Vercel)

Vercel tidak menjalankan PHP. Karena itu, yang tayang di <https://websiteamsanurtravel.vercel.app> adalah salinan statis halaman publik di folder `preview/`, dibuat oleh `php artisan site:export`.

- Panel admin tidak ikut. Isi diubah lewat admin di komputer, lalu diekspor ulang.
- Tombol WhatsApp langsung ke wa.me, jadi klik tidak tercatat di statistik admin.
- Pratinjau tidak diindeks Google (header `X-Robots-Tag: noindex` di `vercel.json` dan `robots.txt`).
- Tanggal membeku saat ekspor, misalnya "Keberangkatan terdekat". Ekspor ulang setelah ada keberangkatan yang lewat.

Memperbarui pratinjau:

```bash
npm run build
php artisan site:export
git add -A
git commit -m "Perbarui pratinjau"
git push
```

Vercel menayangkan versi baru otomatis setelah `git push`.

## Situs live (amsanurtravel.com)

Sejak 4 Desember 2026 situs live adalah aplikasi Laravel ini di Hostinger Premium, lengkap dengan admin di <https://amsanurtravel.com/admin>. Isi (paket, artikel, testimoni) diubah langsung di admin online, dan database-nya ada di server.

Susunan di server:

- `~/domains/amsanurtravel.com/laravel`: repositori ini, dengan `.env` (dari `.env.hostinger.example`) dan `database/database.sqlite`.
- `~/domains/amsanurtravel.com/public_html`: symlink ke `laravel/public`.
- `~/domains/amsanurtravel.com/public_html_static_backup`: situs statis lama, cadangan.

Kode baru tayang lewat `deploy.sh`: cron menjalankannya tiap 5 menit, dan skrip hanya bekerja kalau `main` di GitHub punya commit baru. Skrip itu mencadangkan database ke `storage/app/backups` (30 terakhir), lalu menjalankan `composer install`, `migrate`, dan `optimize`. Jadi alurnya cukup:

```bash
npm run build   # hanya kalau CSS/JS berubah; public/build ikut di-commit
git push
```

Jangan ubah isi database lokal untuk situs live, karena isi live hidup di server. `php artisan site:publish` dan branch `hostinger` tidak dipakai lagi.

## Tes

```bash
php artisan test
```
