# Backend Feature Completion | Workflow Eksekusi Aktif

Berlaku sejak 6 Desember 2026. Mandat pemilik project: selesaikan fitur backend Creative Universe terlebih dahulu. Dokumen ini menggantikan **metode eksekusi** 43 paket, sequencing task historis, dan kewajiban acceptance per slice yang terdapat dalam dokumen perencanaan terdahulu. Tidak mengganti PRD, aturan bisnis, scope produk, bukti historis, maupun keputusan produk yang sah.

## Target akhir: 7/7 goal modul Feature Complete

Scope saat ini adalah backend Laravel monolith yang berfungsi end-to-end melalui API development, dapat dikonsumsi frontend, dan memenuhi kebutuhan fungsional wajib Guidebook. Pertahankan PHP/Laravel/Sanctum/Pusher dan lock yang tersedia. Gunakan SQLite untuk development dan functional testing. Jangan rebuild, mengubah frontend, menambah framework/dependency tanpa kebutuhan, atau memperluas arsitektur dan scope.

| Goal | Modul | Checklist lama | Kriteria hasil akhir fungsional |
| --- | --- | --- | --- |
| G01 | Portal Foundation | Bagian fondasi dari 1 dan 5; FND-01–03 | Login terpadu, onboarding dan approval/rejection, role dan izin, pengelolaan akun dan kredensial, perangkat/sesi, profil dan lifecycle akun berjalan dari awal sampai akhir; Doran melalui port/sandbox development bila provider resmi belum tersedia. |
| G02 | Main App | 2–6 (bagian profil pada G01); MAIN-01–03 | Home/katalog modul, dashboard Admin/Pimpinan, tiket biasa dan login, direct/group chat, lampiran privat, inbox, event/notifikasi dan retry berjalan dengan akses yang tepat; transport Pusher dapat diuji lokal tanpa provider resmi. |
| G03 | ODCS Design | 7–15; DES-01–06 | Request sampai serah terima/rating, kalender/kapasitas/SLA, review dan revisi, perubahan target, urgent, reassign, pembatalan, file privat, cetak/GA, tugas eksternal dan Big Project/milestone berjalan sesuai Guidebook. |
| G04 | ODCS Video dan Foto | 16–22; PRO-01–03 | Brief dan persetujuan, penugasan PIC, naskah/timeline, moodboard, shooting/foto/editing, agenda bersama, versi hasil, review/revisi, serah terima dan catatan publikasi berjalan; kuota hanya jika masuk scope yang disetujui. |
| G05 | Creative Space | 23–26; CSP-01–03 | Direktori/profil/showcase dan histori anggota, assessment bulanan dengan rubrik/presensi dan bukti yang relevan, koreksi/penerbitan serta ringkasan/detail/PDF yang berizin berjalan. |
| G06 | Retail Store | 27–34; RTL-01–04 | Master cabang/vendor, Branding dan kalender pembukaan, pembuatan KV, penugasan Designer/CC, versi dan ACC CEO eksternal, catatan kirim/batal, histori dan laporan performa berjalan. |
| G07 | Form | 35–39; FRM-01–04 | Draft/preview, izin pengelola, penerbitan immutable, respons login/publik, edit sesuai izin, list/filter/ekspor dan histori berjalan; fitur opsional hanya jika disetujui. |

Nomor G01–G07 adalah goal development, **bukan** gate acceptance G1–G8 pada Master Plan. Paket lama 1–39 tetap checklist traceability, termasuk bagian yang sudah diimplementasikan; jangan mengerjakan ulang hanya karena tercantum di daftar. Paket 40–43 masuk tahap selanjutnya. Tugas lintas modul tidak menjadi goal kedelapan: integrasikan ketika modul terkait dikerjakan dan buktikan seluruh integrasi internal pada akhir Milestone 1.

## Definition of Done per goal

