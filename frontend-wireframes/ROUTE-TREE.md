# Creative Universe | Route tree dan spesifikasi wireframe

**Scope:** artefak frontend terpisah untuk melihat struktur layar. Low-fidelity, grayscale, data contoh, tanpa API, database, kredensial, login sungguhan, atau tautan ke pekerjaan Kanban backend. Jangan mengubah `C:/laragon/www/apps`. Rute di bawah adalah usulan untuk galeri wireframe, bukan inventaris rute aplikasi berjalan. Tidak ada landing page.

## Dasar penyusunan

- `[P]` Guidebook `project-notes`, revisi `ff29bb1d8f90cd954bc4d67c79c2c7d585333560`, subtree `Creative Universe/`. PRD § Kebutuhan fungsional menetapkan cakupan FND-01–03, MAIN-01–03, DES-01–06, PRO-01–03, CSP-01–03, RTL-01–04, FRM-01–04.
- `[F]` `Fondasi Portal/{Struktur Portal dan Modul,Peran dan Hak Akses,Autentikasi dan Sesi,Onboarding dan Persetujuan Creative,Pengelolaan Akun,Profil Anggota Divisi Creative}.md`. Utamakan aturan proses dan keputusan terbaru; catatan implementasi historis bukan otomatis spesifikasi UI.
- `[M]` `Main App/` serta `Tampilan/Main App/`: Home dan Navigasi, Pengaturan Akun, Messages, Notifikasi, Help and Support, Dashboard Admin, Dashboard Pimpinan. `Tampilan/Main App/Akses Portal/Form Login.md` menjadi acuan dua langkah login.
- `[D]` `Tampilan/ODCS/Pembagian Tampilan ODCS.md`; `ODCS/Design/Alur Design ODCS.md`, `Pengajuan Request Design/`, `Detail Task Design/`. `[V]` `ODCS/Produksi Video dan Foto/`: Workflow, Peran dan Penugasan, Jadwal dan Timeline, Operasional, Kuota, Penyerahan Hasil.
- `[C]` `Creative Space/`: Direktori dan Showcase, Assessment Bulanan, Bukti Pekerjaan, Report Bulanan. `[R]` `Retail Store/`: Alur Tugas KV, Branding dan Timeline, Vendor, Ringkasan Performa. `[T]` `Form/`: Pembuatan dan Penerbitan, Pengalaman Pengisian, Respons dan Akses.
- `[A]` `C:/laragon/www/apps/documentation/{WORKSPACE-PAGE,FRONTEND-STRUCTURE,PRODUCT-CONTEXT,ROLE-CATALOG}.md`, `sub-apps/odcs/INTERFACE.md`, dan `frontend/src/app/`. Ambil pola navbar + Apps launcher, menu akun, shell bersidebar, drawer mobile serta daftar/detail. Jangan mengambil landing, carousel, video, animasi, jargon role lama (`Client`, `Developer`), atau status `Soon` sebagai aturan produk. Nama target: User, Admin, Creative Space.

## 1. Route tree

Cara baca: `R` = halaman atau tujuan navigasi; `S` = subview/state pada halaman (boleh pakai tab atau panel, tidak perlu URL baru); `A` = dialog/aksi yang hanya digambar; `→` = alias atau tautan ke pemilik layar, bukan halaman duplikat. `[FE-nn]` menunjukkan pemilik card. `{id}` dan `{slug}` pakai data sintetis. Semua cabang `R` perlu sketsa; subview, overlay dan state material memakai variasi frame, bukan salinan UI untuk setiap nilai data.

