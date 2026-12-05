# Progres Eksekusi Backend Creative Universe

## Baseline Codex Cloud

- Aplikasi `main` pada `2f2f5c176b8b21535d5414cb28ee1b76abd2b260`, checkout bersih dari GitHub. Perubahan dikerjakan pada branch `codex/backend-continuation`.
- Master Guidebook `main` pada `ff29bb1d8f90cd954bc4d67c79c2c7d585333560`. Rujukan aktif untuk fondasi ialah PRD FND-01–03, Autentikasi dan Sesi, Pengelolaan Akun, Peran dan Hak Akses, ERD, serta Skenario Uji Akun dan Akses. Catatan implementasi Laravel sebelum reset dan receipt historis tetap menjadi bukti untuk revisinya masing-masing.
- Runtime Cloud memakai image resmi `composer:2` pada digest `sha256:5b2137f112f939a92788ceb5e55f54859d9dbf467a44037cf7760bdda949f365`, dengan PHP 8.5.13 dan Composer 2.11.3. `composer validate --strict`, `composer install --no-interaction --prefer-dist --no-progress` dan `composer check-platform-reqs` lulus untuk lock yang sama, termasuk Laravel 13.45.0, Sanctum 4.5.0, Pusher 7.3.0 dan PHPUnit 12.5.47.
- `php artisan test` pada baseline sebelum perubahan menghasilkan exit 2, 89 tes, 1.160 asersi, lima kegagalan path `LOCALAPPDATA` dan 83 peringatan pembacaan `.env` yang belum ada. Lima tes contention memakai direktori sementara native PHP setelah perbaikan portabilitas. Skenario dua PDO dan pemeriksaan foreign key tetap dijalankan.
- Development memakai `.env` lokal hasil template dan SQLite file `backend/database/creative-universe-dev.sqlite` yang dibuat khusus tugas. `php artisan key:generate --no-interaction` dan `php artisan migrate --no-interaction` lulus. 21 migrasi tercatat dan `PRAGMA foreign_key_check` bersih. Suite memakai SQLite in-memory dan SQLite file disposable untuk contention. `vendor/bin/phpunit --do-not-cache-result` setelah perbaikan path dan setup lokal lulus, **89 tes / 1.223 asersi**, exit 0, sebelum perubahan perilaku backend.

## Status berdasarkan handover

| Fase dan PRD | Status saat baseline | Scope yang masih diperlukan |
| --- | --- | --- |
| P1 · FND-01–03 | PARTIAL | Admin development operasional dalam cakupan loopback yang sudah opt-in. Doran, onboarding, role dan lifecycle produk hanya memiliki bukti fixture atau gap. G1 terbuka. |
| P2 · MAIN-01–03 | FIXTURE ONLY | Home lintas role, komunikasi, dukungan, operasi dan izin aktual. |
| P3 · DES-01–06 | FIXTURE ONLY | Kalender/kapasitas, workflow dan artefak operasional Design. |
| P4 · PRO-01–03 | FIXTURE ONLY | Agenda, PIC, alur produksi dan penyimpanan aktual. |
| P5 · CSP-01–03 | FIXTURE ONLY | Direktori berbasis keanggotaan aktual, rubrik, presensi dan bukti operasional. |
| P6 · RTL-01–04 | FIXTURE ONLY | Master data cabang, otoritas produk, file privat dan laporan. |
| P7 · FRM-01–04 | FIXTURE ONLY | Hak produk, mode publik, versi, respons dan retensi. |
| P8 · integrasi | PARTIAL | Verifikasi engine target, provider, operasi, data, staging dan acceptance G8. |

## Pekerjaan aktif dan dependensi

- CU-BE-21 FND-03 dimulai dari draft perubahan sandi. Baseline sudah memeriksa hash saat mutasi registry dan rollback audit sintetis. Pekerjaan berikutnya menguji kedua urutan transaksi, revokasi, isolasi akun, CSRF dan gate melalui HTTP, lalu melanjutkan lifecycle perangkat dan akses Portal Foundation.
- Migrasi identitas `090100` dan sesi `090200` secara eksplisit menolak engine selain SQLite. Unduhan image MySQL 8.4 untuk verifikasi terisolasi juga gagal karena ruang Docker habis. Kompatibilitas MySQL masih perlu implementasi dan pengujian, dengan konfirmasi versi target pada OD-07.
- OD-03/04/05 mengikat kebijakan sesi dan pemulihan produk, hierarki, katalog divisi, dan pemantauan penolakan. OD-06 mengikat adapter Doran eksternal. Skenario sintetis serta bagian kebutuhan yang telah eksplisit dapat berjalan secara independen. Status keputusan, ruang lingkup fitur dan bukti G1–G8 dirujuk ke handover dan Open Decisions.

