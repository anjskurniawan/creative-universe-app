# CU-BE-17: acceptance fixture Form

Kartu `t_ae42dcd3`, board `creative-universe-rebuild`, run serial Default #19. Checkout `C:/laragon/www/creative-universe-new`, baseline HEAD `5ed532c4e606a8bd1e9ee92ce92f08fe873d3d09`; induk CU-BE-04 `t_72e64c81` sudah `done`. Dibandingkan dengan traceability dan receipt induk. PRD FRM-01 sampai FRM-04, empat catatan Form, dan Tabel Form dibaca dari objek lokal Guidebook pada pin `ff29bb1d8f90cd954bc4d67c79c2c7d585333560`. Tidak perlu mengambil dokumen dari jaringan.

## Integrasi dan batas lokal

- Audit artefak `t_ae42dcd3-p428z5ql`: hasil run sebelumnya belum terintegrasi; patch lama hanya menambah include Form. Route aktif sudah berubah sejak salinan itu. Impor hanya lima file Form baru, lalu tambahkan include pada route aktif tanpa mengganti atau menggeser route sebelumnya, termasuk Retail.
- Draft dan preview berizin; preview memvalidasi tipe, jawaban wajib dan cabang maju tanpa membuat respons. Publish membuat snapshot baru; edit draft tidak menimpa versi terbit. Close menolak isian; respons lama tetap mengacu pada definisi asal dengan FK gabungan.
- SQLite menegakkan satu respons per Form per akun lintas versi. Retry oleh akun pada versi respons yang sama mengembalikan ID dan versi yang tersimpan tanpa menulis ulang jawaban; versi berbeda menghasilkan 409. Edit memakai akun pemilik dan skema versi asal. Tidak ada klaim race multi-koneksi khusus Form.
- Izin draft, publikasi, baca, dan ekspor dipisah dari hak mengisi. Daftar dan CSV bisa difilter versi. ID akun internal tidak diproyeksikan; jawaban CSV tetap dalam satu sel JSON. Katalog logis bukan skema fisik fixture. Filter tanggal, histori waktu/aktor, konflik editor dan metadata penerbitan lengkap belum diklaim.
- Fail closed kecuali `testing` dengan opt-in fixture portal dan Form serta SQLite `:memory:`. Grant akun sintetis bukan matriks role produk. Mode tanpa login, tautan edit, retensi, unggahan dan notifikasi tidak diaktifkan. Persetujuan OD-14 tetap milik Product Owner dan pemilik data Form/IT Security. Tidak ada klaim acceptance produksi, MySQL, staging, atau FRM-A/B penuh.

## Bukti run serial pada checkout target

PHP `C:/laragon/bin/php/php-8.5.7-Win32-vs17-x64/php.exe` 8.5.7, PHPUnit 12.5.47. Dari `backend`, `APP_ENV=testing`, `LOG_CHANNEL=null`, `APP_KEY` dummy; `phpunit.xml` memaksa SQLite in-memory. Suite contention baseline menggunakan file SQLite disposable di scratch. DB development tidak dimigrasikan.

- RED integrasi: 8 kegagalan akibat route belum ada (404); GREEN setelah integrasi: 8 tes, 82 asersi.
- RED audit Guidebook: dua kegagalan pada konfirmasi retry dan kebocoran kolom identitas internal; GREEN `vendor/phpunit/phpunit/phpunit --do-not-cache-result --filter FixtureFormTest`: 8 tes, 86 asersi.
- Suite penuh `vendor/phpunit/phpunit/phpunit --do-not-cache-result`: 77 tes, 1.100 asersi, exit 0.
- Pint `--test` pada enam file PHP slice: PASS. Diff route dan perubahan controller/test ditinjau; `git diff --check` bersih.

Verdict: PASS acceptance lokal kartu. Tidak ada perubahan Git remote, commit, pengiriman Telegram atau eksekusi kartu berikutnya.
