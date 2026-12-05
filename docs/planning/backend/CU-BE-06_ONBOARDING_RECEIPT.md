# CU-BE-06: receipt acceptance fixture lokal

Kartu `t_7cfb036c`, board `creative-universe-rebuild`, Default, upaya 1. Working tree rebuild `C:/laragon/www/creative-universe-new`, HEAD `5ed532c4e606a8bd1e9ee92ce92f08fe873d3d09`. Induk `t_9ddcbc51` berstatus `done`. Acuan: Guidebook lokal pada commit `ff29bb1d8f90cd954bc4d67c79c2c7d585333560`, catatan Onboarding dan Persetujuan Creative serta Pengelolaan Akun; traceability FND-02/03, registry BE-P1-07/08 dan receipt CU-BE-05. Tidak memulihkan controller historis yang sudah dihapus dalam baseline rebuild.

## Acceptance yang dijalankan

- Hanya route web dengan opt-in fixture pada environment `testing`. Setup non-Creative melengkapi profil dan memberi Home fixture. Setup Creative membuat satu permohonan pending; pengiriman ulang tidak mengubah pilihan. Sesi pending dapat membaca status sendiri dan logout, tetapi tidak bisa membuka Home, perangkat privat, atau mengambil keputusan.
- Admin fixture dengan sesi perangkat valid dan izin terkini dapat menetapkan empat role Creative Agent. State, role, permohonan dan histori keanggotaan disimpan atomik. Status pemohon terbaca pada permintaan berikutnya dengan sesi yang sama. Keputusan kedua tidak mengubah hasil; tes memaksa kegagalan penyimpanan keanggotaan dan memastikan rollback tidak meninggalkan role.
- Penolakan pertama menghapus akun sintetis, identitas, audit yang terhubung, state dan permohonan. Sesi lama ditolak; login ulang dengan subject sama membuat akun bersih. Tidak ada penanda penolakan yang dipertahankan untuk dibaca setelah penghapusan.
- Resign Creative Agent oleh Admin fixture menutup rentang keanggotaan dan membatalkan akses serta generasi sesi lama. Reaktivasi memilih role Creative Agent secara eksplisit, mempertahankan identitas akun dan membuka rentang baru. Sesi lama tidak hidup kembali.

## Bukti

PHP CLI `C:/laragon/bin/php/php-8.5.7-Win32-vs17-x64/php.exe` 8.5.7, PHPUnit 12.5.47. RED diamati untuk setup, approval, resign, penolakan, dan logout pending sebelum implementasi masing-masing. GREEN: `FixtureOnboardingTest` 6 tes / 82 asersi; suite backend 36 tes / 310 asersi; Pint pada lima berkas PHP dan `git diff --check` lulus. Tes memakai SQLite in-memory dan fixture disposable yang sudah ada pada suite induk. Replay diverifikasi secara serial; tidak mengklaim tes overlap dua koneksi untuk keputusan Creative. Tidak ada migrasi pada DB development.

## Batas keputusan

PASS untuk fixture lokal, bukan G1 atau penerimaan produksi. OD-03/04/05 tetap berlaku. Pemilik: IT Security dan pemilik aplikasi untuk eskalasi dan aturan sesi; Product Owner, Admin aplikasi dan pimpinan Creative untuk hierarki, slot Manajer/SPV serta lifecycle lain; Product Owner dan Admin/IT Security untuk hasil penolakan pascapenghapusan, retensi dan validasi profil. Tidak ada keputusan, izin, role pimpinan, suspend, perpindahan lintas divisi, notifikasi, frontend polling atau akses produksi yang baru diaktifkan. Alias role `member`, katalog/sintaks kontak sintetis, dan Home fixture bukan kontrak produksi. CU-BE-06G tetap menjadi gate penerimaan G1.