## CU-BE-21 · FND-03 · Perubahan sandi Admin development

- **OPERATIONAL VERIFIED** untuk Admin development lokal. `POST /api/dev/admin/password` memerlukan `CU_DEVELOPMENT_ADMIN=true` dan opt-in tambahan `CU_DEVELOPMENT_PASSWORD_CHANGE=true`, peer dan Host loopback, SQLite, sesi database dan CSRF. Kedua flag default mati. Saat fitur tertutup, permintaan ditolak sebelum sesi dibuat.
- Verifikasi sandi lama mengikuti identitas lokal khusus development. Akun dengan sumber campuran ditolak. Pembaruan bersyarat mengambil lock SQLite sebelum pemeriksaan ulang role dan perangkat, lalu hash, revokasi registry dan audit commit bersama. Pada sukses, semua perangkat akun terkait dicabut dan sesi pemanggil berakhir. Batas 12–72 byte yang sudah ada berlaku pada jalur development ini. Kebijakan sesi produk tetap pada OD-03.
- Suite penuh PASS **90 tes / 1.239 asersi**, exit 0. Dua PDO SQLite pada file yang sama membuktikan dua urutan transaksi: hash lama ditolak setelah rotasi; reservasi yang commit lebih dulu tercakup saat rotasi berikutnya. Tes audit memverifikasi rollback hash dan revokasi; tes tambahan memverifikasi akun dengan identitas Doran ditolak.
- Smoke HTTP pada `127.0.0.1` melalui `php -S`, dengan database disposable, key ephemeral dan tiga cookie jar, PASS untuk gate default/production/opt-out (404, tanpa row sesi), permintaan tanpa CSRF (419), sandi lama salah (422), rotasi (204), kedua sesi sendiri (401), akun lain (200), login sandi lama (401) dan sandi baru (200), satu event audit, serta route fixture dari local (404). Harness Cloud `scratch/creative-universe-admin-smoke.py`. Uji overlap ORM dan smoke HTTP berurutan memberikan bukti terpisah.

## CU-BE-21 · FND-03 · Lifecycle perangkat dan pemulihan Admin development

- **OPERATIONAL VERIFIED** dalam scope Admin development. Login mengembalikan pilihan empat perangkat akun sendiri, berisi nama dan aktivitas terakhir. Login ulang dengan kredensial dan `replace_device_id` mencabut satu perangkat terpilih serta mengambil slot dalam transaksi yang sama. Tanpa pilihan, semua sesi lama tetap berlaku. Target asing atau yang sudah dicabut ditolak.
- `POST /api/dev/admin/logout-all` memerlukan CSRF dan `confirm: true`. Sesi pelaku dan role Admin dicek ulang dalam transaksi pencabutan dan audit. Sesi akun lain tetap berlaku.
- `php artisan dev:recover-last-admin <id>` tersedia bagi operator dengan akses shell pada SQLite lokal, saat kedua flag Admin/password aktif dan aplikasi sedang tidak dalam mode maintenance. Perintah meminta konfirmasi ID dan dua input sandi tersembunyi. Ia memeriksa bahwa ID adalah satu-satunya Admin lokal aktif dan hanya memiliki identitas development, lalu mengganti hash, mencabut perangkat dan token pada akun itu, serta mencatat audit atomik. Pemulihan produk dan akun Doran tetap mengikuti OD-03/06.
- PASS Pint untuk lima berkas PHP terkait, tes terarah **16 tes / 201 asersi** dan suite penuh **92 tes / 1.283 asersi**, exit 0. Tes perintah mencakup opt-out, pembatalan, konfirmasi berbeda, lebih dari satu Admin, target nonaktif, login ulang, token asing yang tetap ada, dan audit. Smoke HTTP loopback tambahan PASS untuk nama dan keempat slot, penolakan slot kelima, throttle, pilihan asing (404), penggantian dan pencabutan sesi terpilih, konfirmasi logout-all, CSRF (419), serta isolasi akun. Cache rate limit direset di antara dua skenario pada database disposable.
- Berikutnya FND-01/02. Satukan pemilihan login di jalur development terpisah dari fixture, pertahankan port Doran dengan adapter sandbox eksplisit dan gunakan status serta izin terkini untuk onboarding dan Home.

