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

## CU-BE-21 · FND-03 · Penangguhan, resign, reaktivasi, divisi dan Assessment HRD

- **OPERATIONAL VERIFIED** pada Portal development untuk penangguhan dan pembukaan manual, jadwal akhir pukul 08.00 WIB, resign dan reaktivasi, perpindahan divisi, serta izin Assessment HRD. Sesi cabut berlaku pada permintaan berikutnya. Login yang sudah memverifikasi identitas saja dapat menerima alasan penangguhan. Audit status kedaluwarsa dicatat satu kali saat status pertama dibaca setelah waktu efektif, termasuk waktu efektif dan waktu pencatatan.
- Hierarki pengelolaan target dan kewenangan penetapan role diperiksa terpisah. Satu slot pimpinan tetap terikat pada role yang masih tersimpan sebagai pendekatan konservatif development sampai OD-04 menyetujui mekanisme alih/lepas slot. Resign menutup periode aktif dan mempertahankan ID. Reaktivasi memilih divisi dan role, membuka periode baru jika Creative, dan mengharuskan login baru. Akses setelah pindah mengikuti role terbaru pada sesi yang masih sah. Audit mencatat aktor, target, role dan divisi lama/baru. Role Creative mengakhiri izin HRD aktif, tanpa mengubah riwayat grant. Grant HRD hanya dapat diberikan Admin lokal kepada role User dan tidak memberikan akses modul lain.
- Pengujian menemukan rotasi browser bisa ikut rollback jika aksi domain ditolak. Rotasi sekarang selesai terlebih dahulu, kemudian sesi dan hak diperiksa ulang pada transaksi setiap aksi tulis. Uji hierarki memverifikasi bahwa penolakan aksi tidak merusak sesi yang baru dipromosikan.
- PASS Pint sembilan berkas lifecycle dan suite penuh **101 tes / 1.506 asersi**, exit 0. Smoke HTTP onboarding sebelumnya tetap lulus. Migrasi lifecycle diterapkan ke SQLite development. Tes lifecycle mencakup batas 08.00 WIB, privasi alasan, penolakan hierarki, sesi usang, histori periode lama dan baru, perpindahan tanpa permohonan kedua dan grant HRD idempoten.
- Instruksi sinkronisasi terbaru meminta fast-forward ke `main` setelah verifikasi. `git fetch origin main` berhasil. Push lima commit terverifikasi sampai `2419783` gagal karena autentikasi HTTPS. Percobaan ulang setelah koneksi GitHub disambungkan kembali juga ditolak GitHub dengan `Invalid username or token`. Commit tetap tersedia di branch lokal.

## Integrasi · Skema MySQL development

- **OPERATIONAL VERIFIED** untuk migrasi pada MySQL 8.4.13 terisolasi. Baseline MySQL berhenti pada guard SQLite untuk skema identitas. Setelah penyesuaian identitas dan registry perangkat, MySQL menemukan default JSON Assessment yang tidak didukung. Versi MySQL memakai CHECK yang diberlakukan, kolasi biner untuk identitas/slot dan `JSON_OBJECT()` untuk default Assessment. Guard migrasi yang menolak penghapusan kredensial lama pada tabel akun berisi data tetap berlaku.
- Pulih dari keterbatasan disk VFS dengan menjalankan MySQL resmi melalui Unix socket privat di direktori tugas dan PHP 8.5 dengan PDO MySQL. `php artisan migrate`, 24 rollback dan pengulangan migrasi lulus pada skema disposable yang mencakup migrasi preferensi. Harness `scratch/cu-verify-mysql.php` lulus sebelum dan sesudah rollback untuk FK, identitas peka huruf besar-kecil, credential CHECK, slot pecahan/di luar batas, token ganda, slot aktif ganda, beberapa slot dicabut, dan default JSON. Dua PDO MySQL berebut slot sama menghasilkan satu row yang tersimpan. Suite SQLite pada perubahan yang sama lulus 102 tes / 1.550 asersi. SQLite development memiliki 24 migrasi dan foreign key check bersih.
- Bukti MySQL ini mencakup skema dan constraint. Jalur Portal development masih memakai SQLite dan guard loopback. Uji transaksi domain di engine target, versi hosting, staging, restore, Doran resmi serta Pusher masih terbuka pada G8. `composer audit --locked --no-interaction` tidak menemukan advisory pada saat diperiksa.
- Login perangkat GitHub yang disetujui pengguna memulihkan akses tulis. Enam commit awal dikirim fast-forward dan HEAD remote `main` diverifikasi di `c2177821111b6497a8005d44fbec1d3b3de95741`.

## Main App · MAIN-01 dan FND-03 · Akun dan preferensi Portal development