Tandai FEATURE COMPLETE hanya bila semua berikut benar:
1. Semua kebutuhan fungsional wajib PRD untuk goal tersebut tercakup. Kebutuhan opsional yang belum diputuskan dicatat, tidak diaktifkan secara diam-diam.
2. Alur utama dan cabang bisnis yang diwajibkan dapat dijalankan end-to-end melalui API development yang terhubung dengan akun dan data operasional, bukan hanya route fixture testing.
3. Persistensi, validasi, transisi status, transaksi, idempotency, histori dan integritas data bekerja sesuai aturan yang relevan.
4. Autentikasi, hak akses, isolasi akun dan akses file/data berfungsi; tidak ada bypass fixture atau pelemahan proteksi untuk mengejar status selesai.
5. Functional test relevan dan satu regresi modul/suite pada penutupan goal lulus, serta integrasi internal yang diperlukan sudah berjalan. Catat command, hasil aktual dan commit.

Status goal hanya NOT STARTED, IN PROGRESS, BLOCKED, FEATURE COMPLETE. Jangan memakai jumlah commit/tes sebagai persentase completion. Jika masih ada fungsi wajib yang belum dibuat, gagal, atau memerlukan keputusan bisnis yang benar-benar menentukan perilaku, goal tetap IN PROGRESS atau BLOCKED. Jangan menandai selesai dengan mock kosong, placeholder atau sekadar tabel/endpoint. Port/adapter yang fungsional dan sandbox representatif boleh membuktikan alur development untuk integrasi eksternal; catat validasi provider resmi secara terpisah sebagai deferred, bukan PASS. Konfigurasi sintetis hanya membuktikan mesin aturan, bukan persetujuan nilai produk. Jangan mengarang kontrak atau kebijakan yang belum disetujui; gunakan konfigurasi eksplisit dan default aman, lanjutkan bagian yang sudah jelas. 

## Cara bekerja

- Mulai dari main terbaru, baca instruksi repository yang berlaku, progress tracker, checklist goal dan bagian Guidebook yang relevan. Rekonsiliasi dengan source/test aktual. Tidak perlu mengulang audit seluruh project tiap kali resume.
- Satu goal aktif utama. Selesaikan workflow modul secara utuh dengan perubahan koheren dalam satu rangkaian, termasuk dependensi bersama yang sungguh diperlukan. Gunakan kembali controller/service/model/schema/tes yang sudah benar; ekstrak logika bersama hanya jika perlu. Jangan membuat lapisan fixture baru untuk fitur yang sudah memiliki implementasi operasional.
- Implementasikan kelompok fungsi terkait, lalu jalankan tes terarah, perbaiki defect dan lanjutkan. Tidak perlu full suite, MySQL rehearsal, audit mendalam, receipt terpisah, atau commit untuk setiap endpoint. Jalankan suite penuh pada penutupan goal, setelah perubahan lintas fondasi yang berisiko, dan pada penutupan milestone; jalankan tes khusus transaksi/constraint lebih awal jika perubahan berisiko. Jangan melewatkan validasi dasar untuk menghemat token.
- Selesaikan semua pekerjaan independen dalam goal sebelum pindah. Bila tersisa blocker eksternal/kebijakan yang nyata, catat tepatnya apa yang diperlukan, dampak, dan bagian yang sudah selesai; pindah ke goal siap berikutnya. Jangan memperluas scope atau berhenti hanya karena satu blocker. Jangan membuat ulang backlog, task registry, gate, atau dokumen baru.
- Satu progress tracker: BACKEND_EXECUTION_PROGRESS.md. Perbarui tabel status goal, ringkasan perubahan, tes aktual, blocker/deferred dan next goal/action pada checkpoint koheren atau akhir sesi. Pertahankan catatan sebelumnya. Commit perubahan koheren; gunakan mekanisme branch/PR Codex jika diperlukan dengan base main. Jangan force push, reset destruktif, atau menimpa kerja lain.
- Untuk efisiensi token, baca dokumen dan source sesuai goal, gunakan hasil pencarian dan tes terarah, hindari mengulang rencana yang sama atau menyalin log panjang ke laporan. Fokus pada implementasi aktual, bukan menghasilkan analisis baru.