## CU-BE-21 · FND-01 · Pintu masuk terpadu development

- **PARTIAL FND-01.** `POST /api/portal/login` memilih identitas lokal dari username. Akun lokal dengan kredensial salah atau akses dicabut tetap melalui pemeriksaan lokal. Pengguna lain memakai `DoranLoginPort`. Adapter sandbox diikat hanya pada controller Portal development dan menggunakan akun sintetis ber-hash dari `CU_DEVELOPMENT_DORAN_ACCOUNTS`. Subject sandbox diberi namespace tersendiri. Tanpa konfigurasi sandbox, penyedia memberi 503. Tidak ada permintaan eksternal.
- `CU_DEVELOPMENT_PORTAL=true` ditambah gate lokal yang sudah berlaku untuk Admin, SQLite, loopback dan sesi database. `/api/portal/csrf` memulai sesi browser, Home membaca role dari database pada setiap permintaan, dan pemohon Doran memakai sesi terbatas yang terpisah dari fixture. Pencocokan subject dan registry perangkat memakai kembali aturan yang sudah ada.
- PASS tes terarah **11 tes / 123 asersi** dan suite penuh **95 tes / 1.320 asersi**, exit 0. Cakupan meliputi sumber bentrok, perubahan username dengan satu akun, penolakan Home dari sesi terbatas, konfigurasi default, provider tidak tersedia dan respons provider tidak lengkap. Uji socket untuk jalur portal baru digabungkan dengan onboarding. OD-06 tetap terbuka untuk kontrak dan sandbox resmi.

## CU-BE-21 · FND-01/02/03 · Onboarding dan persetujuan sandbox

- **OPERATIONAL VERIFIED** pada Portal development untuk onboarding non-Creative, pengajuan Creative, daftar/detail pemeriksa, approval dan penolakan pertama. Satu role aktif dan satu permohonan mengikuti constraint akun. Pengajuan ulang yang identik membaca hasil tersimpan. Perubahan data saat menunggu ditolak. Pemberian role dan keanggotaan dikomit bersamaan dengan keputusan dan audit. Guard membaca role dan keanggotaan terkini, serta merotasi cookie dan token registry saat sesi terbatas memperoleh akses penuh.
- Admin, Manajer dan SPV dapat memeriksa pengajuan. Hanya Admin dapat mengambil slot Manajer/SPV. Pemeriksaan slot memakai transaksi SQLite yang sama dengan keputusan. Tes membuktikan konflik urutan commit, rollback dan penolakan hierarki. Uji kompetisi slot dengan dua koneksi dan verifikasi engine target masih diperlukan.
- Penolakan pertama menghapus akun, identitas, perangkat, audit terhubung dan pengajuan. Sesi tunggu terkait dapat membaca hasil minimal `rejected` memakai hash token perangkat tanpa ID akun atau isian profil. Prototipe development memakai masa berlaku sesi untuk hasil minimal. Pembacaan status mendukung polling, sementara pengiriman realtime dan kebijakan retensi final tetap terbuka pada OD-05/08/09. Untuk data sandbox, katalog menampilkan divisi yang aktif. Validasi WhatsApp memakai format internasional dan nama yang sudah diisi oleh sandbox harus dikonfirmasi apa adanya hingga kebijakan koreksi disepakati.
- `php artisan migrate --no-interaction` menerapkan migrasi onboarding tambahan ke SQLite development. Suite penuh **98 tes / 1.405 asersi**, exit 0. Smoke HTTP melalui `scratch/cu_portal_onboarding_smoke.py` dengan database disposable dan beberapa cookie jar PASS untuk opt-in, CSRF, login kedua sumber, sesi terbatas, persetujuan, slot penuh, penolakan, pengajuan ulang tanpa data lama dan onboarding non-Creative. `PRAGMA foreign_key_check` bersih.
- Berikutnya FND-03. Lengkapi lifecycle akun dan perpindahan, audit akses, grant HRD, serta permukaan perangkat untuk sesi portal. OD-06 tetap menahan kontrak Doran nyata. G1 masih terbuka.
