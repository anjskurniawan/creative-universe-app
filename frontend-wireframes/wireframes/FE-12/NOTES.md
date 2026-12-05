# CU-FE-12 · catatan review

Wireframe statis offline dengan data sintetis. Selector di luar shell memilih frame; tautan internal hanya mengubah anchor. Filter, kontrol dan PDF adalah contoh, tidak memproses atau menyimpan data. Menu mobile hanya membuka dan menutup drawer. Bukan implementasi otorisasi.

## Matriks varian dan role

| Rute | Frame dan cakupan |
| --- | --- |
| /creative-space | space-creative: Creative Agent; space-manager: Manajer/Admin |
| /creative-space/members | members-active: direktori aktif dan showcase; members-empty: hasil kosong |
| /creative-space/members/{memberId} | member-active: profil kerja; member-history: arsip dan histori Manajer/Admin |
| /creative-space/reports | reports-owner: sendiri dan ringkasan rekan; reports-spv: Designer dalam cakupan; reports-manager: pengelolaan dan arsip; reports-empty: belum terbit |
| /creative-space/reports/{reportId} | report-owner: detail sendiri; report-peer: hanya ringkasan; report-spv: detail terbatas; report-manager: detail pengelolaan; report-versions: histori terbit; report-pdf-owner dan report-pdf-spv: pratinjau sesuai cakupan; report-hrd-denied: akses HRD tidak meluas; report-unpublished dan report-missing: status berbeda |

## Cakupan dan keputusan terbuka

- Detail, ringkasan rekan, histori dan PDF dibedakan. SPV hanya melihat Collaborative, Performance dan bukti Design dalam cakupan; presensi/catatan HRD memerlukan izin tersendiri. HRD dengan izin Assessment tidak otomatis mendapat detail atau PDF rapor. Manajer/Admin memakai placeholder PDF tanpa desain frame terpisah; isinya harus mengikuti cakupan baca yang sama.
- Rapor parsial, versi rubrik, koreksi draft, nilai nol vs belum ada data, referensi bukti ODCS, serta konteks keterlambatan dicontohkan. Data arsip anggota dipisah dari direktori aktif; WhatsApp pribadi tidak ditampilkan.
- Tautan ke Assessment dan sumber ODCS masih berupa placeholder teks, bukan klaim akses. Urutan menu, detail informasi dan data pada contoh bukan kebijakan baru. Cakupan rinci histori profil dan ekspor pengelola tetap perlu dikonfirmasi dalam review.
- Belum digambarkan secara terpisah: state loading/gagal, detail HRD berizin terpisah untuk SPV, serta varian PDF Manajer/Admin yang lengkap. Tidak ada klaim pemeriksaan akses aktual, download, sumber data atau sinkronisasi.
- Verifikasi browser dan screenshot: lihat folder preview-check jika tersedia; hasil otomatis dan batas verifikasi dilaporkan terpisah.