## Tiga milestone dan batas selesai

| Milestone | Target | Kapan dikerjakan |
| --- | --- | --- |
| M1 Backend Feature Complete | 7/7 goal FEATURE COMPLETE, semua workflow wajib dan integrasi internal lulus regresi SQLite, API siap digunakan untuk pengembangan frontend; daftar validasi eksternal/deferred eksplisit. | **Sekarang.** Berhenti ketika terpenuhi dan laporkan hasil final. |
| M2 Backend Validated | Full domain/HTTP acceptance MySQL target, regresi dan integrasi lintas modul, perbaikan defect; bukti yang dapat ditelusuri. | Setelah M1, dengan mandat berikutnya. |
| M3 Backend Production Ready | Doran/Pusher resmi, staging, audit keamanan lanjutan, performa, backup/restore, operasi, migrasi data jika disetujui, deployment readiness dan acceptance release. | Setelah M2, dengan akses dan mandat yang sesuai. |

Paket lama 40–43 tidak menjadi syarat M1. Jangan menjalankan full MySQL acceptance, staging, deployment, optimasi performa, audit keamanan mendalam atau drill restore saat mengejar M1. Pertahankan kompatibilitas MySQL pada schema/query baru; verifikasi terarah bila perubahan berisiko tinggi, bukan ritual setiap perubahan kecil. Keamanan dasar, integritas data, tes regresi, dan implementasi integrasi internal tetap wajib.

## Posisi mulai

Checkpoint audit kode: 9c15404. Lanjutkan **G06 Retail Store** dari paket lama 27 (KV Management), karena Branding/katalog sudah tersedia dan ini pekerjaan aktif terakhir. Selesaikan juga laporan performa dan master cabang yang dapat diimplementasikan; provider email dan impor data produksi bukan prasyarat lokal. Jika perlu file privat atau izin bersama, implementasikan bagian shared yang dibutuhkan tanpa memperluas menjadi audit keseluruhan. Setelah G06, pilih goal dengan dependency yang siap (utamakan penutupan fondasi/Main App yang diperlukan lintas modul). Jangan mengulang modul yang sudah memenuhi DoD. Gunakan tabel progress tracker, bukan estimasi historis, untuk menentukan sisa pekerjaan. 

## Lampiran: checklist dan estimasi historis

Bagian di bawah adalah daftar 43 paket pada checkpoint awal. Estimasi 57–88 hari kerja adalah perkiraan developer manusia mencakup staging/acceptance, bukan target waktu Codex atau M1. Pengelompokan tujuh goal mengurangi overhead koordinasi, bukan menghapus pekerjaan fungsional. Tidak ada pengukuran telemetry token/durasi yang membuktikan penghematan aktual.

### 43 paket kerja tersisa (snapshot historis)

Daftar ini memecah pekerjaan tersisa pada checkpoint `9c1540444e92a615ea7e1b5dda8579e00296ca78` menjadi paket implementasi dan pengujian. Nomor paket memudahkan pelacakan. Kolom acuan menunjukkan kebutuhan PRD dan keputusan produk yang berpengaruh. Gunakan [progres eksekusi](BACKEND_EXECUTION_PROGRESS.md) untuk status terbaru dan hasil uji aktual.

Pada checkpoint tersebut, regresi development lulus 118 tes dan 2.459 asersi. SQLite development dan MySQL disposable telah menerapkan 41 migrasi. Bukti MySQL mencakup skema dan beberapa constraint, termasuk konflik timer Design dan ACC Video. Uji HTTP operasional dengan MySQL serta penerimaan G1–G8 masih terbuka.

## Ringkasan estimasi historis