- **OPERATIONAL VERIFIED** untuk profil privat sendiri, edit nama User atau WhatsApp anggota Creative sesuai role, pilihan tema per akun, daftar/pencabutan perangkat sendiri, logout semua dengan konfirmasi, dan histori login sendiri. Pintu Home menautkan halaman akun yang memakai pemeriksaan sesi dan izin yang sama. Sesi pemohon yang belum selesai onboarding tetap terbatas. Bahasa Indonesia dan tema Auto dipakai sebagai nilai awal development sesuai rancangan pengaturan pengguna.
- Tes mencakup preferensi persisten lintas perangkat, preservasi ketika input tidak valid, atribut identitas baca saja, pemisahan akun, penolakan perubahan dari perangkat usang dan efek logout-all. Pint berkas terkait lulus, suite penuh **102 tes / 1.550 asersi**, exit 0. Migrasi SQLite development dan fresh/rollback/apply MySQL mencakup preferensi. Commit MySQL `5a62829` telah diverifikasi di `main`.
- Berikutnya MAIN-03. Pindahkan jalur tiket login yang kontraknya sudah eksplisit ke penyimpanan dan izin Portal development, lalu lanjutkan komunikasi bersama. Foto privat operasional, katalog modul, dashboard lengkap, dan layanan tiket biasa belum tercakup pada slice akun ini.

## Main App · MAIN-03 · Tiket kendala login Portal development

- **OPERATIONAL VERIFIED** untuk pengajuan submit-only tanpa sesi portal, antrean Admin, detail terbatas, satu penanggung jawab, pengalihan, tindak lanjut manual dan pembukaan ulang. Pengajuan mempertahankan satu referensi per UUID, tanpa penautan akun dari email atau WhatsApp dan tanpa membuat percakapan. Pembatas pengajuan dan pembatas login memakai key yang terpisah. Data tiket operasional disimpan di luar tabel fixture.
- Admin dapat menangani atau menunjuk Manajer/SPV yang masih berwenang. Pimpinan hanya membaca tiket yang sedang ditugaskan kepadanya, dan petugas lama kehilangan akses detail setelah pengalihan. Status, penanggung jawab, kanal tindak lanjut, alasan dan histori disimpan secara atomik dan diperiksa saat retry. Tindak lanjut melalui email dan WhatsApp dilakukan manual sesuai Guidebook.
- PASS tes terarah **11 tes / 381 asersi** dan suite penuh **103 tes / 1.603 asersi**, exit 0. Tes memaksa kegagalan insert histori dan membuktikan pengalihan rollback. Smoke HTTP PASS untuk CSRF anonim, deduplikasi, penolakan baca publik dan pencabutan akses detail setelah perpindahan. Migrasi tiket lulus pada SQLite development dan MySQL 8.4.13 disposable. Commit akun `ce8570d` terverifikasi di `main` sebelum perubahan ini.
- Berikutnya MAIN-02. Persistensi inbox dan peristiwa lintas modul dapat menggunakan keputusan onboarding serta penugasan tiket sebagai sumber. Tiket biasa, lampiran privat, komunikasi realtime eksternal dan retensi operasional masih terbuka.

## Main App · MAIN-02 · Inbox dan peristiwa persisten Portal development

- **OPERATIONAL VERIFIED** untuk inbox berhalaman, hitungan belum dibaca, filter, tandai satu/semua dan pembukaan tujuan. Event unik disimpan dengan status terpisah per penerima. Pengajuan Creative menargetkan Manajer/SPV aktif, persetujuan menargetkan pemohon, dan penugasan/pengalihan tiket login menargetkan petugas yang ditunjuk. Tautan tiket memakai pemeriksaan akses yang sama dengan API tiket, sehingga pengalihan mencabut akses dari notifikasi lama. Proyeksi inbox hanya mengirim jenis dan waktu, tanpa isi laporan atau kontak.
- Pint sembilan berkas lulus. Tes terarah **9 tes / 333 asersi**, suite penuh **104 tes / 1.653 asersi**, exit 0. Migrasi notifikasi lulus pada MySQL 8.4.13 disposable. Commit tiket `3197fe3` terverifikasi di `main` sebelum perubahan ini.
- Penyiaran privat, retry di transport, chat langsung dan event modul bisnis belum tercakup. Berikutnya kanal privat dan antrean pengiriman yang dapat diuji tanpa Pusher eksternal, lalu kontrak percakapan.

## Main App · MAIN-02 · Kanal privat dan pemulihan sinyal notifikasi

- **OPERATIONAL VERIFIED** untuk tanda tangan SDK Pusher pada kanal penerima sendiri dan antrean sinyal lokal. Pembuatan event, penerima dan pekerjaan pengiriman memakai satu transaksi. Pekerjaan lama yang belum dibaca dimigrasikan ke antrean. Worker mengambil lease yang dapat dipulihkan, mengirim ID notifikasi saja, dan mengulang kegagalan terjadwal sampai empat percobaan development. Retry memakai ID yang sama dan tidak menambahkan event/inbox kedua. Aksi sumber tetap tersimpan jika transport gagal.
- `portal:deliver-notification-signals` terdaftar pada scheduler. Transport hanya aktif pada Portal development yang sudah opt-in dan dikonfigurasi memakai Pusher TLS. Tes memakai SDK untuk menghasilkan tanda tangan tanpa jaringan dan transport simulasi untuk kegagalan, jeda retry, lease usang, serta sukses berikutnya. Tes juga menolak subscriber tanpa sesi atau akun kanal yang berbeda.
- PASS tes terarah **10 tes / 363 asersi**, suite penuh **105 tes / 1.683 asersi**, exit 0. Pint dan `schedule:list` lulus. Migrasi inbox dan antrean diterapkan pada SQLite development, serta diuji pada MySQL 8.4.13 disposable. Inbox `093cbad` terverifikasi di `main` sebelum perubahan ini. Pusher sandbox eksternal, scheduler hosting dan petugas insiden produksi masih perlu verifikasi OD-07/09.
- Berikutnya percakapan langsung teks dan aturan peserta. Bukti lampiran, grup domain dan retensi memerlukan slice terpisah sesuai OD-08/09.

