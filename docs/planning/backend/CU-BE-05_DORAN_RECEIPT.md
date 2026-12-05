# CU-BE-05: receipt port dan adapter Doran sintetis

Kartu `t_9ddcbc51`, board `creative-universe-rebuild`, Default, upaya 1. Baseline rebuild lokal `C:/laragon/www/creative-universe-new`, HEAD `5ed532c4e606a8bd1e9ee92ce92f08fe873d3d09`; induk CU-BE-04 `t_72e64c81` dibaca ulang dan berstatus `done`. Acuan: paket Guidebook lokal berlabel revisi `ff29bb1d8f90cd954bc4d67c79c2c7d585333560` (Autentikasi dan Sesi, Pengelolaan Akun, Skenario Uji Akun dan Akses), traceability FND-01, receipt CU-BE-03/04 dan registry BE-P1-06. Paket dokumen lokal bukan checkout Git; tidak ada sinkronisasi aplikasi. Penghapusan controller/tes Doran historis relatif HEAD sudah ada sebelum slice ini dan tidak dipulihkan.

## Perilaku terverifikasi

- Port hanya mengembalikan hasil verifikasi internal; adapter sintetis tidak melakukan I/O jaringan. Route web `POST /api/auth/doran/login` hanya tersedia dengan `testing` dan opt-in fixture. Route login lokal induk tidak diubah. Pemilihan provider otomatis satu form bukan cakupan kartu ini.
- Pasangan `(doran, subject)` mencocokkan ID akun yang sama ketika username berubah. Username, email, atau subject serupa dari provider berbeda tidak menggabungkan akun. Email fixture valid yang bentrok tidak menimpa email tersimpan. Pembuatan akun, identitas dan audit sukses atomik. Password tidak disimpan; audit hanya merekam provider, kode, waktu dan ID akun jika diketahui.
- Verifikasi sukses hanya meregenerasi sesi dan menaruh ID calon pengguna, bukan mengautentikasi guard `web`, memberi role, atau mengambil slot perangkat. Belum ada consumer untuk marker tersebut atau akses onboarding operasional. Respons tanpa subject 502, penolakan 401, simulasi gangguan 503. Percobaan dengan kredensial Admin lokal yang valid tetap gagal di jalur Doran, tanpa fallback.
- Dua PDO pada SQLite file disposable yang sama, dengan foreign key aktif: penulis kedua menerima 503 `doran_identity_busy` ketika penulis pertama belum commit. Setelah commit, retry memakai ID sama dan tersisa tepat satu akun/identitas. Ini uji overlap deterministik, bukan load test atau bukti MySQL.

## Bukti eksekusi

PHP CLI `C:/laragon/bin/php/php-8.5.7-Win32-vs17-x64/php.exe` 8.5.7, PHPUnit 12.5.47. RED: empat skenario HTTP gagal karena route belum terdaftar; contention kemudian memperlihatkan SQLite busy yang masih bocor sebagai HTTP 500. GREEN: suite fixture Doran 6 tes / 49 asersi; suite backend penuh 30 tes / 228 asersi, exit 0. Pint pada enam berkas PHP slice lulus. Diff tracked dan whitespace berkas baru diperiksa. Basis tes SQLite in-memory, ditambah satu file disposable di scratch yang dibersihkan; tidak ada migrasi DB development.

PASS untuk acceptance fixture lokal CU-BE-05. OD-05 tetap berlaku pada penautan/kebijakan kontak riil (Product Owner + Admin/IT Security); OD-06 tetap berlaku untuk adapter dan kontrak Doran resmi (IT pemilik API Doran + IT Security). Tidak ada kredensial/PII nyata, akses Doran riil, backup, MySQL target, staging atau produksi yang digunakan atau diterima.