| Area | Paket | Hari kerja |
| --- | ---: | ---: |
| Portal Foundation dan Main App | 6 | 7–11 |
| ODCS Design | 9 | 12–18 |
| ODCS Video dan Foto | 7 | 10–15 |
| Creative Space | 4 | 7–11 |
| Retail Store | 8 | 7–11 |
| Form | 5 | 7–11 |
| Integrasi dan penerimaan | 4 | 7–11 |
| **Total** | **43** | **57–88** |

Estimasi setara dengan sekitar **12–18 minggu untuk satu developer penuh waktu**, atau sekitar **7–11 minggu untuk dua developer** jika modul independen dikerjakan paralel. Estimasi mencakup implementasi, pengujian, perbaikan, dokumentasi, dan verifikasi di staging. Waktu tunggu akses provider, keputusan produk, dan persetujuan penerimaan bisa menambah durasi kalender.

## Portal Foundation dan Main App

| No. | Paket kerja | Bukti yang diperlukan | Acuan |
| ---: | --- | --- | --- |
| 1 | Doran resmi, sesi dan pemulihan akun | Verifikasi login dengan sandbox Doran sesuai kontrak, pemilihan sumber autentikasi, perangkat, cabut sesi, serta perubahan dan pemulihan kredensial sesuai kebijakan yang disetujui. | FND-01–03, OD-03–06 |
| 2 | Katalog dan aktivasi modul | Home dan tautan langsung mengikuti role dan izin terbaru, termasuk ketika status modul berubah. | MAIN-01, OD-02/09 |
| 3 | Dashboard dan audit operasi | Ringkasan Admin dan Pimpinan sesuai cakupan. Pemeriksaan izin dan audit tersedia untuk tindakan administratif atau maintenance yang disepakati. | MAIN-01/03, OD-07–09 |
| 4 | Tiket bantuan biasa | Antrean, satu penanggung jawab aktif, percakapan, pengalihan, buka ulang, dan histori teruji sesuai izin. Jalur tiket login tetap terisolasi. | MAIN-02/03, OD-09 |
| 5 | Lampiran privat | Uji unggah dan unduh lampiran chat, tiket, serta foto profil sesuai kebijakan file dan izin terkini. | FND-03, MAIN-02/03, OD-08 |
| 6 | Pusher dan notifikasi lintas modul | Uji private channel di sandbox resmi, deduplikasi, retry, dan izin saat tujuan notifikasi dibuka. | MAIN-02, OD-07–09 |

## ODCS Design

| No. | Paket kerja | Bukti yang diperlukan | Acuan |
| ---: | --- | --- | --- |
| 7 | Kalender, kategori, spesialisasi dan SLA resmi | Uji pemetaan kategori, kuadran, jatah revisi, kecocokan Designer, libur dan kapasitas dengan konfigurasi yang disetujui. | DES-01–03, OD-10 |
| 8 | Perubahan target setelah ACC | Perubahan target mengikuti persetujuan dan meninggalkan histori tanggal serta keputusan. | DES-01/04, OD-10 |
| 9 | Urgent Request | Uji izin Leader, pengurutan dalam kuadran, interupsi bila diizinkan dan histori tugas terdampak dengan deadline awal terjaga. | DES-04, OD-10 |
| 10 | Reassign Designer | Uji alih penugasan dan pelepasan kapasitas, akses lama dan baru, histori, serta hitung ulang SLA aktif untuk cuti atau sakit. | DES-04, OD-10 |
| 11 | File brief dan output privat | Tautkan file ke versi yang tepat dan uji hak akses saat penugasan berubah. | DES-01/05, OD-08/10 |
| 12 | Cetak dan verifikasi serah terima | Uji jalur Softfile atau cetak melalui GA sesuai kebutuhan, dengan bukti penerimaan sebelum penyelesaian. | DES-05, OD-08/10 |
| 13 | Rating dan laporan tugas pengganti | Verifikasi satu rating untuk pasangan task pengganti dan task asal, dengan keduanya tercatat pada rekap. | DES-05 |
| 14 | Pekerjaan eksternal | Uji alur tugas eksternal dan batas akses bagi Designer yang memperoleh izin khusus. | DES-06, OD-10 |
| 15 | Big Project | Uji pembuatan proyek oleh Manajer atau SPV, milestone yang dapat disesuaikan, serta cakupan akses. | DES-06, OD-10 |

