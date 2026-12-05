# CU-BE-09 | Receipt acceptance lokal bantuan, tiket dan operasi

Kartu `t_12ec8da2`, board `creative-universe-rebuild`, Default, upaya 1/run 9. Induk `t_39533593` terbaca `done`, receipt CU-BE-08 (42 tes / 437 asersi). Working tree rebuild lokal `C:/laragon/www/creative-universe-new`, HEAD `5ed532c4e606a8bd1e9ee92ce92f08fe873d3d09`. Tidak ditemukan run sebelumnya atau implementasi khusus kartu pada working tree awal. File tiket dan operasi historis yang telah dihapus tidak dipulihkan.

Acuan: Guidebook lokal `ff29bb1d8f90cd954bc4d67c79c2c7d585333560`, PRD MAIN-03, Help and Support, Dashboard Admin dan Operasional, katalog `support_tickets`, traceability CU-BE-02 dan receipt CU-BE-08. Blueprint dibedakan dari riwayat implementasi lama.

## Acceptance fixture lokal

- Panduan topik bisa dicari; tautan Home dan detail tetap memakai principal portal. Seluruh route baru di belakang gate fixture `testing` dan opt-in eksplisit.
- Tiket biasa bersifat idempoten per pelapor dan UUID. Klaim selain oleh pelapor menang sekali, dalam transaksi yang sama dengan chat privat dan histori. Bukti overlap dua koneksi SQLite pada file disposable: penulis kedua tertahan saat transaksi pertama masih terbuka, lalu mendapat 409 setelah commit. Tepat satu chat dan satu event klaim tersimpan. Kegagalan insert chat melalui trigger sintetis membatalkan klaim dan event. Status `open`, `in_progress`, `waiting_for_information`, `resolved` tercatat; ulang penyelesaian identik tidak menambah event. Chat selesai baca-saja; peserta luar dan petugas yang kehilangan role ditolak saat membuka chat.
- Tiket login menerima pengajuan JSON tanpa sesi, dengan throttle fixture, validasi allowlist, serta respons referensi dan konfirmasi saja. Tidak ada baca publik, relasi akun, atau chat. Retry identik mengembalikan referensi yang sama; payload berbeda dengan UUID sama mendapat 409. Kontak tidak tampil di daftar antrean Admin dan hanya dapat dibaca dari detail Admin berizin; kecocokan email dengan akun sintetis tidak membuat tiket muncul di Tiket Saya.
- Overview operasi dan audit tiket bersifat baca-saja untuk Admin aktif. Audit memuat status, pelaku, target dan waktu tanpa isi laporan, catatan, atau kontak. Database menampilkan ketersediaan baca saat ini; sumber lain belum diperiksa, bukan dinyatakan sehat. Tidak ada route eksekusi maintenance/reset atau perubahan data operasi.

## Bukti dan batas

- PHP `C:/laragon/bin/php/php-8.5.7-Win32-vs17-x64/php.exe`, PHPUnit 12.5.47. Target 4 tes / 114 asersi; backend penuh 46 tes / 551 asersi. SQLite `:memory:` plus tes overlap file scratch disposable dengan dua PDO, path sama dan FK aktif. Pint untuk 10 file PHP lulus. RED teramati untuk route biasa, pengajuan login, operasi, pemeriksaan role chat, dan penolakan submit tanpa ekspektasi JSON.
- Lulus untuk scope kartu lokal, bukan penerimaan MAIN-03 penuh, G2 atau produksi. Matriks Manajer/SPV belum tersedia pada principal fixture. Tidak ada handoff/reopen, lampiran pengajuan awal, konteks objek, notifikasi status tiket atau follow-up ke kontak riil. Kebijakan akses, retensi/cleanup, health checks eksternal, pemulihan dan operasi destruktif tidak diaktifkan. OD-07/08/09 mengikuti IT/infrastruktur, IT Security/privasi, Operations dan Product Owner/Admin Helpdesk/pimpinan Creative sesuai registry.
- Tidak ada perubahan SQLite development, data nyata, backup, MySQL target, staging atau produksi; tidak ada Git sync/commit, worker tambahan atau pengiriman Telegram.