```text
R /                                      [FE-02] Login untuk guest; akun aktif → /home
├─ S Identitas → Kata sandi                satu form, dua langkah, tanpa pemilih sumber
├─ S Kosong · invalid · memproses · kredensial ditolak · layanan gagal · terlalu banyak percobaan
├─ A Bantuan akses / panel info            tombol Laporkan Kendala Login → /help/login
├─ R /login                              alias masuk → /
├─ R /access/devices                     kredensial valid, empat perangkat aktif
│  ├─ S Perangkat, terakhir aktif, pilih salah satu · daftar berubah / tidak tersedia
│  └─ A Konfirmasi ganti sesi / Batal (perangkat lama tetap aktif bila batal)
├─ R /access/status                      akses ditangguhkan / Resign / dibatasi
│  └─ S Alasan penangguhan dan akhir 08.00 WIB jika ada, hanya setelah verifikasi contoh
├─ R /onboarding                         akses terbatas, tanpa shell privat
│  ├─ S Nama saja jika tidak ada prefill → Nama/divisi aktif/WhatsApp
│  ├─ S Konfirmasi pilih Creative atau non-Creative · validasi / kirim gagal
│  └─ R /onboarding/status               menunggu → diterima (Home) / ditolak (tombol Home → Login)
├─ R /help/login                          [FE-02] akses langsung, tanpa sesi
│  ├─ S Ringkasan/uraian, email, WhatsApp · validasi / gagal
│  └─ S Konfirmasi + nomor referensi, tanpa pelacak tiket publik → Login
├─ R /f/{slug}                            [FE-16] tautan pengisian, bukan landing
│  ├─ S Tanpa login → Form terbit aktif | Wajib login → / → kembali, jika memenuhi syarat
│  ├─ S Bagian, pertanyaan, logika, wajib isi; identitas hanya jika ditanyakan
│  ├─ S Sedang kirim / gagal simpan / sudah merespons / berhasil / tutup / tidak tersedia
│  ├─ R /f/{slug}/response/edit            akun pemilik untuk mode Wajib login
│  └─ R /f/{slug}/edit/{editKey}            variasi tautan edit pribadi untuk mode Tanpa login; usulan
├─ R /status/{kind}                       [FE-01] 403 / 404 / tujuan hilang / maintenance
│  └─ S Tidak tersedia sementara / bukan hak akses; CTA Home, Login atau bantuan sesuai konteks
└─ Shell privat                          bukan route; sistem menilai persona dan akses objek simulasi
   ├─ R /home                            [FE-01] Home sesuai peran aktif
   │  ├─ S User / User+HRD / Designer / Video / Content Creator / Video Analyst / SPV / Manajer / Admin
   │  ├─ S Sapaan, pintasan, katalog Apps, item menunggu; tersedia / dimatikan / belum ada modul
   │  └─ A Navbar: Home, Apps, Messages, Notifikasi, menu Akun (Settings, Help, keluar)
   ├─ R /account                         [FE-03] index → /account/profile
   │  ├─ R /account/profile               nama, identitas, divisi, role/status; aturan edit per jenis akun
   │  │  ├─ A Ganti/hapus foto; avatar inisial jika kosong
   │  │  └─ A Ubah divisi sendiri non-Creative → non-Creative aktif saja
   │  ├─ R /account/security              password lokal yang diizinkan; Doran → petunjuk IT, bukan reset lokal
   │  ├─ R /account/devices               perangkat sekarang/lain, terakhir aktif, cabut satu / semua
   │  ├─ R /account/login-activity        histori login pribadi
   │  └─ R /account/preferences          pilihan tampilan sebagai placeholder; kanvas tetap grayscale
   ├─ R /messages                        [FE-04] kotak masuk + ringkasan di navbar
   │  ├─ S Cari / filter Langsung, Grup Design, Tiket, Arsip / indikator belum baca
   │  ├─ A Chat baru + cari kontak (bukan User non-Creative)
   │  └─ R /messages/{threadId}
   │     ├─ S Header dan link objek sumber, histori, composer / baca saja / mengirim / gagal
   │     ├─ S Detail peserta dan media/lampiran sesuai akses
   │     └─ A Senyapkan, arsipkan atau buka kembali percakapan langsung milik sendiri
   ├─ R /notifications                   [FE-04] semua / belum dibaca, status baca, detail ringkas
   │  ├─ A Tandai baca / panel ringkas navbar
   │  └─ → Halaman objek di modul pemilik; fallback tujuan hilang/izin berubah
   ├─ R /help                            [FE-05] panduan dan cara menghubungi dukungan
   │  ├─ R /help/tickets                  Tiket Saya, aktif/selesai, filter dan pencarian
   │  ├─ R /help/tickets/new              fitur terdampak, ringkasan, deskripsi, langkah opsional, satu bukti opsional
   │  ├─ R /help/tickets/{ticketId}       status, petugas, hasil, lampiran privat → thread tiket jika ada
   │  └─ R /help/queue                    antrean kanonis untuk Admin, Manajer, SPV sesuai cakupan
   │     ├─ S Tiket biasa bersama / login baru Admin / login yang dialihkan / penugasan saya / arsip
   │     └─ R /help/queue/{ticketId}      detail petugas dan histori; kontak tiket login hanya yang berhak
   │        └─ A Ambil, minta info, lanjut, selesaikan, alihkan atau buka ulang sesuai izin
   ├─ R /admin                           [FE-06] overview sistem dan akun (Admin)
   │  ├─ S Ringkasan akun, layanan, waktu cek, antrean; gagal / stale / belum dicek / tidak tersedia
   │  ├─ R /admin/activity               filter waktu, aksi, pelaku, target, hasil; detail log tersamarkan
   │  ├─ R /admin/accounts               pencarian, sumber, akses, onboarding, role, divisi
   │  │  └─ R /admin/accounts/{accountId} identitas, role aktif, keanggotaan, izin Sub App, perangkat dan histori
   │  │     └─ A Kelola role, suspend/aktif, resign/reaktivasi, pindah, cabut sesi, koreksi profil,
   │  │          reset lokal dan izin Assessment HRD sesuai target; konfirmasi/dampak; proteksi diri/Admin terakhir
   │  ├─ R /admin/operations             status layanan, hasil pemeriksaan, backup sebagai informasi, riwayat
   │  │  └─ S Maintenance dan tindakan terkontrol (contoh saja); pemulihan; tidak ada terminal bebas
   │  ├─ → /leadership/approvals         jalur Admin untuk penetapan khusus dan antrean yang sama
   │  └─ → /help/queue                   tidak menggandakan tiket
   ├─ R /leadership                      [FE-07] Manajer / SPV Design; akses Admin sesuai cakupan
   │  ├─ R /leadership/decisions         ringkasan dan antrean review, jeda, revisi, onboarding, tiket → objek asal
   │  ├─ R /leadership/approvals         antrean persetujuan Creative
   │  │  └─ R /leadership/approvals/{applicationId}
   │  │     ├─ S Detail pengajuan, status, role tersedia, slot sudah terisi/hasil terkini
   │  │     └─ A Terima/role/konfirmasi atau tolak; slot Manajer/SPV khusus Admin
   │  ├─ R /leadership/team              filter anggota, periode, modul, ringkasan kerja dan keanggotaan
   │  │  └─ R /leadership/team/{memberId} rekam jejak, histori dan link modul
   │  │     └─ A Koreksi profil, suspend, resign/reaktivasi dan pindah divisi sesuai hierarki; target sendiri ditolak
   │  ├─ S Pindahkan User aktif ke Creative bila berwenang; cari target terbatas, pilih role, konfirmasi
   │  ├─ R /leadership/design-settings   kalender libur, SLA kategori, kuota revisi minor
   │  ├─ R /leadership/specializations   daftar penugasan kategori/spesialisasi (cakupan awal, usulan)
   │  └─ → Help queue, ODCS Review, Assessment batch, Retail Performance sesuai izin
   ├─ R /odcs                            [FE-08] masuk ke view berizin; switch sesuai role
   │  ├─ R /odcs/request                 daftar request milik Pengorder atau cakupan khusus pengelola
   │  │  ├─ S Aktif, draft, selesai, batal, perlu tindakan; tujuan utama New Request
   │  │  ├─ R /odcs/request/new          pemilih Design / Video / Foto sesuai hak
   │  │  │  ├─ R /odcs/request/new/design Design → kategori → Designer → brief/deadline → periksa/kirim
   │  │  │  │  ├─ S Kandidat cocok, terbatas atau kosong; beban kerja/antrean/estimasi sebagai contoh
   │  │  │  │  ├─ S Deadline otomatis/manual; kalender tak layak, hari libur, estimasi berubah
   │  │  │  │  └─ S Simpan/pulihkan draft, feedback validasi, rating tertunda menghalangi submit Design baru
   │  │  │  ├─ R /odcs/request/new/video → brief Video/PIC akun [FE-10]
   │  │  │  └─ R /odcs/request/new/photo → kebutuhan Foto produk/model [FE-11]
   │  │  └─ → Detail Design/Video/Foto miliknya; tidak memberi akses ke konsol pelaksana
   │  ├─ R /odcs/design                  [FE-09] workspace Designer, SPV, Manajer, Admin sesuai cakupan
   │  │  ├─ R /odcs/design/tasks         milik saya / cakupan pengawas, antrean Q1–Q4, aktif, due soon, arsip
   │  │  ├─ R /odcs/design/reviews       antrean brief/output dan keputusan Leader sesuai tindakan
   │  │  ├─ R /odcs/design/big-projects/new  Manajer/SPV; milestone dan penutupan di detail
   │  │  └─ R /odcs/design/external/new   hanya Designer berizin kategori eksternal; catat ACC client
   │  ├─ R /odcs/tasks/design/{taskId}   [FE-09] detail kanonis, masuk dari Request/Design/Messages/notifikasi
   │  │  ├─ S Info / Brief / Output / Revisi / Diskusi / Audit Waktu / Riwayat / Aksi
   │  │  ├─ S Kembalikan brief → perbaiki dan kirim ulang; ACC → antrean + grup diskusi
   │  │  ├─ S Mulai → timer → jeda/lanjut → versi hasil → review internal → review Pengorder
   │  │  ├─ S Revisi internal vs minor dalam kuota vs mayor/kuota habis → usul task baru tertaut
   │  │  └─ A Urgent/interupsi, pindah Designer, batal, revisi, deadline baru, handoff, rating 1–5
   │  ├─ R /odcs/production              [FE-10] ringkasan produksi; tidak untuk SPV
   │  │  ├─ R /odcs/production/video     daftar/timeline akun, prioritas, pekerjaan saya dan review Manajer
   │  │  ├─ R /odcs/production/photo     daftar dan antrian Foto [FE-11]
   │  │  ├─ R /odcs/production/calendar  kalender bersama Video/Foto [FE-11]
   │  │  │  └─ R /odcs/production/calendar/{agendaId} sesi, peserta, lokasi, status, satu/banyak task terkait
   │  │  └─ R /odcs/production/video/quotas  panel bila kuota aktif, pengelolaan oleh Manajer [FE-10]
   │  ├─ R /odcs/tasks/video/{taskId}    [FE-10] detail kanonis Pengorder / PIC / Manajer
   │  │  ├─ S Brief + dua ACC versi sama / Timeline + Script / Storyboard / Shooting / Editing
   │  │  ├─ S Review Manajer → Pengorder / versi & feedback / serah terima / histori
   │  │  └─ A Prioritas, alokasi, PIC, revisi, batal, verifikasi final, publikasi terpisah dari Selesai
   │  └─ R /odcs/tasks/photo/{taskId}    [FE-11] detail kanonis Pengorder / PIC / Manajer
   │     ├─ S Brief / Moodboard + versi dan feedback / Agenda / Progres / Hasil / Histori
   │     └─ A ACC moodboard atau revisi; agenda setelah ACC; konfirmasi penerimaan final
   ├─ R /creative-space                  [FE-12] ringkasan dan navigasi sesuai role
   │  ├─ R /creative-space/members       direktori dan showcase ringan (media placeholder)
   │  │  └─ R /creative-space/members/{memberId} profil kerja, spesialisasi, status, histori sesuai izin
   │  ├─ R /creative-space/reports       periode, daftar rapor sesuai cakupan atau ringkasan rekan
   │  │  └─ R /creative-space/reports/{reportId}
   │  │     ├─ S Ringkasan / detail bagian yang berizin / versi terbit / bukti asal
   │  │     └─ A Pratinjau PDF bila berizin; jangan membuat file atau bocorkan bagian lain
   │  └─ R /creative-space/assessment    [FE-13] periode, rubrik, anggota yang layak
   │     ├─ R /creative-space/assessment/{assessmentId} Collaborative / Performance / HRD + presensi
   │     ├─ R /creative-space/assessment/batch           target dan bagian → preview → hasil per baris
   │     └─ A Terbit/pilih yang siap (Manajer), buka koreksi (Admin/Manajer), konflik versi
   ├─ R /retail                          [FE-14] navigasi sesuai izin Retail
   │  ├─ R /retail/kv                    KV ditugaskan / di-CC / cakupan pengelola
   │  │  ├─ R /retail/kv/new             Manajer; vendor wajib, cabang ada/baru, ≥1 Designer, CC opsional
   │  │  └─ R /retail/kv/{kvId}          brief, file, versi ACC, deadline, aktual kirim dan histori
   │  │     └─ A Unggah hasil (Designer ditugaskan), ubah penugasan/CC (Manajer), catat status (Leader)
   │  ├─ R /retail/branding              daftar cabang + timeline pembukaan (scope baca terpisah)
   │  │  ├─ R /retail/branding/new       Manajer, buat cabang
   │  │  └─ R /retail/branding/{storeId} tahap pembukaan, agenda, histori, dan link banyak KV
   │  │     └─ A Kelola jadwal/progres/pembukaan ulang jika berizin; deadline KV tidak ikut bergeser
   │  ├─ R /retail/vendors               daftar referensi vendor; kontak PIC hanya dalam cakupan
   │  ├─ R /retail/performance           periode, tepat waktu/terlambat, batal terpisah, drill-down bila berizin
   │  └─ R /retail/access                Manajer, izin lihat Branding dan Performance per akun terpisah
   └─ R /forms                           [FE-15] daftar draft/terbit/tutup yang boleh dikelola
      ├─ R /forms/new                    Admin, Manajer, SPV membuat draft
      └─ R /forms/{formId}               overview, versi, tautan pengisian, peran khusus Form
         ├─ R /forms/{formId}/edit       builder pertanyaan/bagian/aturan/logika, konflik versi
         ├─ R /forms/{formId}/preview    preview responden; tidak ada respons tercatat
         ├─ R /forms/{formId}/settings   mode login, hak edit jawaban, akses editor dan pengelola
         ├─ R /forms/{formId}/responses filter versi/waktu, akses ekspor CSV terpisah (placeholder)
         │  └─ R /forms/{formId}/responses/{responseId} jawaban dan definisi versi asal, tanpa identitas ekstra
         └─ A Terbit, bagikan tautan, tutup, draft versi berikutnya sesuai kepemilikan/izin
```