## ODCS Video dan Foto

| No. | Paket kerja | Bukti yang diperlukan | Acuan |
| ---: | --- | --- | --- |
| 16 | Peran PIC dan delegasi akun | Uji penugasan per tahap, cakupan PIC akun sosial, dan pencatatan Pengorder serta pengirim. | PRO-01, OD-11 |
| 17 | Naskah, timeline dan pengesahan produksi | Tugas bergerak dari praproduksi sesuai naskah, timeline, prioritas dan izin PIC dengan mengacu ke brief ber-ACC. | PRO-01, OD-11 |
| 18 | Agenda shooting dan pemotretan | Uji agenda lintas beberapa tugas, beberapa PIC, perubahan jadwal, pembatalan, benturan dan visibilitas agenda Pengorder. | PRO-02/03, OD-11 |
| 19 | Moodboard Foto | Uji versi moodboard, akses Pengorder, ACC dan feedback, serta histori revisi. | PRO-03, OD-11 |
| 20 | Versi hasil, review dan revisi | Uji akses PIC ke file kerja, versi hasil yang immutable, review Manajer sebelum Pengorder, serta jalur revisi. | PRO-01/03, OD-08/11 |
| 21 | Serah terima dan publikasi | Verifikasi penerimaan versi final, akses distribusi privat, dan catatan publikasi yang terpisah dari status produksi. | PRO-01–03, OD-08/11 |
| 22 | Kuota dan alokasi | Jika diaktifkan, uji alokasi atomik pada pengesahan produksi, persaingan slot, pelepasan, dan pemindahan kuota sesuai kebijakan. | PRO-02/03, OD-11 |

## Creative Space

| No. | Paket kerja | Bukti yang diperlukan | Acuan |
| ---: | --- | --- | --- |
| 23 | Profil kerja dan showcase | Uji jabatan, spesialisasi, ketersediaan, foto privat dan publikasi sesuai cakupan profil serta histori keanggotaan. | CSP-01, OD-08/12 |
| 24 | Rubrik, presensi dan bukti ODCS | Verifikasi formula per versi rubrik, data presensi, periode parsial dan sumber bukti per modul. | CSP-02/03, OD-12 |
| 25 | Assessment, koreksi dan penerbitan | Uji pembagian wewenang antarpenilai, batch sesuai izin, koreksi dan penerbitan oleh aktor berwenang. | CSP-02, OD-12 |
| 26 | Rapor dan PDF | Uji batas akses ringkasan, detail dan PDF, serta versi terbit dan bukti yang tetap dapat ditelusuri setelah sumber berubah. | CSP-03, OD-08/12 |

## Retail Store

| No. | Paket kerja | Bukti yang diperlukan | Acuan |
| ---: | --- | --- | --- |
| 27 | Pembuatan tugas KV | Manajer membuat tugas dengan ID cabang, vendor, dan PIC vendor opsional. Pengiriman ulang mengembalikan tugas yang sama. Cabang baru dan tugas tersimpan atomik ketika identitas cabang sudah dikonfirmasi. | RTL-01/03, OD-13 |
| 28 | Penugasan Designer dan CC | Uji satu atau lebih Designer aktif, pembaruan penugasan, akses baca CC dan pencabutan akses ke tugas serta berkas. | RTL-01 |
| 29 | Versi draft dan hasil final KV | Uji penyimpanan dan hak akses file, histori versi, dan akses Leader ke versi yang akan dicatat keputusannya. | RTL-02, OD-08/13 |
| 30 | ACC Draft, Proses Design dan Approve Design | Uji transisi berizin serta pencatatan keputusan CEO di luar Portal pada versi yang tepat, termasuk ketika versi diganti. | RTL-02, OD-13 |
| 31 | Catatan pengiriman, batal dan histori | Catat waktu kirim aktual, perubahan deadline yang diizinkan, pembatalan dengan alasan, histori, dan notifikasi sesuai cakupan. | RTL-02, OD-13 |
| 32 | Penerimaan alur KV | Uji alur dari pembuatan sampai pencatatan pengiriman dan pembatalan, termasuk perubahan penugasan, akses CC dan versi usang. | RTL-01/02 |
| 33 | Master cabang Retail | Integrasikan sumber kode resmi yang disetujui dan uji resolusi kandidat ambigu dengan ID dan histori cabang tetap dapat ditelusuri. | RTL-03, OD-13/15 |
| 34 | Laporan performa KV | Uji izin laporan, histori deadline terbaru, periode pembanding dan ambang perhatian yang disahkan, serta pencatatan tugas batal secara terpisah. | RTL-04, OD-13 |

