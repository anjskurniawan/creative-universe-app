# CU-FE-05 | Catatan review

Wireframe offline, seluruh data sintetis. Selector adalah navigasi review, bukan pergantian izin. Tombol dan isian hanya ilustrasi tanpa penyimpanan, pengiriman atau validasi riil. Tautan FE-02 dan FE-04 menuju frame kartu pemilik.

## Matriks role / varian

| Role | Varian dan cakupan |
| --- | --- |
| Pelapor | Panduan; tiket sendiri aktif, selesai dan pencarian kosong; buat dan contoh validasi; detail masuk, diproses, menunggu, sudah dibalas dan selesai. |
| Admin, Manajer, SPV | Antrean tiket biasa bersama, penugasan sendiri dan arsip sesuai cakupan; detail masuk, konflik, menunggu, pengalihan dan hasil. |
| Admin | Antrean login baru, detail kontak berizin, penetapan penerima, pembukaan ulang. |
| Manajer / SPV yang ditunjuk | Login dialihkan pada penugasan saya dan detail kontak, pencatatan tindak lanjut manual. Login baru tidak muncul di antrean mereka. |

## State dan batas

Masuk, Diproses, Menunggu Informasi (menunggu dan dibalas), Selesai, permintaan informasi, lanjut, alih, buka ulang, validasi, gagal kirim, hasil kosong dan konflik pengambilan digambarkan sebagai contoh. Thread tiket biasa adalah tujuan FE-04, bukan chat kedua. Login tanpa sesi adalah FE-02; tidak otomatis tertaut ke Tiket Saya dan tidak membuat chat. Konteks, bukti, kontak dan catatan internal hanya dicontohkan di detail berizin.

Keputusan terbuka: cakupan izin rinci antar petugas, daftar fitur/panduan, tipe bukti dan rincian UI pengalihan perlu konfirmasi. Form, kesalahan layanan, pemeriksaan izin, notifikasi, concurrency dan recovery tidak dieksekusi. Tidak ada pengujian perangkat fisik atau teknologi bantu. Hasil verifikasi viewport dan bukti ada di preview-check bila verifier berhasil.