## 2. Home, menu, dan pembeda tiap persona

Tidak ada URL Home per role. Role aktif memilih isi `/home`, sedangkan penugasan/kepemilikan menentukan isi daftar dan CTA. Pengorder, Designer yang ditugaskan, Editor, PIC, CC, pemilik Form, dan responden adalah relasi ke objek, bukan role portal baru. Gunakan varian ketika CTA, bagian, atau cakupan data berubah; jangan gandakan frame hanya untuk mengganti label role. `[F][M][D][V][C][R][T]`

| Persona | Prioritas Home | Tampil dan batas utama |
| --- | --- | --- |
| Guest | Login dua langkah | Bantuan kendala login dan tautan Form terbit Tanpa login; tidak melihat launcher, ODCS atau dashboard. |
| Onboarding belum lengkap | Form onboarding | Hanya formulir sendiri, status sesuai langkah, bantuan login dan keluar; rute privat kembali ke gate yang tepat. |
| Pemohon Creative menunggu | Status dan instruksi menghubungi Leader | Tidak ada kontak personal Leader, batal, ubah divisi, Home privat atau notifikasi portal. |
| User | Sapaan, Apps yang boleh dibuka, tindakan menunggu | Request sendiri jika berizin; Settings sendiri, Tickets sendiri; membalas chat yang ada, tanpa Chat Baru. Retail hanya sesuai CC atau izin baca. |
| User + izin Assessment HRD | **Home User**, tambah pintasan Assessment HRD | Presensi/bagian HRD dalam cakupan, bukan dashboard tim, Report peer/detail/PDF atau penerbitan. User divisi HRD tanpa izin tidak punya pintasan. |
| Creative Designer | Antrean dan task aktif Design sendiri | Design sesuai spesialisasi/penugasan; task eksternal hanya izin kategori; Retail KV ditugaskan dapat unggah hasil, tidak ubah status; Creative Space dan rapor sesuai scope. |
| Creative Video | Shooting atau Editing berikutnya | Produksi sesuai PIC; agenda/footage atau kirim versi review ketika ditugaskan; tidak auto-ACC Manajer. |
| Content Creator | Storyboard, talent, atau sesi yang ditugaskan | Produksi sesuai PIC; hanya bagian yang ditugaskan, bukan otomatis editor/approver. |
| Creative Video Analyst | Script dan timeline yang ditugaskan | Produksi; fokus Scriptwriter bila ditugaskan, tidak otomatis punya izin editing/review Manajer. |
| SPV Creative Designer | Antrean keputusan Design/onboarding dan Dashboard Pimpinan | Switch Request/Design saja, konsol Produksi ditolak; bisa menjadi Designer pada task tertentu; Assessment Designer sesuai periode/izin; lihat Retail timeline/performa; tiket login hanya yang dialihkan. |
| Manajer Creative Production | Review lintas Creative, persetujuan Video/onboarding, Dashboard Pimpinan | Request/Design/Produksi; prioritas/PIC/ACC Video; kelola KV, CC dan Branding; terbitkan rapor; tidak menetapkan slot Manajer/SPV atau memberi izin HRD. |
| Admin | Dashboard Admin, status layanan dan antrean | Tiga view ODCS, pengelolaan akun, audit, tiket login dan izin Assessment HRD; slot Manajer/SPV; role teknis tidak otomatis menjadi aktor SOP bisnis (mis. penerbit rapor, ACC Video, pembuat KV). |
| Responden luar | Tidak punya Home | Hanya tautan Form aktif dalam mode Tanpa login dan edit pribadi bila aktif; tidak melihat daftar respons. CEO juga bukan persona portal untuk ACC KV. |

