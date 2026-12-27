# AlatPinjam

Sistem untuk tahu siapa pegang alat, di mana, dan bila perlu pulang. Laravel 13, PHP 8.3 ke atas. Tiada langkah `npm`.

<p>
  <a href="https://ko-fi.com/mustarishafiq"><img src="docs/images/ko-fi.png" alt="Sokong di Ko-fi" width="160"></a>
</p>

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

## Peringatan e-mel dan WhatsApp

Peringatan dihantar jam 8 pagi: sehari sebelum pulang, pada hari pulang, selepas 1, 3 dan 7 hari lewat, kemudian setiap minggu. Tekan **Ingatkan** untuk hantar terus. Status setiap mesej ada dalam Akaun > Peringatan. Cron di atas mesti berjalan. Rekod mesej dipadam selepas 90 hari.

**E-mel:** isi `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` dan `MAIL_FROM_ADDRESS`. Selagi `MAIL_MAILER=log`, tiada e-mel dihantar.

**WhatsApp rasmi Meta:** satu nombor dipakai untuk semua syarikat dalam app.

1. Di developers.facebook.com, buat app jenis Business dan tambah WhatsApp. Daftar nombor dan cara bayaran.
2. Di Business Settings, buat System User, beri akses kepada app dan akaun WhatsApp, kemudian jana token dengan kebenaran `whatsapp_business_messaging` dan `whatsapp_business_management`.
3. Isi `WHATSAPP_TOKEN`, `WHATSAPP_PHONE_ID`, `WHATSAPP_ACCOUNT_ID` (WABA ID), `WHATSAPP_APP_SECRET`, dan `WHATSAPP_VERIFY_TOKEN` (apa-apa perkataan rawak pilihan sendiri). Lepas tu `php artisan optimize`.
4. `php artisan alat:wa-templat` hantar 5 templat untuk kelulusan Meta. Tambah `--semak` untuk lihat statusnya. Peringatan hanya boleh keluar selepas templat berstatus APPROVED.
5. Webhook: URL `https://domain/webhook/whatsapp`, verify token yang sama, dan langgan medan `messages`. Tanpa webhook, status Sampai dan Dibaca serta balasan BERHENTI tak akan direkod.

WhatsApp tutup dari awal untuk setiap orang, sebab Meta wajibkan persetujuan. Hidupkan dalam Akaun, atau admin tanda selepas orang tu setuju. Kalau dia balas BERHENTI, hanya dia boleh hidupkan semula. Kalau Meta tamatkan versi API, tukar `WHATSAPP_VERSION`.

## Jadual servis

Buka alat > **Tambah jadual**. Boleh ikut masa (setiap 6 bulan), ikut meter jam (setiap 100 jam), atau mana yang sampai dulu. Satu jadual boleh terus dipakai untuk semua unit dengan nama yang sama.

- Alat yang ikut jam akan minta bacaan meter bila dipulangkan. Tak wajib, tapi kiraan jam hanya setepat bacaan terakhir.
- **Tahan pinjaman kalau lewat servis** menghalang alat diambil sampai servis direkod. Alat yang sedang dipinjam tak terkesan.
- Admin diingatkan bila servis dah dekat (7 hari, atau baki 10% jam), bila sampai masa, kemudian setiap minggu.
- Kos dan resit hanya admin nampak. Semua rekod boleh dimuat turun sebagai CSV.

## Set alat

Alat > **Set alat**. Admin kumpulkan alat yang selalu dibawa bersama, contohnya "Set wiring", dan sesiapa boleh ambil semuanya sekali gus. Alat yang tak ada ditunjuk dan ditinggalkan. Bila pulang, tanda hanya alat yang betul-betul balik; yang tertinggal kekal pada peminjam. Setiap alat masih ada rekod sendiri, dan satu alat boleh ada dalam beberapa set. QR set boleh dicetak dan dilekat pada kotak.

Set belum boleh ditempah, dan belum ada di kaunter tablet.

## Audit stok

Akaun > **Audit stok**. Pilih tempat dan scan alat satu-satu; kamera kekal terbuka. Beberapa admin boleh kira tempat yang sama serentak, dan kiraan yang belum siap boleh disambung kemudian.

Bila ditamatkan, alat yang tak dijumpai boleh ditanda **Hilang** (tak boleh dipinjam), dan alat yang salah tempat boleh terus ditukar lokasinya. Alat yang sedang dipinjam atau diambil semasa audit tak dikira hilang. Bila alat dijumpai semula, tekan **Dah jumpa**. Setiap scan perlukan sambungan internet.

## Laporan bulanan

Laporan > **Laporan bulanan**. Tekan Cetak, dan pilih "Save as PDF" kalau nak simpan fail. Pinjaman dikira lewat pada bulan alat sepatutnya dipulangkan. Alat dicadangkan untuk diganti bila kos servis 12 bulan sampai separuh harga beli, atau rosak 3 kali. Isi **Harga beli** pada alat, atau lajur Harga seunit dalam Excel, supaya perbandingan tu boleh dibuat.

## Kalau tag hilang

Setiap alat ada kod tetap, contohnya `HMR-001`. Ukir atau cat kod tu pada alat. QR, NFC atau barkod kilang cuma cara cepat untuk buka rekod yang sama. Bila tag hilang, tekan **Ganti tag**, dan tag lama terus tak boleh dipakai.

## Kaunter tablet

Akaun > Tempat dan kaunter > **Hidupkan kaunter tablet**, kemudian buka pautannya pada tablet di stor. Pautan tu sendiri ialah kunci, jadi jangan kongsi. Orang yang ada PIN perlu masukkan PIN bila ambil alat. Pengimbas barkod USB atau Bluetooth boleh terus dipakai.

## Belum ada

- Bayaran langganan untuk pelanggan SaaS.
- Jejak GPS, RFID atau Bluetooth secara langsung. Lokasi dalam peta ialah lokasi terakhir yang direkod.

## Untuk programmer

Peraturan ambil, pulang, alih dan tempah: `app/Support/ToolDesk.php`. Pengasingan data syarikat: `BelongsToTeam` dan `SetTenant`. Ujian: `composer test`.
