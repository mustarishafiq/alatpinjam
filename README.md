# AlatPinjam

Sistem untuk tahu siapa pegang alat, di mana, dan bila perlu pulang. Laravel 13, PHP 8.3 ke atas. Tiada langkah `npm`.

## Cuba di komputer sendiri

Dengan Laravel Herd: letak folder ni dalam folder Herd, buka terminal di dalamnya, kemudian:

```
composer setup
php artisan db:seed
```

Buka `http://alatpinjam.test`. Tanpa Herd, jalankan `php artisan serve` dan buka `http://localhost:8000`.
Tukar `APP_URL` dalam `.env` kepada alamat yang sama, sebab QR dan pautan jemputan guna alamat tu.

`db:seed` masukkan data contoh. Semua kata laluan: `katalaluan`

| E-mel | Peranan |
| --- | --- |
| farid@contoh.test | Admin |
| ali@contoh.test, abu@contoh.test, siti@contoh.test | Ahli |

Untuk mula kosong: `php artisan migrate:fresh`, kemudian daftar di `/daftar`.

## Pasang di server

1. `composer install --no-dev --optimize-autoloader`, dan halakan domain ke folder `public`.
2. Dalam `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`, `SESSION_SECURE_COOKIE=true`, tetapan pangkalan data dan e-mel (`MAIL_*`).
3. `php artisan key:generate`, `php artisan migrate --force`, `php artisan optimize`.
4. Cron, untuk peringatan harian jam 8 pagi: `* * * * * cd /path/alatpinjam && php artisan schedule:run >/dev/null 2>&1`
5. Kalau di belakang proxy atau Cloudflare, isi `TRUSTED_PROXIES`.
6. Backup pangkalan data dan folder `storage/app/private`. Gambar ada di situ.

**HTTPS wajib** untuk kamera, NFC dan GPS dalam telefon. Tulis tag NFC hanya boleh dari Chrome di Android. iPhone boleh baca tag yang dah ditulis.

SQLite cukup untuk satu syarikat. Untuk banyak syarikat, guna MySQL/MariaDB atau PostgreSQL.

Peta guna jubin percuma OpenStreetMap, untuk trafik kecil sahaja. Kalau ramai pengguna, tukar `MAP_TILES` dan `MAP_CREDIT` kepada pembekal berbayar.

## Import dari Excel

Alat > Import dari Excel. Terima `.xlsx` dan `.csv` sehingga 5 MB, 5,000 baris dan 2,000 unit. Hanya lajur **Nama alat** wajib, dan tajuk English seperti Item, Qty dan Location dikenali. Senarai ditunjuk untuk disemak dulu sebelum disimpan. Kod yang dah ada dilangkau, jadi fail yang sama boleh dimuat naik semula kalau setiap baris ada kod.

Di server, pastikan `upload_max_filesize` dalam PHP sekurang-kurangnya `5M` (gambar perlukan `15M`), dan `zip` serta `xmlreader` dihidupkan.

## Kalau tag hilang

Setiap alat ada kod tetap, contohnya `HMR-001`. Ukir atau cat kod tu pada alat. QR, NFC atau barkod kilang cuma cara cepat untuk buka rekod yang sama. Bila tag hilang, tekan **Ganti tag**, dan tag lama terus tak boleh dipakai.

## Kaunter tablet

Akaun > Tempat dan kaunter > **Hidupkan kaunter tablet**, kemudian buka pautannya pada tablet di stor. Pautan tu sendiri ialah kunci, jadi jangan kongsi. Orang yang ada PIN perlu masukkan PIN bila ambil alat. Pengimbas barkod USB atau Bluetooth boleh terus dipakai.

## Belum ada

- Bayaran langganan untuk pelanggan SaaS.
- Hantar WhatsApp secara automatik. Sekarang butang WhatsApp buka mesej siap tulis, dan notis keluar dalam app.
- Jejak GPS, RFID atau Bluetooth secara langsung. Lokasi dalam peta ialah lokasi terakhir yang direkod.

## Untuk programmer

Peraturan ambil, pulang, alih dan tempah: `app/Support/ToolDesk.php`. Pengasingan data syarikat: `BelongsToTeam` dan `SetTenant`. Ujian: `composer test`.
