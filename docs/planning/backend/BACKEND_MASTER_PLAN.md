# Creative Universe — Backend Master Plan

> **Mandat eksekusi aktif (6 Desember 2026):** Gunakan [Backend Feature Completion, workflow tujuh goal](BACKEND_REMAINING_WORK.md) untuk prioritas, Definition of Done, cadence pengujian, dokumentasi dan batas selesai. Dokumen ini dipertahankan sebagai acuan historis/kebutuhan dan dependensi; instruksi routing, granularitas, gate dan acceptance lama tidak menjadi kewajiban eksekusi Milestone 1. PRD, aturan bisnis dan keputusan produk yang sah tetap berlaku.

Revisi 1.0 · penerima: Orchestrator · status: handoff perencanaan, bukan izin eksekusi. Mulai dari [Task Registry](BACKEND_TASK_REGISTRY.md) untuk P1 dan [Open Decisions](BACKEND_OPEN_DECISIONS.md) untuk membuka blocker. Nomor fase adalah urutan dependensi dan prioritas usulan, bukan komitmen tanggal atau urutan rilis produksi.

## 1. Baseline dan sumber

| Bukti | Hasil pemeriksaan statis |
| --- | --- |
| Workspace tujuan `C:\laragon\www\creative-universe-new` | `main` dan tracking ref lokal `origin/main` berada di `5ed532c`; worktree bersih sebelum penulisan dokumen. `backend/composer.json` dan lock lokal adalah Laravel `v10.50.3`, Sanctum `v3.3.3`, Pusher `7.2.0`; constraint PHP `^8.1` bukan bukti runtime yang sedang berjalan. `backend/routes/{web,api}.php`, controller, service, migrasi, dan tes bisnis di revisi ini adalah referensi historis. |
| [Main aplikasi remote](https://github.com/anjskurniawan/creative-universe-app/commit/a3cd444ed6cd3db24979b11eddf05258d7a02eda) | `a3cd444ed6cd3db24979b11eddf05258d7a02eda` adalah merge PR #1, berinduk `5ed532c` dan `0c264cc`. `git rev-list --left-right --count HEAD...<remote-main>` menghasilkan `0 2`: lokal tertinggal dua commit. Objek remote diambil tanpa checkout, merge, pull atau pembaruan tracking ref; branch dan source lokal tidak diganti. |
| Worktree reset yang sudah ada | `C:\laragon\www\creative-universe-stack-reset` pada `0c264cc`, bersih pada pemeriksaan; backend sama dengan merge remote menurut `git diff`. Bukti pembanding, bukan workspace eksekusi yang otomatis disetujui. Gunakan revisi merge untuk worktree implementasi yang disetujui (OD-01). |
| [Master Guidebook terpin](https://github.com/anjskurniawan/project-notes/tree/ff29bb1d8f90cd954bc4d67c79c2c7d585333560/Creative%20Universe) | `ff29bb1d8f90cd954bc4d67c79c2c7d585333560`, merge PR #4 reset. Baca PRD untuk cakupan dan kriteria; catatan pemilik modul untuk aturan; ERD/Katalog untuk model logis; skenario uji untuk oracle. Bagian berlabel usulan/draft atau checkpoint pra-reset tidak membuktikan keputusan atau fitur aktif. Catat benturan, jangan diam-diam memilih varian. |
| Backend pada revisi reset | `composer.json` meminta PHP `~8.5.0`; lock: Laravel `v13.45.0`, Sanctum `v4.5.0`, Pusher PHP `7.3.0`. `bootstrap/app.php` memasang API stateful, rendering JSON API dan health `/up`; `routes/api.php` dan `routes/web.php` belum punya route bisnis. Skema native berisi users/reset tokens/sessions/cache/jobs dan tabel terkait plus personal access tokens. `User` dan seeder masih skeleton; CSRF Sanctum dan SDK bukan login, policy, channel privat, worker, atau integrasi yang siap. `tests/Feature/FoundationTest.php` memuat smoke health/migrasi/Sanctum; `phpunit.xml` memakai SQLite in-memory dan session/cache array, queue sync, broadcast null dalam tes. Tidak ada bukti CI pada tree merge. |

Kesimpulan backlog: seluruh domain bisnis di bawah adalah pembangunan baru terhadap reset. Jangan mem-port controller, migrasi, atau kontrak HTTP lama tanpa review spesifikasi; gunakan fixture dan catatan lama hanya sebagai referensi yang disaring. Baseline runtime dan tes stack tidak dijalankan ulang untuk paket ini; DB, provider, dispatcher, dan hosting tidak disentuh.

## 2. Ruang lingkup dan kriteria teknik bersama

- Backend Laravel saja: skema/migrasi, HTTP API, otorisasi, aturan domain, integrasi, storage privat, keamanan defensif, test dan kesiapan operasi/rilis. Tidak ada frontend, UI/UX, implementasi Agent Monitor, atau perubahan Hermes. Origin browser disebut hanya sejauh memengaruhi routing, cookie dan CSRF.
- Satu pemilik untuk setiap data/aksi. Identitas, sesi dan policy dipakai ulang; modul sumber menguasai lifecycle objek, penerima peristiwa, serta pemeriksaan izin. Gunakan ID dan kode status stabil, kontrak JSON dan kasus gagal yang bisa diuji, paginasi yang konsisten, dan ruang lingkup data yang sama untuk daftar/detail/file/ekspor/channel. Default deny untuk izin yang belum ditetapkan; itu bukan keputusan bisnis baru.
- Untuk perubahan bisnis, tetapkan FK/unique/index, transaksi dan hasil idempoten untuk retry/kompetisi; simpan aktor, waktu, alasan dan versi saat disyaratkan. Event disiarkan setelah commit atau mekanisme setara yang disepakati; kehilangan sinyal tidak membatalkan data. Pembacaan kanonik dan pemulihan tidak boleh menggandakan aksi. Bedakan data kosong, nol, belum tersedia, dan gagal dimuat.
- Definition of done tiap epic: rujukan kebutuhan → kontrak/skema → pengujian aktual; happy path, gagal, izin negatif, race/retry dan audit bila relevan. Tes otomatis ditambahkan pemilik implementasi; QA memvalidasi terpisah di artefak terintegrasi. Bukti mengikat revisi, fixture, hasil dan batas lingkungan; gunakan SQLite untuk feedback cepat dan engine target nonproduksi untuk perilaku kritis yang berbeda (locking, kolasi, migrasi). Gate rilis tidak memakai bukti SQLite sebagai pengganti engine target. Jangan simpan rahasia atau PII nyata di fixture, log atau bukti.

## 3. Roadmap dan gerbang fase

### P1 — Fondasi Portal: identitas, sesi, izin dan onboarding

Objective: membuktikan siklus akses minimum lokal pada Laravel reset, termasuk kenaikan dan pencabutan akses. Scope: identitas lokal/Doran fixture, sesi server Sanctum, model izin dan slot, onboarding, lifecycle akun dan keanggotaan Creative, audit minimum. Pengaturan lanjutan dan notifikasi persisten P2. Rujukan: FND-01–03, `Fondasi Portal/`, ERD/Katalog akun/role/onboarding dan `Skenario Uji Akun dan Akses`.

| Epic | Deliverable | Dependency |
| --- | --- | --- |
| FND-A Kontrak dan data | Matriks akses dan oracle, kontrak API/data, migrasi/factory untuk identitas, izin, onboarding, profil dan audit minimum | OD-01/03/04/05 sesuai slice; task P1-01–04 |
| FND-B Akses | Login otomatis lokal/Doran via boundary fixture, sesi terbatas/penuh, logout, batas/peralihan perangkat, pemeriksaan hak dan audit | FND-A; P1-05–06; OD-06 hanya mengikat adapter riil |
| FND-C Lifecycle | Pengajuan dan keputusan atomik, status tunggu/rejeksi aman, riwayat role/keanggotaan, pindah divisi, suspend/resign/reaktivasi | FND-B; P1-07–08; matriks dan lifecycle disetujui |

Exit G1: BE-P1-09 diterima di revisi terintegrasi; Admin lokal dan alur Doran fixture, kompetisi identitas/slot/perangkat, penolakan lalu login baru, empat perangkat dan pencabutan, izin server terbaru serta audit terbukti. G1 memenuhi dependensi development P2–P7; bukan bukti Doran/Pusher/hosting nyata. Kekurangan pada jalur inti menahan G1; batas staging tetap dicatat.

### P2 — Main App dan layanan bersama

Objective: sediakan permukaan portal dan kontrak yang dikonsumsi Sub App. Scope: MAIN-01–03 serta sisa FND-03. Rujukan: `Main App/`, matriks akses, tabel Percakapan/Notifikasi/Dukungan dan skenario akun/lintas modul.

| Epic | Deliverable | Dependency |
| --- | --- | --- |
| MAIN-A Portal dan akun | Katalog/akses Home per role, referensi tujuan terproteksi dengan perubahan role, profil sendiri, foto privat, preferensi, riwayat sesi/login, perubahan/pemulihan kredensial lokal sesuai kebijakan | G1; OD-03/04/05/08/09 pada fitur terkait |
| MAIN-B Komunikasi | Chat langsung dan permission pasangan inisiasi/balas, daftar/search/status baca/senyap/arsip, lampiran privat; primitive percakapan task/tiket; notifikasi persisten per penerima, event idempoten, channel privat Pusher, retry/reconcile, pemicu onboarding | G1; OD-08/09; Doran/Pusher eksternal tidak diperlukan untuk fake. ODCS sendiri mengaktifkan grup saat ACC. |
| MAIN-C Bantuan | Panduan/status layanan yang aman, tiket biasa + satu klaim dan percakapan tertaut, histori/handoff/reopen; jalur publik submit-only tiket login, kontak terbatas, anti-abuse, tanpa auto-link akun/chat pelapor | G1 + kontrak MAIN-B; OD-08/09 pada fitur terkait |
| MAIN-D Operasional dan Pimpinan | API ringkasan Admin/Creative (antrean, anggota, histori dan sumber yang tersedia); izin status/audit/maintenance dipisah, katalog tindakan dengan audit, health/scheduler/queue/backup contracts; data Sub App dipasang saat sumber siap | MAIN-A/C, sinyal MAIN-B; OD-07/08/09 untuk operasi terkait |

Exit G2: Home dan deep link sesuai izin dan status modul; chat langsung dan tiket terotorisasi (dua klaim memberi satu pemenang), notifikasi satu per penerima dan sukses recovery saat provider gagal, unduhan privat dan tiket login tanpa kebocoran, ringkasan Pimpinan sesuai cakupan, dan aksi maintenance terbatas/teraudit di lingkungan uji. Kontrak MAIN-B siap dipakai P3/P4; add-on komunikasi dan alert yang belum disetujui tetap off. Integrasi sumber Sub App dan operasi target dibuktikan di P8.

### P3 — ODCS Design: pilot alur kerja usulan

Objective: buktikan pengajuan → antrean → pengerjaan → serah terima/rating. Scope DES-01–06. Rujukan: `ODCS/Design/`, SOP.DSI.CRP.02 Rev.00, `Tabel ODCS`, `Pemicu Notifikasi Lintas Modul`.

| Epic | Deliverable | Dependency |
| --- | --- | --- |
| DES-A Request dan kapasitas | Kategori/kuadran/spesialisasi, kandidat Designer, draft, brief dan referensi berversi, estimasi otomatis/manual yang menghitung brief pending, validasi ulang; ACC tunggal memesan kapasitas/membuka grup | G1, kontrak MAIN-B, OD-08/10; isolasi storage dan model kerja |
| DES-B Workflow dan histori | Kalender/jam efektif/libur, SLA/timer/jeda/audit waktu, antrean dan target, Urgent Request, perubahan target, cancel/reassign, role per tugas; jalur task eksternal dan Big Project/milestone | DES-A, OD-10; wire channel/notifikasi setelah MAIN-B |
| DES-C Review dan hasil | Versi output dan ACC SPV sebelum Pengorder, kuota minor dan pengganti mayor/kuota habis, jalur cetak/softfile, serah terima, arsip dan rating terkait; kontrak bukti ODCS | DES-B, port file MAIN-B/OD-08 |

Exit G3: skenario lintas modul Design lulus; ACC paralel = satu task antre/satu grup; kuota/tanggal dan SLA dapat diaudit (revisi internal termasuk sebelum versi pertama lolos/diserahkan; revisi Pengorder di luar SLA awal); urgent dan reassign menghormati aturan target; pengganti tidak ganda, rating satu untuk dua tugas dan menahan request baru jika tertunda; bukti kerja siap dibaca dengan izin. Penggunaan operasional menunggu konfigurasi kategori dan scope rilis.

### P4 — ODCS Produksi Video dan Foto

Objective: kelola persetujuan, produksi, agenda bersama dan hasil. Scope PRO-01–03. Rujukan: `ODCS/Produksi Video dan Foto/`, SOP.DSI.CRP.01 Rev.00 dan referensi Foto pada Guidebook.

| Epic | Deliverable | Dependency |
| --- | --- | --- |
| PRO-A Video | Brief berversi dan dua ACC pada versi sama, Scriptwriter/timeline/naskah, prioritas Manajer, PIC tahap, shooting/Editing, review internal sebelum Pengorder, jalur revisi, serah terima vs publikasi, kuota opsional atomik | G1, kontrak MAIN-B, batas domain dari DES-A, OD-08/11 |
| PRO-B Foto dan jadwal | Brief Foto, moodboard versi + ACC, progres dan penerimaan hasil, agenda shooting/foto bersama yang dapat menautkan beberapa task, audit dan bukti kontribusi per PIC | Model agenda disepakati dengan PRO-A; OD-11; MAIN-B untuk integrasi sinyal |

Exit G4: Manajer dan PIC menjalankan skenario sesuai tahap, SPV Design di luar cakupan produksi, persetujuan versi lama ditolak; dua pengesahan berebut slot terakhir memberi satu alokasi jika kuota diaktifkan; satu agenda melayani beberapa task tanpa menyamakan status; publikasi tidak menentukan status selesai; bukti kerja berversi diteruskan untuk Assessment.

### P5 — Creative Space

Objective: direktori berbasis keanggotaan dan penilaian terbit yang dapat diaudit. Scope CSP-01–03. Rujukan: `Creative Space/`, `Profil Anggota Divisi Creative`, `Tabel Penilaian Creative`.

| Epic | Deliverable | Dependency |
| --- | --- | --- |
| CSP-A Direktori dan showcase | Proyeksi anggota aktif, histori rentang pada identitas stabil, profil/spesialisasi dan metadata showcase; tidak menampilkan kontak atau nilai tanpa izin | G1, OD-05/08/12; independen dari matriks skor ODCS |
| CSP-B Assessment dan Report | Rubrik versi/periode, Collaborative/Performance/HRD dan presensi; batch dengan hasil per anggota, konflik versi, koreksi dan terbit ulang oleh Manajer; snapshot rubrik/nilai/bukti; ringkasan/detail/PDF sesuai izin | CSP-A, G3 untuk bukti Design, G4 untuk bukti Video/Foto bila masuk scope; MAIN-B untuk event terbit; OD-12 |

Exit G5: anggota keluar/kembali dan masa aktif parsial benar; Manajer bukan subjek; SPV/HRD terbatas ke bagiannya; nol berbeda dari belum ada data; batch tidak menimpa data bentrok; perubahan ODCS tidak mengubah rapor terbit; detail/ekspor diuji terpisah. Bukti yang belum tersedia ditandai, bukan diubah menjadi nilai otomatis. Scope staging yang belum mencakup alur produksi tidak mengklaim penerimaan bukti Video/Foto.

### P6 — Retail Store

Objective: jejak cabang, branding dan alur KV dapat ditelusuri secara mandiri. Scope RTL-01–04. Rujukan: `Retail Store/` dan `Tabel Retail Store`.

| Epic | Deliverable | Dependency |
| --- | --- | --- |
| RTL-A Branding | Master toko ID stabil, deduplikasi, agenda pembukaan dan tahap/progres, izin lihat scoped | G1, OD-13 |
| RTL-B KV dan performa | Vendor dan PIC opsional, tugas/assignee/CC, pencatatan ACC CEO di luar portal, versi file, status, waktu Kirim Email aktual dan batal; analitik deadline terbaru dan histori; event CC/status | RTL-A, MAIN-B, OD-08/13 |

Exit G6: dua tugas bisa berbagi satu toko; perubahan nama/jadwal tidak memutus relasi atau menggeser deadline KV; tugas batal terpisah; cabut CC efektif pada link/file; akses laporan bukan turunan otomatis dari CC. Tidak mengasumsikan integrasi email/ACC CEO.

### P7 — Form

Objective: definisi terbit berversi dan pengumpulan jawaban tanpa membuka akses ke respons lain. Scope FRM-01–04. Rujukan: `Form/` dan `Tabel Form`.

| Epic | Deliverable | Dependency |
| --- | --- | --- |
| FRM-A Definisi | Draft, tipe/validasi pertanyaan, bagian/logika cabang, preview tanpa penyimpanan respons, versi terbit immutable, publish/close dan izin terpisah | G1, OD-14 |
| FRM-B Respons | Mode publik/wajib login, satu respons per akun per Form lintas versi, dedupe submit; edit respons yang sama dengan versi asal sesuai izin/link yang dapat dicabut; list, filter dan ekspor CSV sesuai izin | FRM-A, OD-08/14; tidak bergantung pada ODCS/Retail |

Exit G7: preview tidak menghasilkan respons; dua tab dan publikasi versi baru tidak melewati batas per akun; validasi pertanyaan mengikuti versi/logika yang benar; mode publik hanya untuk form terbuka; edit tanpa izin/link sah ditolak dan pengisi/editor tanpa izin tidak melihat data atau ekspor. Unggah, integrasi bisnis atau notifikasi baru hanya bila diputuskan.

### P8 — Integrasi, migrasi terpilih dan kesiapan rilis backend

Objective: bukti backend bisa dioperasikan, dirilis dan dipulihkan di lingkungan target yang disetujui. Scope: staging dan paket go/no-go; bukan akses atau eksekusi produksi dalam mandat ini. Rujukan: PRD, `Spesifikasi Teknis dan Deployment` bagian baseline/cPanel/staging, `Pemetaan Database Lama Creative Universe`, skenario lintas modul.

| Epic | Deliverable | Dependency |
| --- | --- | --- |
| REL-A Integrasi dan kontrol | Uji Doran nonproduksi dengan kontrak resmi dan akun uji, Pusher sandbox (channel privat dan cabut izin), pemicu lintas modul, pembacaan Dashboard dan deep link per objek, API regression/CI, uji keamanan defensif, pengukuran query/beban | Kontrak dapat disiapkan setelah G1/G2; bukti akhir memakai semua G yang masuk scope rilis, OD-02/06/07/08/09 |
| REL-B Data | Putusan clean start/arsip/impor. Bila impor: mapping ID asal→baru, urutan identitas/katalog→objek→versi/histori/file, laporan orphan/ambigu/reconciliation, rerun idempoten dan rollback/rehearsal terisolasi; jangan bawa sesi, password, antrean atau notifikasi aktif lama | OD-15; skema pemilik stabil dan salinan berizin. Tidak ada import otomatis saat migrasi runtime. |
| REL-C Platform dan operasi | Pipeline build dari lock, release artefact dan runbook; bukti cPanel/staging PHP CLI/web, PDO/engine/migrasi, `backend/public/`, HTTPS/cookie/CSRF/CORS, routing `/api/*`, `/sanctum/*`, `/up` dan endpoint auth channel sesuai kontrak; worker/scheduler tanpa overlap, log/alert, backup DB + file privat, drill restore dan rollback | OD-07/08, REL-B untuk skenario impor, smoke integrasi dari REL-A; otorisasi staging |

Exit G8: operator dan Product Owner menandatangani matriks go/no-go per cakupan, dengan bukti nonproduksi untuk engine target, izin/file, provider, retry, telemetry, backup/restore (integritas data dan referensi file), RPO/RTO, rollback kompatibel skema, serta cutover/migrasi bila berlaku. Bila resource atau bukti tidak ada, status HOLD untuk rilis terkait; tidak ditutupi oleh bukti fixture. Rilis bertahap boleh hanya untuk cakupan yang disetujui dan lulus gate terkait; penyelesaian master scope membutuhkan G1–G8.

## 4. Aturan routing dan sequencing

1. Jalur kritis usulan: P1 → kontrak MAIN-B/P2 → P3 → bukti Design → P5 → G8. P4 dapat mulai setelah batas data DES-A dan MAIN-B stabil (tidak menunggu seluruh G3); P5 direktori/skeleton Assessment tidak menunggu data ODCS, tetapi acceptance bukti mengikuti G3/G4. P6 dan P7 tidak menunggu ODCS; mulai slice independen setelah dependensinya siap dan slot tersedia. Siapkan keputusan staging, kontrak provider dan inventaris migrasi lebih awal tanpa menjalankannya. Maksimal dua unit aktif total, termasuk Direct bila dijadwalkan bersamaan; dua adalah batas, bukan target utilisasi.
2. Worker minimum berulang: `backend-engineer` untuk delivery API/domain dan tes fitur miliknya; `qa-engineer` untuk oracle fungsional dan validasi independen (bukan pembuat suite). Matriks izin P1 adalah mandat `identity-access-engineer` (Direct, profil park), atau Human pemilik kebijakan dengan artefak setara. P8 siapkan review defensif `application-security-engineer` dan pipeline/runbook `devops-engineer` (Direct hanya jika dibutuhkan dan siap; operator/pemilik platform dapat menyerahkan bukti setara bila berwenang). Tidak perlu worker frontend; jangan menambah spesialis per modul tanpa gap kompetensi atau akses yang terbukti.
3. [Profile Registry](https://github.com/anjskurniawan/project-notes/blob/ff29bb1d8f90cd954bc4d67c79c2c7d585333560/Setup%20Agent/Hermes%20Agent/00.%20Index/Profile%20Registry.md) untuk mandat; [Deployment Registry](https://github.com/anjskurniawan/project-notes/blob/ff29bb1d8f90cd954bc4d67c79c2c7d585333560/Setup%20Agent/Hermes%20Agent/06.%20Implementation/Deployment%20Registry.md) dan [Known Issues](https://github.com/anjskurniawan/project-notes/blob/ff29bb1d8f90cd954bc4d67c79c2c7d585333560/Setup%20Agent/Hermes%20Agent/06.%20Implementation/Known%20Issues.md) untuk readiness. Direktori profil terkait teramati, bukan bukti inferensi/akses. Allowlist pilot hanya `backend-engineer`, `frontend-engineer`, `qa-engineer`, board/workspace terisolasi, batas spawn dan concurrency 2, tanpa auto-decompose/assignee default, bukan Default. Tidak ada bukti workspace aplikasi ini bagian dari pilot. Jangan alihkan ke pilot, perluas allowlist, hidupkan profil/dispatcher, atau menganggap wake sebagai bukti lulus. Native punya risiko false timeout dan replay kartu `gave_up`; perluasan HOLD. Jalur aplikasi: Direct setelah otorisasi Human dan readiness, kecuali Orchestrator dapat membuktikan penugasan berada dalam pilot yang sudah sah (OD-16). Direct melapor ke Human; Human meneruskan artefak ke Orchestrator.
4. Task Architect menyerahkan paket ini; Orchestrator memiliki graf, routing, jadwal, konsolidasi dan (hanya bila diotorisasi) registrasi/mutasi Kanban. Pilih satu pemilik tulis per artefak. Dalam gelombang paralel, berikan revisi input yang sama, isolasi worktree DB/cache/queue/storage atau gunakan batas tulis disjoint; `routes/api.php`, `bootstrap/app.php`, model bersama dan registry migrasi punya satu penulis pada satu waktu. Konflik skema/kontrak kembali ke Orchestrator sebelum merge. Cek artefak dan revisi aktual, bukan hanya status klaim.
5. Serah-terima setiap hasil: ID stabil, assignee dan jalur, revisi base/hasil, artefak/diff dan write set, dependency ID + revisi input, keputusan terpakai, hasil uji yang disanitasi dan blocker tersisa. Gunakan ID stabil ini untuk dedupe, jangan buat pekerjaan pengganti aktif bersamaan. Orchestrator hanya membuka dependency setelah memverifikasi artefak, cakupan yang lulus dan keputusan yang diperlukan. Untuk fase lanjut gunakan ID epic dan gerbang di atas; pecah per deliverable saat input material sudah diterima, bukan dengan asumsi bisnis.