## Main App · MAIN-02 · Percakapan langsung teks

- **OPERATIONAL VERIFIED** untuk pencarian akun tujuan, satu thread per pasangan yang sah, histori/cursor, pengiriman idempoten, posisi baca yang tidak mundur, arsip dan mute per peserta. User non-Creative hanya membalas thread yang sudah dibuka. Perubahan role dapat menjadikan thread baca-saja langsung, sedangkan anggota thread yang masih aktif dapat membaca histori. Pesan baru membuka kembali arsip. Mode senyap menahan sinyal pesan baru dan tetap menyimpan notifikasi. Tautan dari notifikasi langsung memeriksa keanggotaan lagi.
- PASS Pint delapan berkas, tes terarah **14 tes / 467 asersi** dan suite penuh **106 tes / 1.735 asersi**, exit 0. Migrasi percakapan diterapkan pada SQLite development dan MySQL 8.4.13 disposable. Kanal/retry `71f4147` telah terverifikasi di `main` sebelum perubahan ini. Tes mendemonstrasikan pembuatan ulang satu thread secara serial, bukan request paralel MySQL.
- Lampiran privat, percakapan tiket biasa, grup pekerjaan, dan kebijakan retensi masih terbuka. Kontrak teks, peserta dan inbox tersedia untuk integrasi berikutnya. P2 belum memenuhi seluruh G2.

## ODCS Design · DES-01 · Draft tersimpan dan titik lanjut

- **OPERATIONAL VERIFIED** untuk membuat, membaca dan mengubah draft Design milik Pengorder pada Portal development. Draft boleh belum lengkap, pulih setelah login ulang, memakai key pembuatan idempoten, serta memakai revision saat pengeditan untuk menolak penimpaan dari perangkat lain. Pemulihan menampilkan apakah kategori masih menunggu katalog, dan apakah Designer masih aktif untuk ditinjau. Brief dan pilihan tetap tersimpan. Draft tidak mengalokasikan kapasitas, membuat task atau membuka grup.
- PASS Pint delapan berkas, tes terarah **19 tes / 605 asersi** dan suite penuh **107 tes / 1.769 asersi**, exit 0. Migrasi draft lulus pada SQLite development dan MySQL 8.4.13 disposable. Chat langsung `ee641f4` terverifikasi di `main` sebelum perubahan ini.
- **Posisi jeda.** Lanjutkan DES-01/02 dari estimasi dan kalender kerja yang eksplisit pada PRD, termasuk 7 jam Senin–Jumat, 5 jam Sabtu, nol pada hari libur, serta brief pending dan revalidasi pada ACC. Pakai konfigurasi sintetis untuk menguji aturan. Aktivasi kategori produksi, SLA per kategori, spesialisasi dan kalender libur resmi bergantung pada OD-10. Setelahnya lanjutkan DES-03–06 dan slice independen lain.

| Fase | Status saat jeda | Pekerjaan terbuka |
| --- | --- | --- |
| Fondasi Portal | Parsial, slice development terverifikasi | Doran resmi, kebijakan rilis sesi dan hasil penolakan, pemindahan slot pimpinan, acceptance G1 lintas engine dan provider. |
| Main App | Parsial, slice akun, tiket login, inbox, chat teks dan retry terverifikasi | Tiket biasa, grup, lampiran privat, dashboard, retensi dan Pusher sandbox nyata. G2 terbuka. |
| ODCS Design | Parsial, draft terverifikasi | Estimasi, ACC, timer dan workflow produksi, file dan artefak, urgent/reassign, tugas eksternal dan Big Project. |
| ODCS Video dan Foto | Fixture | Agenda dan produksi operasional, otoritas PIC, penyimpanan hasil dan aturan kuota OD-11. |
| Creative Space | Fixture | Direktori operasional dapat berjalan independen setelah P1. Rubrik, presensi dan bukti Assessment bergantung pada OD-12 dan sumber ODCS. |
| Retail Store | Fixture | Lifecycle KV dan branding operasional, master cabang dan aturan pelaporan OD-13. |
| Form | Fixture | Otorisasi, respons publik, edit dan dukungan operasional sesuai OD-14. |
| Integrasi | Parsial, skema MySQL dan regresi lokal terverifikasi | Transaksi domain MySQL, staging, provider nyata, backup/restore, dan penerimaan G1–G8. |