### Pembeda pada objek dan aksi

| Konteks | Varian wajib |
| --- | --- |
| Akun sendiri vs akun kelolaan | User non-Creative dapat edit nama sendiri (validasi) dan pindah antardivisi non-Creative aktif. Creative: nama baca-saja, WhatsApp dapat diedit. Identitas Doran: username, email baca-saja, tanpa kontrol password lokal. Foto bisa diganti/hapus oleh pemilik aktif. WhatsApp anggota tidak muncul pada direktori umum. |
| Hierarki pengelolaan | Admin menangani User biasa dan hierarki Creative. Manajer menangani SPV/Creative Agent untuk pindah keluar, suspend, resign; SPV menangani Creative Agent. Pemindahan User aktif ke Creative oleh yang berwenang langsung, tidak kembali ke onboarding. Reaktivasi mantan Manajer hanya Admin; mantan SPV Manajer/Admin; Agent mengikuti hierarki. Bedakan akses, onboarding, role dan keanggotaan. |
| Penugasan dan pengawasan | Designer bukan pemilik aksi jika task milik orang lain. Grup task Design aktif setelah ACC brief; Pengorder+Designer boleh kirim, Leader pengawas baca-saja. Pada SPV yang jadi Designer, representasikan izin pelaksana dan review internal sebagaimana sumber. Manajer mengambil review internal pengganti ketika SPV cuti/sakit. |
| Video dan Foto | Pisahkan view kerja produksi dari detail milik Pengorder. Dua ACC brief Video untuk versi yang sama; revisi dari Manajer kembali ke Editor, revisi Pengorder mengikuti jalur dari shooting sesuai tabel SOP. Foto: moodboard ACC Pengorder menjadi gate jadwal; agenda bisa mencakup beberapa task. |
| Assessment/rapor | SPV mengisi Collaborative/Performance Designer. Manajer mengisi peran lain (termasuk SPV), bisa melengkapi/koreksi Designer dengan alasan, dan satu-satunya penerbit. Manajer bukan subjek. Admin atau akun berizin mengisi HRD; Admin/Manajer boleh buka koreksi. Rapor rekan hanya ringkasan terbit; detail, histori, PDF dibedakan. Nol ≠ belum dinilai. |
| Retail | Manajer buat KV serta kelola vendor yang dipakai, assignee, CC, branding dan izin lihat; SPV lihat timeline/performa sesuai aturan; Designer yang ditugaskan unggah hasil, CC baca saja. Leader yang berwenang mencatat ACC CEO di luar portal, tahap dan email aktual; scope rinci keputusan status tidak ditebak. |
| Form | Admin/Manajer/SPV boleh *membuat*. Editor terdelegasi, penerbit/pemilik, pembaca respons, eksportir, dan responden dibedakan. Model pemilik terbit/tutup adalah rancangan awal; balasan versi lama tetap dirender menurut definisi awal, bukan draft aktif. |

