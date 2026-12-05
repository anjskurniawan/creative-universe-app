# CU-FE-08 · catatan review

Semua frame adalah contoh statis offline. Selector dan anchor adalah alat review, bukan router produk. Tombol simpan dan kirim tidak menyimpan, mengunggah, atau membuat request. Data, nama, angka, dan tanggal adalah contoh.

## Matriks role dan varian

- `/odcs`: Pengorder/User, Admin dan Manajer (Request / Design / Produksi), SPV (Request / Design), serta akses Produksi langsung ditolak untuk SPV. Tujuan Design dan Produksi yang berada di luar kartu ditandai placeholder.
- `/odcs/request`: Pengorder dan request miliknya; aktif, draft, selesai/batal, perlu tindakan dan kosong. Tautan detail task dan rating di FE-09 berupa placeholder. Cakupan khusus pengelola belum divisualkan karena tidak cukup spesifik.
- `/odcs/request/new`: pilihan Design, Video dan Foto. Video dan Foto adalah placeholder FE-10/11, bukan wizard kartu ini.
- `/odcs/request/new/design`: kategori, kandidat jamak, satu kandidat terbatas, kandidat kosong, brief otomatis, deadline manual tidak layak/libur, validasi, edit draft, review dan blok rating tertunda. Jenis adalah langkah pertama pada pemilih; kategori hingga review adalah langkah kedua hingga kelima.

## Keputusan dan batas terbuka

- Katalog, estimasi dan kalender hanya potongan contoh. Bobot rekomendasi, sumber/periode metrik, field kategori, kebijakan lampiran dan cakupan request pengelola perlu keputusan. Tidak mengasumsikan kapasitas tidak diketahui sebagai nol.
- Empty kandidat tidak menyiratkan antrean tanpa Designer. Perubahan kategori/jenis dan pemulihan draft ditunjukkan sebagai aturan/ilustrasi, bukan mekanisme atau persistence yang berjalan.
- Deadline resmi berbeda dari estimasi dan target manual. Perubahan kapasitas sebelum ACC digambarkan sebagai pesan, bukan simulasi jadwal.
- Rating ditangani pada detail task milik FE-09; kartu ini hanya menunjukkan blokir dan tujuan placeholder. Tidak ada pengiriman sungguhan, validasi runtime, upload, penghitungan SLA atau sinkronisasi.
- Shell mengikuti pola FE-01: toolbar review, navbar, sidebar, area utama, serta drawer pada layar sempit. Tombol selain navigasi review hanya mock; isian tidak tersimpan.
- Bukti viewport dan hasil pemeriksaan otomatis tersedia di `preview-check` jika verifier berhasil dijalankan. Verifikasi alur dan aksesibilitas menyeluruh oleh manusia masih diperlukan.
