# CU-FE-10 | Catatan review

Wireframe offline dengan data sintetis, bukan implementasi produk. Selector dan anchor adalah alat review; form dan tombol aksi hanya mock, tanpa penyimpanan, jaringan atau autentikasi. Frame merupakan snapshot alternatif, bukan alur data yang saling tersinkron.

## Matriks varian / role

| Role atau penugasan | Frame dan state |
| --- | --- |
| Pengorder / PIC akun | request-video, request-validation, brief-approval, requester-review, handoff, publication: pengajuan, validasi, ACC brief, review setelah Manajer, verifikasi serah terima dan catatan unggah |
| Analyst / Scriptwriter | script-timeline: target, timeline dan naskah |
| Content Creator | storyboard: adegan, talent dan progres penugasan |
| Creative Video / PIC shooting | shooting, requester-revision: agenda, footage, kembali ke shooting setelah revisi Pengorder |
| Creative Video / Editor | editing, manager-revision: hasil dan jalur kembali dari revisi Manajer |
| Manajer | production-overview, video-timeline, quota-inactive, quota-full, brief-revision, manager-review, publication, history-cancel: prioritas, kuota, dua ACC, review, monitoring dan pembatalan |
| PIC produksi | video-my-work: ringkasan contoh penugasan |

Dua ACC berlaku untuk versi brief yang sama. Revisi brief memerlukan dua ACC baru. Revisi Manajer kembali ke Editor; revisi Pengorder kembali ke shooting, kemudian editing dan review Manajer. Status produksi Selesai mengikuti verifikasi serah terima, sementara publikasi dan monitoring ditampilkan terpisah. SPV Design tidak mendapat konsol produksi.

## Batas dan keputusan terbuka

- Penempatan, isi contoh, ukuran kuota, PIC dan tanggal adalah usulan wireframe, bukan kebijakan atau data aktual. Presisi aksi menurut PIC/tahap dan hak akses memerlukan keputusan lanjutan.
- Perubahan prioritas/PIC, pengesahan, alokasi, pembatalan, pencatatan unggah serta monitoring hanya direpresentasikan sebagai teks atau tombol contoh, bukan dialog lengkap atau proses interaktif. Contoh kuota penuh dan brief menunggu ACC adalah snapshot terpisah, bukan satu kondisi yang terjadi bersamaan.
- Tampilan Foto, kalender, Request umum dan tujuan luar kartu masih placeholder. Tidak ada akses file, unggahan, validasi produk, penegakan izin, atau sinkronisasi.
- Verifier Edge headless lulus: 20 frame, 5 rute, 120 pemeriksaan pada 320, 390, 759, 761, 1440 dan 1920 px; tidak ada request eksternal. Screenshot frame pertama pada 390, 1440 dan 1920 tersimpan di preview-check. Pemeriksaan tambahan seluruh frame pada 699, 700 dan 701 px lulus overflow; drawer dibuka pada 699 dan 700 px. Belum diuji pada perangkat fisik atau teknologi bantu, dan screenshot bukan bukti visual untuk seluruh varian.
