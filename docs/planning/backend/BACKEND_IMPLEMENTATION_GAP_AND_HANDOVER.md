# Creative Universe | Backend Implementation Gap & Handover

> **Mandat eksekusi aktif (6 Desember 2026):** Gunakan [Backend Feature Completion, workflow tujuh goal](BACKEND_REMAINING_WORK.md) untuk prioritas, Definition of Done, cadence pengujian, dokumentasi dan batas selesai. Dokumen ini dipertahankan sebagai acuan historis/kebutuhan dan dependensi; instruksi routing, granularitas, gate dan acceptance lama tidak menjadi kewajiban eksekusi Milestone 1. PRD, aturan bisnis dan keputusan produk yang sah tetap berlaku.

Tanggal audit: 6 Desember 2026 (WIB)  
Status: baseline handover pengembangan backend, bukan acceptance produk atau persetujuan rilis.  
Target: melanjutkan implementasi Laravel 13 dari main melalui Codex Cloud tanpa mengulang rebuild.

## 1. Baseline dan sumber kebenaran

| Artefak | Referensi |
| --- | --- |
| Source aplikasi sebelum commit dokumen ini | [main @ 0afbeee](https://github.com/anjskurniawan/creative-universe-app/commit/0afbeee960253e1ad65e6e9b523f08f9af30aae9) |
| Guidebook produk | [project-notes @ ff29bb1, Creative Universe](https://github.com/anjskurniawan/project-notes/tree/ff29bb1d8f90cd954bc4d67c79c2c7d585333560/Creative%20Universe) |
| PRD | [PRD Creative Universe](https://github.com/anjskurniawan/project-notes/blob/ff29bb1d8f90cd954bc4d67c79c2c7d585333560/Creative%20Universe/PRD%20Creative%20Universe.md) |
| Perencanaan | [Backend Master Plan](BACKEND_MASTER_PLAN.md), [Task Registry](BACKEND_TASK_REGISTRY.md), [Open Decisions](BACKEND_OPEN_DECISIONS.md) |
| Bukti implementasi | [Traceability](CU-BE-02_TRACEABILITY.md), receipt CU-BE-03 sampai CU-BE-18, [CU-BE-20](CU-BE-20_DEVELOPMENT_ADMIN_RECEIPT.md), [CU-BE-21](CU-BE-21_PARTIAL_RECEIPT.md) |

Gunakan main terbaru yang tersedia saat eksekusi; pin di atas adalah snapshot audit, bukan instruksi reset. README aplikasi menunjuk project-notes sebagai Master Guidebook, bukan repository creative-universe-guidebook lama. PRD dan spesifikasi modul adalah acuan produk; keputusan owner yang sah mengatasi asumsi fixture. Master Plan adalah roadmap, receipt adalah bukti historis, dan source/test terkini menentukan kondisi implementasi. Rekonsiliasi konflik secara eksplisit. ID PRD di bawah adalah traceability, bukan ID task baru.

Stack yang terverifikasi dari composer.json: PHP ~8.5.0, Laravel ^13.45, Sanctum ^4.0, Pusher PHP ^7.0; gunakan versi lock aktual. Frontend Next.js static export dan wireframe bukan scope perubahan. Main telah menggabungkan checkpoint backend (PR #4) dan frontend (PR #5). Branch development/backend-implementation masih memiliki empat commit unik pada audit sebelumnya; jangan merge atau hapus branch tersebut sebagai bagian dari handover ini. Tidak perlu mengambil source dari branch checkpoint yang sudah terintegrasi.

## 2. Diagnosis dan batas bukti

Sebagian besar domain telah memiliki implementasi fixture, migrasi dan feature tests, bukan backend operasional. RequireLocalPortalFixture hanya mengizinkan environment testing dengan opt-in app.local_portal_fixture; route bisnis di belakang gate tersebut menghasilkan 404 pada development normal. Jalur /api/dev/admin terpisah dan dibatasi local, SQLite, session database, loopback dan opt-in. Gate tersebut adalah proteksi yang harus dipertahankan untuk fixture; jangan membuka seluruh controller fixture dengan sekadar mengubah APP_ENV atau menonaktifkan middleware.

CU-BE-18 mencatat 77 tes/1.100 asersi, 21 migrasi SQLite dan 60 tabel. CU-BE-21 run 37 mencatat 89 tes/1.223 asersi pada working tree terisolasi dengan PHP 8.5.7/SQLite. Keduanya adalah bukti historis, belum dijalankan ulang oleh audit ini dan tidak otomatis mengikat hasil pada HEAD pasca-merge. CU-BE-21 masih BELUM ACCEPTED; G1–G8 belum dibuktikan lulus. Tidak ada bukti acceptance MySQL target, staging, Doran/Pusher riil atau produksi.

Status: P1 parsial development; P2–P7 fixture; P8 implementasi/verifikasi integrasi dan rilis belum lengkap. Gunakan status per kebutuhan: OPERATIONAL VERIFIED, IMPLEMENTED UNVERIFIED, FIXTURE ONLY, PARTIAL, NOT IMPLEMENTED, atau BLOCKED/DEFERRED (dengan alasan spesifik). Jangan samakan keberadaan file, lulus tes fixture, merge Git dan acceptance produk.

## 3. Gap implementasi menurut PRD

Daftar berikut adalah backlog audit awal, bukan hasil pemeriksaan setiap fungsi secara menyeluruh. Sebagian item sudah memiliki prototipe/fixture dan perlu promosi ke jalur operasional, bukan penulisan ulang. Item yang bersifat opsi atau menunggu kebijakan tidak boleh dianggap wajib aktif. Validasi terhadap source dan dokumen modul saat memulai setiap slice.

### P1 | Fondasi Portal (FND-01–03)

| ID | Gap / pekerjaan |
| --- | --- |
| FND-01 | Satu pintu login lokal dan Doran, pemilihan sumber tanpa fallback yang salah, port Doran sandbox dan adapter resmi setelah kontrak tersedia; Home operasional sesuai role. |
| FND-02 | Onboarding operasional non-Creative dan Creative, pengajuan pending dengan sesi terbatas, approval/rejection sesuai hierarki, keputusan atomik, penghapusan pendaftaran awal saat ditolak dan penyampaian hasil minimal yang aman; pembaruan status tanpa refresh manual. |
| FND-03 | RBAC lengkap, satu role utama, HRD izin tambahan, slot Manajer/SPV dan pengelolaan akses sesuai hierarki; penegakan izin terbaru. |
| FND-03 | Sesi operasional: daftar perangkat sendiri (nama dan terakhir aktif), batas empat slot, pemilihan pengganti saat login kelima, revoke/logout/logout-all, rotasi dan pencabutan sesi, race/retry dan audit. |
| FND-03 | Perubahan kredensial yang aman, pemulihan Admin/lockout sesuai kebijakan; profil, foto privat, preferensi, histori akun dan audit. |
| FND-03 | Perpindahan divisi, suspend, resign, resume/reactivate, riwayat role/keanggotaan dengan ID stabil; cabut akses dan sesi efektif; rejoin tanpa menghidupkan sesi lama. |

Bukti: [CU-BE-03](CU-BE-03_SCHEMA_RECEIPT.md), [04](CU-BE-04_SESSION_RECEIPT.md), [05](CU-BE-05_DORAN_RECEIPT.md), [06](CU-BE-06_ONBOARDING_RECEIPT.md), [07](CU-BE-07_PORTAL_ACCOUNT_RECEIPT.md), [20](CU-BE-20_DEVELOPMENT_ADMIN_RECEIPT.md), [21](CU-BE-21_PARTIAL_RECEIPT.md). Preferensi dan pemulihan lengkap dapat masuk P2 sesuai Master Plan; jangan memperluas G1 melebihi kontrak yang disepakati.

### P2 | Main App (MAIN-01–03)

| ID | Gap / pekerjaan |
| --- | --- |
| MAIN-01 | Home/katalog modul dinamis, dashboard Admin dan Pimpinan sesuai scope, deep link dengan izin terkini, pengelolaan aktivasi/maintenance modul sesuai kebijakan. |
| MAIN-02 | Matriks inisiasi/balasan chat langsung, daftar/search/status baca/senyap/arsip dan histori peserta, lampiran privat operasional, integrasi Pusher private channel, retry/reconcile, notifikasi persisten idempoten dan pemicu lintas modul. |
| MAIN-03 | Handoff/reopen tiket, lampiran awal, konteks objek, notifikasi status dan tindak lanjut kontak login sesuai kebijakan; satu klaim aktif, isolasi tiket login tanpa auto-link akun. |
| MAIN-01/03 | Monitoring, ringkasan/audit operasi, kontrak queue/scheduler/backup/health dan tindakan maintenance berizin. |

Bukti: [CU-BE-07](CU-BE-07_PORTAL_ACCOUNT_RECEIPT.md), [08](CU-BE-08_COMMUNICATION_RECEIPT.md), [09](CU-BE-09_SUPPORT_OPERATIONS_RECEIPT.md).

### P3 | ODCS Design (DES-01–06)

| ID | Gap / pekerjaan |
| --- | --- |
| DES-01 | Draft tersimpan, retur dan versi brief, lampiran/referensi privat; kategori/spesialisasi serta rekomendasi Designer aktual, estimasi otomatis/manual dengan brief pending dan revalidasi ketika ACC. |
| DES-02 | Pemetaan kategori ke kuadran/SLA/jatah revisi, kalender dan kapasitas kerja resmi; PRD menetapkan Senin–Jumat 7 jam efektif, Sabtu 5 jam, hari libur nol. Fixture bukan sumber kalender produksi. |
| DES-03 | SLA berdasarkan kalender efektif, timer kerja formal, review SPV hingga versi pertama diserahkan, penjadwalan revisi sesuai kapasitas; revisi Pengorder sesudah penyerahan pertama di luar SLA awal. |
| DES-04 | Urgent Request dan interupsi berwenang, persetujuan jeda manual bila sesuai kontrak, pembatalan, reassign termasuk setelah versi ada dan histori dampak; deadline tugas terdampak urgent tidak bergeser. |
| DES-05 | Jalur cetak/GA bila diperlukan, penyimpanan dan distribusi output nyata, arsip diskusi, regresi minor/mayor/pengganti/rating tunggal lintas dua task. |
| DES-06 | Tugas eksternal untuk Designer berizin, Big Project dan milestone. |

Bukti: [CU-BE-10](CU-BE-10_DESIGN_REQUEST_RECEIPT.md), [11](CU-BE-11_DESIGN_EXECUTION_RECEIPT.md). Konfirmasi konfigurasi OD-10, jangan mengarang pemetaan atau angka operasional.

### P4 | ODCS Video dan Foto (PRO-01–03)

| ID | Gap / pekerjaan |
| --- | --- |
| PRO-01 | Delegasi akun/PIC, aturan setiap tahap, pembatalan, penyimpanan/distribusi output privat, integrasi komunikasi dan notifikasi; pertahankan dua ACC pada versi sama dan review Manajer sebelum Pengorder. |
| PRO-02 | Reschedule/cancel agenda, beberapa PIC per sesi, akses kalender Pengorder, konflik jadwal; agenda bersama beberapa tugas tanpa mengubah status produksi secara otomatis. |
| PRO-02 | Pelepasan/pemindahan/penambahan kuota Video, konfigurasi dan kompetisi slot secara atomik jika kuota disetujui aktif; publikasi terpisah dari penyelesaian. |
| PRO-03 | Kuota Foto hanya jika diputuskan, moodboard dan hasil aktual, histori sesi/hasil serta akses dan distribusi privat. |

Bukti: [CU-BE-12](CU-BE-12_VIDEO_RECEIPT.md), [13](CU-BE-13_PHOTO_AGENDA_RECEIPT.md). OD-11 mengatur PIC, kuota dan distribusi.

### P5 | Creative Space (CSP-01–03)

| ID | Gap / pekerjaan |
| --- | --- |
| CSP-01 | Pengelolaan profil kerja, jabatan, spesialisasi, availability, publikasi showcase sesuai scope, koreksi histori keanggotaan. |
| CSP-02 | Rubrik per aspek dan versi, formula nilai aktual, sumber presensi, batch/preview, penilaian role Creative yang relevan (Manajer bukan subjek), koreksi dan publish dengan izin. |
| CSP-03 | Bukti Design lebih lengkap, bukti Video/Foto sesuai scope, histori versi rapor, event penerbitan, generator PDF dan data operasional; snapshot terbit tetap immutable, nilai nol berbeda dari data kosong, izin ringkasan/detail/PDF terpisah. |

Bukti: [CU-BE-14](CU-BE-14_CREATIVE_SPACE_RECEIPT.md), [15](CU-BE-15_ASSESSMENT_REPORT_RECEIPT.md). OD-12 mengatur rubrik, sumber presensi dan akses.

### P6 | Retail Store (RTL-01–04)

| ID | Gap / pekerjaan |
| --- | --- |
| RTL-01 | Role/otoritas aktual, master vendor (Fushion/Mireco sesuai Guidebook), satu atau lebih Designer, CC scoped. |
| RTL-02 | Penyimpanan file KV aktual, notifikasi status, jejak versi/ACC CEO eksternal dan waktu kirim aktual; tidak mengasumsikan integrasi email otomatis. |
| RTL-03 | Master ID cabang resmi, resolusi duplikat ambigu, event agenda pembukaan; perubahan jadwal toko tidak mengubah deadline KV. |
| RTL-04 | Periode pembanding, ambang perhatian, izin laporan dan validasi histori/deadline terbaru; pisahkan tugas batal. |

Bukti: [CU-BE-16](CU-BE-16_RETAIL_RECEIPT.md). OD-13 mengatur data cabang dan indikator.

### P7 | Form (FRM-01–04)

| ID | Gap / pekerjaan |
| --- | --- |
| FRM-01 | Matriks owner/editor/publisher/pengelola, konflik antar-editor, metadata penerbitan; validasi tipe/logika pertanyaan sesuai scope dan versi terbit immutable. |
| FRM-02 | Form publik tanpa login pada Form terbuka, anti-abuse; pertahankan satu respons per Form per akun untuk mode wajib login lintas versi. |
| FRM-03 | Opsi edit respons yang sama, private edit link untuk mode publik bila disetujui, siklus distribusi/TTL/revoke, akses berdasarkan pemilik. |
| FRM-04 | Filter tanggal, histori perubahan dan retensi respons, daftar/filter/CSV scoped. Upload dan notifikasi adalah opsi yang harus dikonfirmasi, bukan default wajib. |

Bukti: [CU-BE-17](CU-BE-17_FORM_RECEIPT.md). OD-14 mengatur akses, privasi dan fitur opsional.

### P8 | Integrasi dan kesiapan rilis

| Area | Gap / pekerjaan |
| --- | --- |
| Database | Migrasi dan kompatibilitas MySQL target, FK/unique/index, transaksi, concurrency dan rollback di engine target; SQLite untuk feedback cepat saja. |
| Integrasi | Doran resmi dan Pusher sandbox berizin; event lintas modul, private channel, revoke/retry/reconcile; kontrak API dan deep link. |
| File | Private storage, izin daftar/detail/download/export, kebijakan tipe/ukuran/retensi/kuota, cleanup aman. |
| Operasi | Queue/worker, scheduler, health/monitoring, logging/alert, backup DB dan file, drill restore/rollback dan kebijakan RPO/RTO. |
| QA | API regression, integrasi lintas modul, security dan performance test, CI dari lock, bukti terikat SHA. |
| Platform | Staging/cPanel: PHP/extension, routing public, HTTPS, cookie/CSRF/CORS, kemampuan worker/scheduler dan runbook; tidak deploy produksi tanpa izin. |
| Data | Putuskan clean start/arsip/impor; jika impor, mapping dan reconciliation, rerun idempoten, rollback. Jangan mengimpor credential/sesi/queue aktif lama. |

Bukti: [CU-BE-18](CU-BE-18_LOCAL_ACCEPTANCE_RECEIPT.md), Master Plan P8 dan OD-02/06/07/08/15.

## 4. Target arsitektur

Pertahankan Laravel monolith dan stack yang sudah dipilih. Alur target: client -> Laravel API -> stateful authentication/session -> authorization/RBAC -> domain services -> database/private storage/events/queue. Pisahkan fixture/test adapter dari jalur operasional; pakai ulang logika domain yang sudah benar, ekstrak hanya bila ada kebutuhan nyata, dan hindari duplikasi sumber data atau refactor menyeluruh tanpa alasan. Gunakan feature test fixture sebagai regresi sambil menambahkan tes jalur operasional. Jangan menurunkan pengamanan hanya untuk mencapai demo yang bisa dibuka.

## 5. Prioritas eksekusi dan posisi resume

Urutan dependensi: selesaikan P1/G1 -> P2 (terutama kontrak komunikasi) -> Design -> produksi Video/Foto -> Creative Space -> Retail/Form -> integrasi dan acceptance P8. Retail/Form dapat berjalan independen setelah dependensi identitas dan akses terpenuhi; direktori Creative Space tidak perlu menunggu bukti ODCS. Pekerjaan lintas fase seperti persiapan MySQL atau kontrak event bisa dimulai lebih awal bila membantu. Jangan menjadikan roadmap sebagai alasan berhenti ketika slice independen tersedia.

Mulai dari CU-BE-21, bukan rebuild baru. Berikut backlog segera (rekonsiliasi status dengan HEAD sebelum mengubah):

- [ ] Selesaikan draft perubahan password yang default tertutup: buktikan kedua urutan transaksi login vs perubahan sandi, sukses revokasi sesi sendiri/lain dan isolasi akun, rollback audit, HTTP socket/CSRF dan gate default. Receipt run 36 sudah menguji stale hash pada reservasi; run 37 sudah menguji rollback audit. Jangan mengulang seolah belum dikerjakan atau aktifkan draft sebelum aman.
- [ ] Pemulihan kredensial Admin sesuai kebijakan yang sah; jangan buat default password atau bypass.
- [ ] RBAC, hierarki dan slot Manajer/SPV, izin HRD, penegakan akses terbaru.
- [ ] Onboarding dan approval/rejection operasional, termasuk sesi terbatas, status pemohon dan hasil penolakan yang aman.
- [ ] Perpindahan divisi, suspend/resign, reaktivasi, histori dan audit.
- [ ] Unified authentication dan Doran sandbox/port tanpa mengarang kontrak provider nyata.
- [ ] Lengkapi lifecycle perangkat dan sesi operasional, profil/histori yang belum tercakup; integrasikan authorization dengan domain berikutnya.
- [ ] Verifikasi G1 dengan kasus negatif, race/retry, audit dan alur HTTP yang relevan; laporkan PASS/FAIL/BLOCKED per kebutuhan. Lanjutkan P2 dan seterusnya sesuai scope yang siap.

Jangan salah menyimpulkan run 37 sebagai acceptance CU-BE-21. Jalur dev Admin tetap loopback/opt-in. Gate G1 adalah bukti inti fondasi lokal, bukan persetujuan produksi.

## 6. Keputusan terbuka dan cara menanganinya

BACKEND_OPEN_DECISIONS.md mencatat OD-01–16; verifikasi keputusan terbaru, jangan menganggap semua otomatis selesai atau semua memblokir pekerjaan.

- P1: OD-03 (sesi/kredensial/recovery), OD-04 (RBAC/hierarki), OD-05 (divisi/onboarding/identitas). OD-06 adalah kontrak Doran resmi; port dan sandbox sintetis dapat dikerjakan tanpa akses riil.
- P2–P7: OD-08/09 (data dan layanan bersama), OD-10–14 (aturan modul).
- P8: OD-02/06/07/08/15 (cakupan rilis, provider, platform, data/operasi dan migrasi).
- OD-01/16: workspace dan otorisasi eksekusi. Handover ini menggunakan workspace Codex Cloud untuk scope backend yang diminta; tidak mengotorisasi akses PC lama, orchestrator/agent eksternal, akun riil, staging atau produksi.

Implementasikan kebutuhan yang eksplisit dan slice yang independen; gunakan konfigurasi atau fixture sintetis untuk aturan belum diputuskan dan biarkan fitur terkait nonaktif secara default. Catat blocker yang sungguh memerlukan owner beserta alternatif dan dampaknya; jangan mengarang keputusan maupun membangun birokrasi tambahan.

## 7. Prosedur Codex Cloud

1. Periksa repository yang dipilih, working tree, HEAD, AGENTS.md yang berlaku, remote/main yang tersedia, composer.json/lock, route, migrasi, test dan receipt. Jangan reset hard/force push; jangan menimpa pekerjaan yang belum di-commit.
2. Baca Guidebook terpin dan dokumen modul terkait. Akun Codex lain harus memiliki akses repo aplikasi dan project-notes. Jika tidak, manfaatkan dokumen traceability/master plan/receipt lokal untuk slice yang cukup jelas; catat kebutuhan spesifikasi yang belum dapat diakses. Jangan mencoba mengambil kredensial atau mengakses PC lama.
3. Siapkan runtime PHP sesuai lock, Composer, ekstensi yang dibutuhkan, database dan konfigurasi test disposable. Gunakan path relatif workspace, bukan path Windows/Laragon dari receipt. Jalankan baseline suite dari backend; catat command, versi, exit code dan kegagalan sebenarnya. Jika dependency/network/runtime tidak tersedia, upayakan solusi yang didukung environment; jangan menurunkan versi stack atau melewati platform requirements hanya agar suite tampak lulus.
4. Rekonsiliasi gap dan urutan tugas dengan HEAD. Mulai implementasi CU-BE-21 pada slice terkecil yang memberi fungsi nyata. Untuk setiap slice, gunakan kontrak produk, tes regresi dan perubahan terarah; perbaiki kegagalan yang muncul dalam scope, lalu lanjutkan slice siap berikutnya.
5. Untuk acceptance, jalankan tes relevan dan suite penuh jika memungkinkan; uji HTTP/CSRF, izin negatif, race, rollback dan engine target sesuai kebutuhan. Jangan menyamakan test yang belum dijalankan dengan PASS. Pisahkan masalah environment dari defect kode.
6. Catat hasil terverifikasi di receipt yang relevan atau satu BACKEND_EXECUTION_PROGRESS.md (SHA/input, perubahan, test, keputusan, blocker, next step). Jangan menimpa bukti historis. Commit perubahan koheren; gunakan branch/PR sementara bawaan Codex bila diperlukan dengan base main. Main tetap baseline utama. Jangan membuat branch permanen atau merge branch divergen tanpa review. Jika fasilitas push/PR tidak tersedia, serahkan patch dan instruksi integrasi.
7. Berhenti hanya bila scope selesai, batas sesi nyata tercapai, atau seluruh slice yang tersisa benar-benar bergantung pada input yang tidak tersedia. Pada akhir run berikan ringkasan file/commit, kebutuhan selesai/parsial, hasil tes aktual, blocker, dan next actionable task. Tidak menyentuh frontend, UI, konfigurasi agent, hosting atau data produksi.

## 8. Definition of done

Per slice: kebutuhan PRD terlacak, implementasi operasional sesuai kontrak, auth/authorization dan validasi benar, transaksi/retry/audit sesuai kebutuhan, tes relevan dan regresi lulus atau gap dijelaskan, dokumentasi dan Git diff koheren. Fixture tetap terisolasi. Per fase: penuhi exit gate G1–G8 pada Master Plan sesuai scope; jangan menyatakan fase selesai hanya karena ada controller, route atau jumlah tes tinggi. Rilis memerlukan bukti engine dan provider target, operasi serta persetujuan yang sesuai.

Audit ini dibuat secara read-only terhadap dokumen dan sebagian source; tidak menjalankan test suite atau melakukan review line-by-line. Commit dokumen ini tidak mengubah kode backend. Daftar gap merupakan acuan eksekusi yang wajib direkonsiliasi dengan perkembangan terbaru.