## 3. Gate dan lintas layar

1. **Guest pada root:** render Login langsung. `/login` alias, bukan landing lain. Guest pada deep link privat masuk ke Login; setelah masuk, utamakan status akses/onboarding, lalu hanya pulihkan tujuan simulasi yang masih sah. Bila tidak, kembali ke Home/modul dengan keterangan singkat. Jangan ulang submit otomatis.
2. **Akses dan sesi:** perangkat kelima → pilih perangkat atau batal. Belum onboarding → form; non-Creative sukses → Home User; Creative → status pending; approved → langsung Home; rejected → pesan dan Home menuju Login; percobaan berikutnya mulai formulir baru. Perubahan role pada sesi aktif → Home role baru. Perubahan izin saja → evaluasi ulang detail/aksi, tanpa membuka informasi yang sudah tidak boleh dibaca.
3. **Sumber objek tunggal:** notifikasi, agenda, grup Design dan tiket membuka detail yang sama. Setelah tiket selesai, thread biasa baca-saja; pengalihan mengganti petugas, bukan tiket/thread baru. Tiket login bukan chat portal dengan pelapor guest.
4. **Kosong atau gagal bukan akses:** loading, no-data, no permission, not found, stale, maintenance dan modul belum tersedia dibedakan. Sembunyikan modul yang belum dirilis/di luar izin; yang biasa diizinkan tetapi dimatikan boleh terlihat tanpa aksi aktif. Tampilkan versi lama hanya bila histori atau arsip memang berizin.
5. **Dua pengecualian tanpa login:** form laporan kendala login dan tautan Form terbit mode Tanpa login (plus edit privat bila diizinkan). Form Wajib login kembali ke tautan asal setelah gate yang sah; satu respons per akun per Form serta edit respons lama jika opsi aktif.
6. **Pemisahan aksi dan rute:** kontrol status hanya label/dialog contoh. Tidak ada request jaringan, auth, storage kredensial, upload/download asli, perhitungan SLA, kuota, email, PDF, CSV, atau realtime. Tidak ada akses yang diproklamasikan aman hanya karena menu disembunyikan dalam mockup.

