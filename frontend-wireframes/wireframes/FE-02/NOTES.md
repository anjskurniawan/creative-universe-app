# CU-FE-02 | Catatan review

Wireframe offline, data sintetis dan kontrol mock. Selector dan tautan antarkondisi adalah alat review, bukan alur otomatis. Area input sengaja tidak dapat diedit agar tidak meminta atau menyimpan kredensial. Tidak ada backend, autentikasi, jaringan, atau persistence.

## Matriks persona / state

- Guest: root langsung login, /login alias; identitas dan kata sandi, validasi kosong, memproses, kredensial ditolak, gangguan layanan dan batas percobaan.
- Akun terverifikasi contoh: perangkat kelima, pilih, konfirmasi atau batal, daftar berubah/tidak tersedia; akses ditangguhkan dan dibatasi/resign.
- Pengguna baru: nama belum tersedia, profil dan konfirmasi divisi, validasi dan gagal; non-Creative ke Home User, Creative menunggu, diterima atau ditolak. Form terbatas tanpa shell privat.
- Guest tanpa sesi: form laporan, validasi dan gagal, konfirmasi nomor referensi tanpa pelacak publik.

## Keputusan terbuka dan batas

Alasan dan tanggal akhir penangguhan hanya contoh setelah verifikasi, bukan kebijakan akses. Validasi rinci kontak, format nomor referensi, dan isi pesan final belum ditetapkan. Keputusan penolakan tidak menjanjikan alasan. Tujuan Home diarahkan ke frame FE-01 yang tersedia; transisi login dan submit tidak berjalan. Tidak ada sidebar privat pada layar tanpa sesi, sehingga drawer tidak relevan. Selector adalah navigasi review di luar produk. Verifier Edge headless lulus untuk 26 frame pada 320, 390, 759, 761, 1440 dan 1920 px, tanpa request eksternal; screenshot dan hasil berada di preview-check. Pemeriksaan browser tambahan pada 599, 600 dan 601 px untuk seluruh frame tidak menemukan overflow horizontal. Belum diuji pada perangkat fisik atau teknologi bantu.