## Form

| No. | Paket kerja | Bukti yang diperlukan | Acuan |
| ---: | --- | --- | --- |
| 35 | Penerbitan berversi dan izin pengelolaan | Uji izin pemilik, editor dan penerbit, versi terbit immutable, penutupan, serta konflik revisi. | FRM-01, OD-14 |
| 36 | Respons dengan login | Uji satu respons per akun per Form lintas versi, validasi jalur jawaban, dan konfirmasi yang idempoten. | FRM-02, OD-14 |
| 37 | Respons tanpa login | Setelah kebijakan disetujui, uji akses tautan Form terbuka, kontrol penyalahgunaan, dan pengiriman sesuai versi. | FRM-02, OD-14 |
| 38 | Edit respons | Uji hak edit pemilik untuk mode login, revisi pada versi asal, dan siklus token privat apabila disetujui untuk mode publik. | FRM-03, OD-08/14 |
| 39 | Ekspor dan retensi | Uji pembatasan baca dan ekspor, filter, jejak perubahan, serta kebijakan privasi dan retensi. Upload atau notifikasi mengikuti lingkup yang disetujui. | FRM-04, OD-08/14 |

## Integrasi dan penerimaan

| No. | Paket kerja | Bukti yang diperlukan | Acuan |
| ---: | --- | --- | --- |
| 40 | Transaksi domain di MySQL | Jalankan uji HTTP dan transaksi pada engine target yang disetujui. Verifikasi migrasi, constraint, persaingan penulisan dan rollback dengan data uji terisolasi. | P8, OD-07 |
| 41 | Uji lintas modul di staging | Gunakan versi dependency terkunci. Verifikasi akses, deep link, notifikasi dan provider di lingkungan berizin, beserta keputusan clean start, arsip atau impor yang relevan. | P8, OD-02/06/07/15 |
| 42 | Backup, restore dan operasi | Buktikan pemulihan database dan file, serta periksa queue, worker, scheduler, health, monitoring dan rollback sesuai topologi yang disetujui. | P8, OD-07/08 |
| 43 | Penerimaan G1–G8 | Lengkapi regresi API, bukti lintas modul, keamanan dan performa sesuai lingkup. Kaitkan bukti ke commit yang diuji dan catat hasil penerimaan serta blocker. | P8, OD-02/07/08/15 |

## Titik mulai

Checkpoint historis: paket 27 siap dilanjutkan. Untuk eksekusi aktif, gunakan G06 dan metode tujuh goal di bagian atas dokumen ini. Catat progres per goal/checkpoint koheren di dokumen progres, bukan per paket.

## Referensi

- [Handover dan gap implementasi](BACKEND_IMPLEMENTATION_GAP_AND_HANDOVER.md)
- [Master Plan backend](BACKEND_MASTER_PLAN.md)
- [Keputusan terbuka backend](BACKEND_OPEN_DECISIONS.md)
- [Master Guidebook dan PRD Creative Universe](https://github.com/anjskurniawan/project-notes/tree/main/Creative%20Universe)