## 4. Kriteria wireframe semua kartu

| Ukuran review | Perilaku |
| --- | --- |
| Mobile 390 px (cek minimum 320 px) | Satu kolom. Sidebar jadi drawer; list/detail menjadi navigasi dua layar dengan Back. Tabel jadi baris bertumpuk atau scroll lokal berlabel bila relasi kolom penting. Aksi utama dekat konten, sekunder di menu. Tidak ada horizontal overflow pada body. |
| Desktop 1440 px | Navbar + sidebar jika dibutuhkan. Form sempit tetap terbaca, daftar/detail atau kerja dua panel hanya bila ada manfaat. Tab/detail utama tetap terlihat. |
| Large desktop 1920 px | Shell bertambah ruang, bukan membesarkan semuanya. Tabel/timeline memanfaatkan lebar; form/tulisan menjaga batas baca. Kolom konteks tambahan boleh ada, tetapi bukan syarat melihat aksi penting. |

Monokrom hitam/putih/abu, border sederhana, teks sistem, placeholder persegi; tanpa ilustrasi, logo final, foto asli, gradien, animasi, desain visual atau produksi. Status selalu diberi label teks, tidak dibedakan hanya dengan tone abu. Elemen presentasi untuk review boleh berupa HTML statis offline dengan klik/anchor dasar dan selector persona demo terpisah dari shell produk. Satu surface review yang memetakan seluruh rute/varian; jangan membangun router aplikasi sungguhan, autentikasi atau persistence. Bukti tiap kartu: screenshot contoh dari tiga lebar + catatan varian/asumsi; cek minimum dan kedua sisi perubahan layout untuk pola yang berubah. Kartu penutup memeriksa semua cabang, role, state dan kontrol tanpa request eksternal.

## 5. Yang belum ditetapkan sebagai kebijakan

- Isi prioritas panel Home, navigasi default role, dan placement toolbar merupakan rekomendasi wireframe, bukan keputusan bisnis. `/home`, alias dan nama slug adalah usulan UX baru.
- Detail presisi aksi Video berdasarkan PIC/tahap, siapa pengawas status Retail tertentu, cakupan tema/preferensi, isi metrik dan tata kelola Form yang masih terbuka: tampilkan varian contoh yang jelas sumbernya dan tandai tidak tersedia bila ambigu. Jangan memberi role akses tambahan dari mockup.
- Slot, penangguhan, pemulihan perangkat, koreksi rapor, resubmit dan status tujuan hanya sketsa peristiwa, bukan kebijakan sinkronisasi, data, atau sistem yang berjalan.
- Untuk konflik dokumen, pakai keputusan proses yang eksplisit (misalnya perpindahan User aktif ke Creative oleh yang berwenang tanpa onboarding baru), bukan contoh implementasi lama. Soal alasan penolakan awal: pesan kepada pemohon tidak menjanjikan alasan; jangan mewajibkan kolom alasan di sketsa pemeriksa sebelum konsisten di sumber.
