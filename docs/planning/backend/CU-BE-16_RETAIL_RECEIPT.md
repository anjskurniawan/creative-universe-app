# CU-BE-16 | Receipt acceptance Retail fixture

Kartu `t_dcf0163c`, board `creative-universe-rebuild`, Default, upaya serial 1 (run #18). Induk CU-BE-08 `t_39533593` terverifikasi `done` (42 tes / 437 asersi pada receipt induk). Baseline lokal `5ed532c4e606a8bd1e9ee92ce92f08fe873d3d09`. Acuan: Guidebook lokal `ff29bb1d8f90cd954bc4d67c79c2c7d585333560`, PRD RTL-01 sampai RTL-04, dokumen Retail Store, `CU-BE-02_TRACEABILITY.md`, Master Plan RTL-A/B dan OD-13.

Run #14 meninggalkan slice yang belum terintegrasi. Tes dan implementasi Retail diambil dari slice itu; `routes/web.php` hanya ditambah satu require tanpa menimpa route Photo dan Creative Space yang baru ada di checkout. Receipt sebelumnya tidak dipakai sebagai bukti hasil checkout ini.

- RTL-01: vendor Fushion/Mireco dan Designer aktif wajib, PIC vendor opsional; pembuatan tugas mendukung retry. CC hanya baca dan akses file dicabut bersama akses tugas. Pencocokan otomatis hanya identitas nama/lokasi ternormalisasi, bukan kandidat ambigu. File berupa teks sintetis.
- RTL-02: Leader fixture mencatat ACC CEO eksternal atas versi yang sesuai, koreksi, pembatalan dan waktu pengiriman aktual. Versi pengganti harus disetujui sebelum pengiriman dapat dicatat. Tidak ada pengiriman email otomatis.
- RTL-03: ID toko stabil, agenda dapat dijadwal ulang dengan cek revisi dan histori; progres dari tahap wajib yang berlaku. Jadwal pembukaan tidak mengubah deadline KV. Detail toko hanya menampilkan tugas yang boleh dibaca.
- RTL-04: periode eksplisit, deadline terbaru, histori perubahan, pemisahan terlambat terkirim/terbuka dan pembatalan. Izin laporan terpisah dari akses Branding dan CC.

## Pemeriksaan lokal

PHP `C:/laragon/bin/php/php-8.5.7-Win32-vs17-x64/php.exe`, PHPUnit 12.5.47 dan SQLite `:memory:` dari `backend/phpunit.xml`. RED sebelum route dipasang: 5 tes gagal dengan 404. GREEN: `vendor/bin/phpunit --do-not-cache-result --filter FixtureRetailTest` 5 tes / 81 asersi; suite penuh 69 tes / 1.014 asersi. Pint scope Retail dan `routes/web.php` lulus; `git diff --check` bersih.

PASS acceptance lokal, bukan penerimaan produksi. API Retail fail closed di luar testing atau tanpa SQLite in-memory dan policy fixture eksplisit. OD-13 tetap milik Manajer Creative Production dan pemilik data Retail: sumber kode cabang resmi, keputusan pencocokan ambigu, pemetaan peran/otoritas produksi, penerima event, periode pembanding dan ambang perhatian. Tidak mengaktifkan integrasi/pemberitahuan riil, tidak menjalankan migrasi development, dan tidak menyentuh backup, MySQL target, staging atau produksi.
