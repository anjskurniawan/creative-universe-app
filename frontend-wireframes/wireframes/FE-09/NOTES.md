# CU-FE-09 | Catatan review

Wireframe offline dengan data sintetis. Pemilih frame dan tautan hash adalah navigasi review, bukan pergantian role atau router produk. Tombol, form, timer, rating dan filter adalah mock tanpa aksi, penyimpanan atau perhitungan.

## Matriks varian / role

| Persona / relasi | Frame dan fokus |
| --- | --- |
| Designer ditugaskan | Workspace, antrean Q1–Q4, pemeriksaan brief, pengerjaan, output, revisi, audit dan aksi. |
| Designer bukan pelaksana | Batas aksi pelaksana, dengan asumsi hanya jika ada izin baca. |
| Pengorder | Perbaikan brief sebelum ACC, review output, diskusi, permintaan perubahan dan serah terima / rating. |
| SPV / Manajer | Workspace dan antrean cakupan, review internal, urgent / interupsi, Big Project. Manajer dapat mengambil review saat SPV cuti atau sakit. |
| Pengawas | Diskusi baca saja, audit dan riwayat. Admin sebagai pengawas dibatasi cakupan; akses teknis tidak otomatis memberi wewenang proses. |
| Designer dengan kategori eksternal | Form pekerjaan eksternal dan catatan ACC client. |

## State yang dicakup

Brief diperiksa, dikembalikan dan ACC; Q1–Q4, aktif, kosong dan arsip; output versi internal dan versi yang sudah lolos, review internal dan Pengorder; revisi internal, minor dalam kuota dan mayor / kuota habis dengan usulan task baru; urgent, deadline, pembatalan; contoh timer, jeda, interupsi, reassign dan riwayat; serah terima dan rating tertunda. Delapan tab detail memiliki frame masing-masing. Big Project menampilkan rencana milestone dan kesiapan alokasi.

## Keputusan terbuka dan batas cakupan

- Tab dan sidebar adalah tautan antarframe contoh, bukan simulasi hak akses yang mempertahankan persona atau tahap. Jangan menafsirkan navigasi review sebagai izin pengguna.
- Persetujuan/penolakan Leader untuk perubahan deadline, pembatalan dan task baru, serta alih Designer, digambarkan sebagai keterangan atau antrean, belum sebagai frame keputusan terpisah. Penutupan Big Project dan pencatatan ACC client eksternal juga baru dijelaskan, belum divisualisasikan sebagai frame detail tersendiri.
- Frame serah terima dan rating memperlihatkan dua tahap contoh sekaligus, bukan dua tindakan yang tersedia pada waktu yang sama. Demikian pula kontrol lintas tahap dalam audit hanya contoh. Nilai SLA, kuota dan urutan adalah ilustrasi, bukan kebijakan konfigurasi.
- Format lampiran, rincian akses referensi jaringan dan kebijakan konfigurasi kategori tetap terbuka. Tidak ada akses, unduh atau unggah sesungguhnya. Pengujian izin, teknologi bantu dan perangkat fisik belum dilakukan.
- Verifier menghasilkan PASS: 25 frame, 6 route, 150 pemeriksaan viewport dan tiga screenshot, tanpa request eksternal. Bukti di preview-check. Pemeriksaan browser tambahan pada frame awal 320, 390, 699, 700, 701, 1440 dan 1920 px tidak menemukan overflow; drawer dibuka pada 320 px. Pemeriksaan breakpoint tambahan ini tidak mencakup semua frame.
