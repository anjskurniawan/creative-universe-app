# CU-FE-07 | Catatan review

Offline, data sintetis, kontrol dan pilihan tidak menyimpan atau memproses. Selector frame adalah alat review, bukan penggantian role produk. Link antarmodul berupa placeholder untuk FE-17; tidak ada salinan detail ODCS, Help, atau Assessment. Tidak ada jaringan, backend, autentikasi, perhitungan atau sinkronisasi.

## Matriks varian / role

- Dashboard dan keputusan: Manajer lintas Creative; SPV fokus Design. Antrean onboarding dan tiket mengikuti hak khusus, tidak dibatasi hanya pekerjaan Design. Dashboard SPV memisahkan supervisi dan tugas sendiri.
- Persetujuan: Admin, Manajer, SPV meninjau empat Creative Agent; hanya Admin melihat penetapan Manajer/SPV. Slot penuh dan slot tersedia dicontohkan pada Admin. Antrean sama; detail menunggu, konfirmasi terima/tolak, dan sudah diputus tersedia.
- Tim: Manajer lintas Creative; SPV fokus Designer. Rekam anggota, histori keanggotaan, sumber tidak tersedia, aksi sesuai hierarki, larangan target diri sendiri, dan perpindahan User aktif ke Creative melalui pemeriksa berwenang digambarkan.
- Pengaturan libur, SLA dan kuota revisi minor: Manajer/SPV. Spesialisasi: contoh kategori Design, cakupan SPV Design dan Manajer lintas Creative sesuai izin.

## State dan batas

Tercakup: menunggu, antrean kosong, slot penuh/tersedia, role belum dipilih, konfirmasi, sudah diputus, aktivitas belum tersedia, target sendiri ditolak sebagai teks, dan contoh aksi mock. Tidak ada uji hierarki riil, penyimpanan, perhitungan, data live atau kesetaraan akses. Data periode nol dan gagal hanya disebut sebagai perbedaan semantik, belum memiliki frame khusus. State gagal simpan, data stale, dan hasil hak akses berubah belum digambar terpisah.

## Verifikasi

Edge headless melalui file://: 18 frame, 8 route, 108 pemeriksaan pada 320, 390, 759, 761, 1440, dan 1920 px lulus verifier tanpa request eksternal. Screenshot dan hasil ada di preview-check. Pemeriksaan tambahan seluruh frame pada 699, 700, 701, 849, 850, dan 851 px lulus tanpa overflow; drawer SPV pada 320 px dibuka dan ditutup dengan Escape. Ini bukan pengujian perangkat fisik atau teknologi bantu.

## Keputusan terbuka

Urutan panel dan detail isi metrik belum final. Aturan rinci pengelolaan spesialisasi lintas kategori, dampak per target dan histori anggota keluar perlu keputusan pemilik proses. Tidak mensyaratkan alasan penolakan. Placeholder antarmodul perlu ditautkan oleh FE-17 ketika layar pemilik tersedia. Belum diuji perangkat fisik atau teknologi bantu.
