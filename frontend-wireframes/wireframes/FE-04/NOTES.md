# CU-FE-04 | Catatan review

Wireframe offline, data dan status contoh. Buka `index.html` langsung, lalu pilih frame lewat selector atau anchor `#id`. `screens.json` adalah manifest untuk FE-17.

## Matriks role dan varian

| Area | Role / state yang dicakup |
| --- | --- |
| Messages | Creative: semua, Langsung, Grup Design, Tiket, arsip, pencarian kosong dan Chat Baru. Non-Creative: inbox tanpa Chat Baru, hanya membalas. |
| Thread | Langsung dengan composer dan tindakan milik sendiri; Designer/Pengorder di grup aktif dapat mengirim; Leader sebagai pengawas grup baca saja; tiket aktif dan tiket selesai baca saja. |
| Kondisi thread | Mengirim, gagal dengan draft tetap terlihat, arsip dan buka kembali, peserta serta media/lampiran placeholder. |
| Navbar dan notifikasi | Ringkasan Messages/Notifikasi; Semua, Belum dibaca, kosong, status baca dan tindakan contoh; detail tujuan berizin, izin hilang, tujuan tidak tersedia. |

## Keputusan dan batasan

- Tautan task Design dan tiket memakai teks rute kanonis sebagai placeholder, bukan rute hasil tebakan atau detail baru. Status FE-01 ditautkan sebagai fallback. Tampilan berizin adalah pratinjau konteks, bukan halaman task yang diduplikasi.
- Pasangan role yang boleh memulai chat tidak dirinci di sumber yang dibaca. Kontak ditandai contoh berizin, bukan matriks kebijakan baru. Akses media juga hanya digambarkan sesuai izin.
- Tombol mengirim, mengarsip, membuka kembali, menandai baca, melampirkan dan mencari tidak menjalankan operasi. Navigasi antarframe, selector review, dan drawer saja yang aktif; draft gagal adalah contoh visual, bukan penyimpanan. Panel navbar digambar berdampingan sebagai dua contoh, bukan perilaku simultan yang ditetapkan.
- Tidak ada layanan, autentikasi, data nyata, jaringan atau persistence. Tidak memverifikasi akses atau perubahan izin aktual, tujuan modul pemilik, upload media, serta hasil pengiriman. Filter dan hasil kosong adalah frame statis, bukan pencarian dinamis.

## Pemeriksaan

- `verify.cjs`: PASS, 24 frame, 3 route literal, 144 pemeriksaan viewport, 3 screenshot, tanpa request eksternal. Bukti: `preview-check/`.
- Browser tambahan: frame grup diperiksa pada 320, 390, 899, 900, 901, 1440 dan 1920 px tanpa horizontal overflow; drawer terbuka dan `aria-expanded` berubah pada 390 px. Pemeriksaan tambahan ini tidak mencakup seluruh interaksi maupun setiap frame pada kedua sisi breakpoint.
- Screenshot otomatis mencakup 390, 1440 dan 1920 px. Review visual dan penerimaan akhir tetap oleh manusia.
