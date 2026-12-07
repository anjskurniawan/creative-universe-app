# Progres Eksekusi Backend Creative Universe

## Status aktif | Milestone 1: Backend Feature Complete

Mandat eksekusi: [workflow tujuh goal](BACKEND_REMAINING_WORK.md). Baseline audit implementasi 9c15404, 6 Desember 2026. 118 tes / 2.459 asersi dilaporkan lulus, 41 migrasi. Tidak ada goal yang sudah terbukti memenuhi seluruh DoD. Angka 0/7 bukan ukuran volume pekerjaan yang selesai.

| Goal | Status | Sisa utama / posisi |
| --- | --- | --- |
| G01 Portal Foundation | IN PROGRESS | Kebijakan akun/akses yang tersisa, integrasi port Doran dan lifecycle operasional; verifikasi provider resmi ditunda. |
| G02 Main App | IN PROGRESS (aktif) | Katalog modul, dashboard, tiket biasa, file privat dan integrasi notifikasi. |
| G03 ODCS Design | IN PROGRESS | Perubahan target, urgent, reassign, file/serah terima/rating, external task, Big Project. |
| G04 ODCS Video dan Foto | IN PROGRESS | PIC, praproduksi, moodboard, agenda, workflow produksi/revisi/serah terima. |
| G05 Creative Space | IN PROGRESS | Profil kerja, assessment, rubrik/presensi/bukti, rapor/PDF. |
| G06 Retail Store | FEATURE COMPLETE | Alur KV, Branding, kalender, akses, notifikasi dan laporan berjalan pada API development. Kebijakan file resmi dan integrasi eksternal tercatat sebagai deferred. |
| G07 Form | IN PROGRESS | Publish, response login/publik, edit, izin, filter/ekspor. |

**Goal selesai: 1/7.** Pekerjaan aktif beralih ke G02 Main App karena penerimaan penuh G01 memerlukan OD-05 tentang toleransi salah ketik nama dan katalog resmi. G01 belum selesai; sisa pengelolaan akun/onboarding dan kebijakan lokal tetap terbuka. Catatan historis berikut tetap dipertahankan.

### G01 checkpoint foto profil akun

Baseline `d27daeb`. Akun Portal yang onboarding-nya selesai dapat membaca, mengganti dan menghapus foto profil sendiri melalui API development. Foto tersimpan privat pada database dengan hash integritas; penggantian yang gagal mempertahankan foto sebelumnya, dan penghapusan berulang aman. Perubahan dicatat pada audit akun. Fixture tetap terpisah. Referensi: FND-03 dan Guidebook *Pengelolaan Akun*, bagian foto profil.

Migrasi SQLite development berhasil. Pint lulus untuk empat berkas, tes terarah lulus **2 tes / 66 asersi**, dan regresi penuh PHP 8.5.13/SQLite lulus **122 tes / 2.649 asersi**. Implementasi development menerima JPEG dan PNG seperti fixture yang ada; kebijakan ukuran, format dan retensi resmi masih menunggu OD-08. Akses foto anggota lain sesuai izin, integrasi profil Creative Space, dan sisa lifecycle Portal belum selesai. G01 tetap **IN PROGRESS**.

Lanjutan integrasi menampilkan tautan foto pada direktori dan showcase Creative Space hanya jika foto tersedia. Pengunduhan memakai pemeriksaan role dan keanggotaan aktif yang sama dengan showcase, serta memeriksa integritas foto. Akses hilang setelah anggota keluar; foto tetap privat untuk role di luar cakupan direktori. Tes terarah akun dan Creative Space lulus **2 tes / 89 asersi** pada PHP 8.5.13, termasuk akses ditolak dan anggota tidak aktif. G01 tetap **IN PROGRESS**; kebijakan file resmi dan sisa lifecycle Portal tetap terbuka.

Perubahan role di dalam Creative kini mengikuti hierarki pengelolaan dan pemeriksaan slot yang sudah berlaku. Transaksi mengakhiri keanggotaan role lama, membuka histori role baru, mengubah akses sesi aktif dan mencatat pelaku serta alasan. Percobaan mengubah diri sendiri, melewati hierarki atau mengisi slot pimpinan yang terpakai ditolak; retry role yang sama tidak menggandakan histori. Referensi FND-03 dan *Pengelolaan Akun*, bagian Hierarki perubahan role. Pint lulus dan tes perubahan role, perpindahan divisi, serta resign/reaktivasi lulus **3 tes / 104 asersi** pada PHP 8.5.13. G01 tetap **IN PROGRESS**; penanganan pekerjaan aktif ketika role berubah tetap mengikuti kebijakan handoff modul yang terkait.

Admin lokal kini dapat mengoreksi nama resmi User non-Creative aktif dengan alasan, histori nilai sebelum/sesudah dan retry tanpa duplikasi audit. Anggota Creative tetap memakai jalur koreksi Leader. Referensi FND-03, *Pengelolaan Akun* dan *Peran dan Hak Akses*. Pint lulus dan tes koreksi nama, pengaturan akun, serta perubahan role lulus **3 tes / 90 asersi** pada PHP 8.5.13. Aturan pembandingan nama ringan dengan acuan pada onboarding dan edit mandiri masih memerlukan keputusan OD-05: implementasi saat ini mengharuskan nama awal Doran sama persis dan belum memvalidasi kemiripan edit User. G01 tetap **IN PROGRESS**.

Direktori pengelolaan akun development dan detail akun kini tersedia untuk Admin serta Leader sesuai hierarki tindakan akun. Pencarian mendukung nama atau username, daftar tidak memuat kontak, detail membatasi kontak ke pengelola berwenang, dan akun resign tetap ditemukan untuk reaktivasi. Status pembatasan dibaca saat detail dibuka. Ini mencakup akun sandbox Doran dengan onboarding selesai; pengelolaan Admin lokal lain dan filter tambahan masih terbuka. Referensi FND-03, *Pengelolaan Akun* dan *Peran dan Hak Akses*. Pint dan tes direktori, koreksi nama, serta resign/reaktivasi lulus **3 tes / 91 asersi** pada PHP 8.5.13. G01 tetap **IN PROGRESS**.

Detail akun dilengkapi histori tindakan administratif dan perubahan akses, masing-masing dipaginasi dan dibatasi hierarki pengelolaan terkini. Histori menampilkan aktor, alasan, waktu dan nilai perubahan yang tersimpan tanpa mencakup kredensial. Referensi FND-03 dan *Pengelolaan Akun*, bagian Perubahan, pencabutan, dan pemulihan. Pint dan tes direktori/histori, koreksi nama, serta resign/reaktivasi lulus **3 tes / 100 asersi** pada PHP 8.5.13. G01 tetap **IN PROGRESS**.

Direktori akun yang onboarding-nya selesai mendukung filter gabungan role, divisi dan status aktif/ditangguhkan/resign. Penangguhan berjadwal yang telah melewati waktu berakhir dihitung sebagai aktif meski belum dibuka melalui detail. Filter tetap tunduk pada hierarki; role di luar cakupan tidak menampilkan akun. Referensi FND-03 dan *Pengelolaan Akun*, bagian pengelolaan akun. Pint dan tes direktori serta resign/reaktivasi lulus **2 tes / 95 asersi** pada PHP 8.5.13. Filter onboarding dan pengelolaan Admin lokal lain masih terbuka. G01 tetap **IN PROGRESS**.

Admin lokal kini dapat mengubah password sendiri melalui sesi Portal terpadu dengan password lama, pemeriksaan batas yang sama seperti jalur Admin development, dan layanan rotasi kredensial yang sudah ada. Aksi tetap memerlukan opt-in `development_password_change`, guard loopback SQLite dan pembatas percobaan; rotasi mencabut seluruh sesi dan mencatat audit. Akun Doran ditolak. Referensi FND-03 dan *Autentikasi dan Sesi*, bagian Pengelolaan kredensial dan audit. Pint dan tes Portal, regresi Admin serta contention perangkat lulus **17 tes / 217 asersi** pada PHP 8.5.13. Kebijakan password resmi dan pemulihan Admin lain tetap terbuka; G01 masih **IN PROGRESS**.

Admin lokal dapat mencabut seluruh sesi perangkat dan token Portal akun sandbox Doran yang dikelola dengan alasan dan audit atomik. Retry tanpa sesi/token yang tersisa tidak menggandakan audit; akun tetap dapat login kembali jika aksesnya masih aktif. Referensi FND-03 dan *Pengelolaan Akun*, bagian Pengelolaan akun melalui terminal. Pint serta tes pencabutan, pengaturan akun dan contention perangkat lulus **4 tes / 103 asersi** pada PHP 8.5.13. Pengelolaan akun Admin lain tetap terbuka; G01 masih **IN PROGRESS**.

Pencabutan kredensial bersama kini juga dipakai saat logout semua perangkat, penangguhan, dan resign: sesi perangkat, token Sanctum milik akun dan remember token dicabut dalam transaksi tindakan. Tes sintetis membuktikan token akun lain tetap ada dan token akun resign maupun logout terhapus. Referensi FND-03, *Autentikasi dan Sesi* serta *Pengelolaan Akun*. Pint dan tes logout, resign, pencabutan Admin serta contention perangkat lulus **5 tes / 143 asersi** pada PHP 8.5.13. G01 tetap **IN PROGRESS**.

Koreksi format nama berdasarkan acuan kini menerima perubahan kapitalisasi, spasi dan tanda baca, baik saat onboarding dengan nama Doran maupun edit mandiri User. Nama yang berbeda ditolak dan Admin tetap dapat mengoreksi perubahan nama resmi lewat jalur administratif. Aturan ini konservatif: salah ketik huruf belum diterima sampai ambang OD-05 ditetapkan, dan pengisian awal tanpa nama acuan belum memiliki kebijakan validasi nama rinci. Referensi FND-03 dan *Pengelolaan Akun*, bagian Validasi perubahan nama profil. Pint serta tes onboarding, pengaturan akun dan koreksi Admin lulus **4 tes / 96 asersi** pada PHP 8.5.13. G01 tetap **IN PROGRESS**.

Admin lokal dapat mereset password Admin development lain dengan alasan dan audit, melalui opt-in perubahan password yang sama. Reset menolak diri sendiri, memeriksa identitas lokal tunggal dan role Admin, lalu mencabut kredensial target secara atomik. Pemulihan Admin terakhir tetap melalui jalur operator yang tersedia. Referensi FND-03 dan Autentikasi dan Sesi. Pint dan tes reset/rotasi Portal serta regresi Admin lulus **16 tes / 190 asersi** pada PHP 8.5.13. G01 tetap **IN PROGRESS**.

Direktori Admin lokal development tersedia melalui sesi Portal khusus Admin, dengan pencarian nama/username dan hasil tanpa kredensial. Direktori mendukung pemilihan target pemulihan password. Referensi FND-03 dan Pengelolaan Akun. Pint dan tes direktori akun serta reset Admin lulus **2 tes / 75 asersi** pada PHP 8.5.13. G01 tetap **IN PROGRESS**.

Profil Admin lokal kini dapat diperbarui melalui sesi Portal terpadu sebagaimana kemampuan profil Admin development yang sudah tersedia. Hanya nama yang dapat diubah dan audit memakai sumber lokal; kolom role/kredensial ditolak. Referensi FND-03 dan Pengaturan Akun. Pint dan regresi profil Portal/Creative Space lulus **3 tes / 135 asersi** pada PHP 8.5.13. G01 tetap **IN PROGRESS**.

Regresi checkpoint fondasi pada `00832d4` lulus **129 tes / 2.837 asersi** menggunakan `vendor/bin/phpunit --do-not-cache-result`, PHP 8.5.13 dan SQLite. Respons profil akun kemudian dilengkapi `photo_url` privat bila foto tersedia, atau null jika belum ada; Pint dan tes foto/pengaturan akun lulus **2 tes / 73 asersi**. G01 tetap **IN PROGRESS** dengan OD-05 untuk toleransi salah ketik, serta sisa pengelolaan akun/onboarding yang belum selesai.

Histori pengelolaan kini dapat dibaca Admin lokal untuk target Admin development, termasuk alasan dan pelaku reset password. Role lain tetap ditolak. Referensi FND-03 dan Pengelolaan Akun. Pint serta tes histori/reset dan direktori akun lulus **2 tes / 80 asersi** pada PHP 8.5.13. G01 tetap **IN PROGRESS**.

Cabang kegagalan audit reset Admin terverifikasi: transaksi mengembalikan hash semula, sesi target tetap aktif, dan event sukses tidak tersimpan. Pint serta tes reset dengan kegagalan audit sintetis lulus **1 tes / 26 asersi** pada PHP 8.5.13. G01 tetap **IN PROGRESS**.

Koreksi nama Creative kini menerima Admin sesuai kewenangan sistem pada Guidebook; hierarki Manajer/SPV dan larangan edit mandiri tetap diuji. Referensi FND-03 serta Peran dan Hak Akses bagian profil Creative. Pint dan tes direktori/profil Creative lulus **1 tes / 70 asersi** pada PHP 8.5.13. G01 tetap **IN PROGRESS**.

Pilihan divisi pada Pengaturan Akun kini dibaca melalui API sesi sendiri, khusus User Doran non-Creative, dengan hanya divisi aktif selain Creative. Setelah role berubah menjadi Creative, endpoint langsung menolak sesi yang sama. Sumber kode resmi dan otoritas pemeliharaan katalog tetap OD-05. Referensi FND-03 dan Pengelolaan Akun bagian Divisi. Pint dan tes perpindahan divisi lulus **1 tes / 46 asersi** pada PHP 8.5.13. G01 tetap **IN PROGRESS**.

### G02 checkpoint tiket bantuan biasa

Intake dan daftar tiket milik pelapor tersedia melalui sesi Portal yang onboarding-nya selesai, memakai tabel operasional terpisah dari fixture dan tiket login. Retry UUID dengan isi sama memakai tiket yang sama; perubahan payload menghasilkan konflik. Referensi MAIN-02/03, Help and Support. Pint dan tes intake/isolasi lulus **1 tes / 15 asersi** pada PHP 8.5.13. Berikutnya detail berizin, antrean petugas, pengambilan atomik dengan chat, status, pengalihan/reopen, lampiran dan notifikasi. G02 tetap **IN PROGRESS**.

Detail tiket biasa dan antrean bersama Admin/Manajer/SPV tersedia, dengan filter status/pencarian nomor atau ringkasan. Pelapor hanya melihat detail miliknya; catatan internal disembunyikan dan akun lain menerima 404. Referensi MAIN-02/03 dan Help and Support. Pint serta tes intake/detail/antrean lulus **1 tes / 25 asersi** pada PHP 8.5.13. Berikutnya pengambilan atomik dengan percakapan operasional dan transisi status. G02 tetap **IN PROGRESS**.

Pengambilan tiket biasa oleh petugas selain pelapor membuat penugasan, satu percakapan support operasional dan histori dalam transaksi yang sama. Retry petugas yang sama membaca percakapan tersimpan. Akses Messages mengikuti pelapor dan penanggung jawab dengan role terkini. Pint dan tes tiket/direct messages lulus **2 tes / 81 asersi** pada PHP 8.5.13. Referensi MAIN-02/03 dan Help and Support. Selanjutnya cabang kegagalan transaksi, konflik petugas, status serta notifikasi tiket. G02 tetap **IN PROGRESS**.

Penanggung jawab aktif dapat memindahkan tiket antara Diproses/Menunggu Informasi atau menyelesaikannya dengan catatan publik. UUID aksi menyimpan keputusan untuk retry tanpa menggandakan histori; chat selesai menolak pesan baru. Referensi MAIN-02/03 dan Help and Support. Pint dan tes alur tiket lulus **1 tes / 35 asersi** pada PHP 8.5.13. Notifikasi tiket, penanda balasan, pengalihan/reopen dan lampiran masih terbuka; G02 tetap **IN PROGRESS**.

Detail tiket Menunggu Informasi kini menandai apakah pelapor sudah membalas sejak permintaan informasi terakhir. Snapshot ID pesan mencegah pesan lama dihitung sebagai jawaban baru, termasuk bila timestamp sama. Referensi MAIN-02/03 dan Help and Support. Pint dan tes alur tiket lulus **1 tes / 41 asersi** pada PHP 8.5.13. G02 tetap **IN PROGRESS**.

Klaim dan perubahan status tiket kini membuat notifikasi persisten bagi pelapor melalui inbox/delivery yang tersedia, tanpa isi laporan atau kontak. Kunci event mencegah duplikasi pada retry dan pembukaan tujuan memeriksa izin detail terkini. Referensi MAIN-02/03 dan Help and Support. Pint dan tes tiket/notifikasi lulus **2 tes / 89 asersi** pada PHP 8.5.13. G02 tetap **IN PROGRESS**.

Admin dapat mengalihkan tiket aktif atau membuka ulang tiket selesai dengan petugas aktif, alasan dan ringkasan internal. Percakapan tetap sama; akses petugas lama mengikuti penanggung jawab terkini dan notifikasi diberikan kepada penerima. UUID/payload aksi mencegah pengulangan perubahan. Referensi MAIN-02/03 dan Help and Support. Pint dan tes alur tiket termasuk reopen/pergantian petugas lulus **1 tes / 51 asersi** pada PHP 8.5.13. Permintaan pengalihan oleh petugas, lampiran dan regresi penutupan masih terbuka; G02 tetap **IN PROGRESS**.

Petugas aktif dapat meminta pengalihan dengan alasan/ringkasan internal dan UUID idempoten. Penanggung jawab serta status tetap berlaku sampai Admin mengambil tindakan; Admin aktif lain mendapat notifikasi. Referensi MAIN-02/03 dan Help and Support. Pint dan tes alur tiket lulus **1 tes / 56 asersi** pada PHP 8.5.13. G02 tetap **IN PROGRESS**.

Intake tiket biasa menerima satu bukti privat maksimal 20 MiB sesuai Help and Support. Development menyimpan isi pada database dengan hash; unduhan memeriksa izin detail dan integritas, memakai attachment/octet-stream. Retry memeriksa nama dan isi file. Referensi MAIN-02/03; kebijakan penyimpanan resmi tetap OD-08. Pint dan tes alur tiket/file lulus **1 tes / 61 asersi** pada PHP 8.5.13. G02 tetap **IN PROGRESS**.

Regresi integrasi setelah fitur tiket lulus **130 tes / 2.923 asersi** (`vendor/bin/phpunit --do-not-cache-result`, PHP 8.5.13/SQLite). Skenario kegagalan pembukaan chat membuktikan penugasan, conversation dan histori klaim di-rollback bersama. Pint lulus dan lima migrasi tiket `094500`–`094900` berhasil diterapkan pada database development terisolasi. G02 tetap **IN PROGRESS**; berikutnya filter/penugasan antrean lengkap, konteks objek, panduan, lampiran Messages dan dashboard/katalog modul.

Tiket Saya mendukung filter status serta pencarian nomor/ringkasan dalam cakupan pelapor sendiri. Antrean petugas mendukung assigned_to_me untuk penugasan saat ini. Referensi MAIN-02/03 dan Help and Support. Pint dan tes alur/filter tiket lulus **1 tes / 71 asersi** pada PHP 8.5.13. G02 tetap **IN PROGRESS**.

Messages operasional menerima satu lampiran privat per pesan dengan teks opsional, batas 20 MiB dan format baseline Guidebook. Retry membandingkan teks/nama/hash/isi; unduhan mengikuti izin percakapan terkini dan memeriksa integritas. Tes membuktikan pelapor tiket dapat mengunduh dan petugas lama ditolak. Referensi MAIN-02, Percakapan Langsung dan Grup Task. Pint dan tes tiket/direct chat lulus **2 tes / 127 asersi** pada PHP 8.5.13. Metadata/media panel dan pengujian format tambahan masih terbuka. G02 tetap **IN PROGRESS**.

Histori pesan menyertakan metadata lampiran melalui satu query batch, dan daftar media percakapan tersedia dengan paginasi. Metadata berisi nama, ukuran byte dan tautan unduh tanpa isi file, mengikuti izin baca Messages terkini. Referensi MAIN-02, Percakapan Langsung dan Grup Task. Pint dan tes tiket/direct chat lulus **2 tes / 131 asersi** pada PHP 8.5.13. G02 tetap **IN PROGRESS**.

Ringkasan tiket operasional untuk dashboard Admin/Pimpinan tersedia melalui API, dengan hitungan per status, penugasan aktif sendiri dan tautan antrean. Tiket login memakai scope LoginTicketAccess yang sama dengan antrean sehingga Leader hanya menghitung penugasannya. Referensi MAIN-01/03 dan Dashboard Admin/Pimpinan. Pint serta tes tiket biasa/login lulus **2 tes / 141 asersi** pada PHP 8.5.13. Ini belum mencakup seluruh dashboard, health checks, aktivitas dan katalog modul; G02 tetap **IN PROGRESS**.

Tiket biasa dapat menyimpan konteks percakapan yang boleh dibaca pelapor. Detail memeriksa ulang izin konteks dan hanya memberi tujuan bila masih tersedia; hak petugas atas tiket tidak membuka percakapan lain. Referensi MAIN-02/03 dan Help and Support bagian konteks tiket. Pint dan tes tiket/konteks lulus **1 tes / 90 asersi** pada PHP 8.5.13. Konteks permohonan Creative masih terbuka. G02 tetap **IN PROGRESS**.

Panduan bantuan bawaan untuk login, pelaporan kendala dan percakapan tiket tersedia bagi sesi yang onboarding-nya selesai, dengan pencarian teks/topik. Isi mengikuti Help and Support, tanpa membuka konten tiket. Referensi MAIN-02/03. Pint dan tes bantuan/tiket lulus **1 tes / 94 asersi** pada PHP 8.5.13. Pengelolaan konten panduan belum diaktifkan. G02 tetap **IN PROGRESS**.

Activity Log Admin menampilkan histori tindakan administratif akun dengan filter pelaku, target, jenis dan rentang timestamp UTC. Respons hanya kolom penelusuran yang ditetapkan, tanpa kredensial atau payload integrasi. Referensi MAIN-03 dan Dashboard Admin dan Operasional. Pint serta tes audit reset/Admin lulus **1 tes / 31 asersi** pada PHP 8.5.13. Sumber audit tiket/autentikasi, hasil gagal dan ringkasan kesehatan masih terbuka; G02 tetap **IN PROGRESS**.

Activity Log menerima pilihan sumber accounts/access/authentication/support dan filter yang sama pada proyeksi aman. ID target mengacu akun pada audit akun/akses/autentikasi dan tiket pada audit support. Aktor yang tidak dicatat sumber autentikasi ditampilkan null. Referensi MAIN-03 dan Dashboard Admin. Pint serta tes audit Admin lulus **1 tes / 35 asersi** pada PHP 8.5.13. Audit tiket login dan health operasional tetap terbuka. G02 tetap **IN PROGRESS**.

Admin dapat menjalankan pemeriksaan SELECT 1 database dan membaca snapshot privat lokal berisi hasil, waktu, pelaku serta keberhasilan terakhir. Snapshot tidak menyimpan exception/kredensial. Doran, scheduler, backup dan restore tetap not_checked tanpa klaim verifikasi. Referensi MAIN-03 dan Dashboard Admin. Pint serta tes endpoint health/Admin lulus **1 tes / 43 asersi** pada PHP 8.5.13. Pemeriksaan terjadwal, histori lengkap dan indikator stale masih terbuka. G02 tetap **IN PROGRESS**.

Perintah portal:check-database memakai pemeriksa yang sama dan dijadwalkan setiap lima menit tanpa overlap, hanya pada Portal development local SQLite yang opt-in. Perintah teruji sehat dan ditolak ketika Portal nonaktif. Scheduler belum diklaim berjalan pada hosting. Referensi MAIN-03 dan Dashboard Admin. Pint dan tes health/Admin lulus **1 tes / 45 asersi** pada PHP 8.5.13. G02 tetap **IN PROGRESS**.

Tes kegagalan probe database sintetis membuktikan snapshot unavailable mempertahankan waktu keberhasilan terakhir dan tidak menyimpan rincian exception. Pint dan PortalDatabaseHealthTest lulus **1 tes / 6 asersi** pada PHP 8.5.13. Ini bukti cabang kegagalan service, bukan simulasi outage hosting. G02 tetap **IN PROGRESS**.

Home menautkan bantuan/tiket untuk semua akun selesai onboarding, antrean/ringkasan untuk petugas dan operasi untuk Admin. Panel required_actions membaca maksimal 25 tiket milik pengguna yang menunggu jawaban baru dan langsung hilang setelah balasan tercatat. Referensi MAIN-01, Home dan Navigasi Portal. Pint dan tes tiket/onboarding lulus **2 tes / 117 asersi** pada PHP 8.5.13. Katalog aktivasi modul dan pekerjaan aktif lintas modul masih terbuka. G02 tetap **IN PROGRESS**.

Home Designer/SPV menampilkan maksimal 25 pekerjaan Design yang ditugaskan, sudah di-ACC dan belum selesai/batal, dengan judul/status dari sumber serta tujuan detail berizin. User Pengorder tidak memperoleh daftar penugasan Designer. Referensi MAIN-01 dan Home Creative Agent. Pint dan regresi alur Design lulus **7 tes / 448 asersi** pada PHP 8.5.13. Ringkasan pekerjaan modul lain menunggu sumber operasional masing-masing. G02 tetap **IN PROGRESS**.

Konteks tiket mendukung permohonan Creative melalui query pending yang digunakan bersama antrean onboarding. Hanya pemeriksa berwenang dapat menautkan/membuka konteks; setelah keputusan, tujuan ditandai tidak tersedia. Tiket tidak menyimpan ulang data formulir pengajuan. Referensi MAIN-02/03 dan Help and Support. Pint serta tes persetujuan/tiket lulus **2 tes / 143 asersi** pada PHP 8.5.13. G02 tetap **IN PROGRESS**.

Daftar Messages kini memilih kontak dari peserta support/Design yang masih ditugaskan, sehingga keanggotaan historis tidak menggandakan baris atau menampilkan petugas lama sebagai kontak aktif. Referensi MAIN-02 dan aturan akses setelah pengalihan. Pint serta regresi tiket/direct chat/kapasitas Design lulus **3 tes / 205 asersi** pada PHP 8.5.13. G02 tetap **IN PROGRESS**.

Jalur kirim pesan support kini memilih penerima langsung dari pasangan pelapor/penanggung jawab tiket terkini. Peserta historis tidak lagi terpilih sebagai penerima notifikasi setelah handoff/reopen. Referensi MAIN-02 dan Help and Support. Pint serta tes tiket/direct chat lulus **2 tes / 155 asersi** pada PHP 8.5.13. G02 tetap **IN PROGRESS**.

Home Admin/Pimpinan menyertakan hitungan permohonan Creative pending dan tujuan antrean dari query onboarding yang sama, tanpa menyalin status pengajuan. Referensi MAIN-01 dan Home/Navigasi Portal. Pint dan tes persetujuan/onboarding lulus **2 tes / 64 asersi** pada PHP 8.5.13. G02 tetap **IN PROGRESS**.

Home Portal development sekarang mengirim `modules` berisi tujuan API operasional yang sesuai role, izin tambahan Retail Branding/performa, atau penugasan KV terkini. Design, intake produksi, direktori Creative Space, draft Form dan Retail memakai route pemilik yang sudah tersedia; laporan performa menyatakan parameter tanggal yang diperlukan. Katalog bukan izin objek, dan sesi yang sama membaca role/penugasan terkini pada permintaan berikutnya. Tes terarah lulus **3 tes / 238 asersi**, Pint lulus untuk dua berkas PHP pada PHP 8.5.7/SQLite. Referensi MAIN-01 dan Home/Navigasi Portal pada Guidebook `ff29bb1`. Tidak ada toggle aktivasi baru; status modul berbasis database dan pemisahan kegagalan katalog belum diterapkan. Dashboard dan handoff tujuan internal ditangani pada sisa G02. G02 tetap **IN PROGRESS**.

### G06 checkpoint KV Management

Baseline `0d004d5`. Implementasi awal membuat task KV pada cabang dan vendor yang tersedia, memilih Designer aktif, mengelola CC, memeriksa akses terbaru dan menyimpan histori. Retry pembuatan dengan UUID yang sama idempoten. Tes terarah `vendor/bin/phpunit --do-not-cache-result --filter test_retail_kv_creation` lulus 1 tes / 25 asersi pada PHP 8.5.13. G06 tetap IN PROGRESS. Selanjutnya selesaikan pembuatan cabang atomik, file dan versi, transisi/ACC, deadline, laporan performa, integrasi Branding, dan regresi goal.

Lanjutan KV menambahkan unggahan dan pembacaan file privat berbasis database untuk development, versi draft dan desain, keputusan Leader atas versi terakhir, catatan pengiriman eksternal, pembatalan, dan perubahan deadline dengan histori. Akses file diperiksa kembali terhadap peserta dan role terkini. Tes `vendor/bin/phpunit --do-not-cache-result --filter "test_retail_kv_creation|FixtureRetail"` lulus 6 tes / 116 asersi pada PHP 8.5.13. Batas ukuran dan tipe file resmi tetap mengikuti OD-08. G06 masih IN PROGRESS. Selanjutnya integrasikan pembuatan cabang atomik, laporan performa dan izin, histori Branding, serta perluas tes alur dan regresi goal.

Laporan KV awal menghitung status, tepat waktu, terlambat, tugas terbuka melewati deadline, tugas tanpa deadline dan durasi rata-rata. Manajer dapat memberikan dan mencabut izin baca laporan per akun. Tes terarah Retail lulus **6 tes / 125 asersi**. G06 masih IN PROGRESS. Perbandingan periode, rincian bottleneck, integrasi histori Branding, pembuatan cabang atomik dan regresi lengkap masih perlu diselesaikan.

Pembuatan KV kini dapat membuat atau mencocokkan cabang dalam transaksi task yang sama, menggunakan identitas dan penanganan konflik katalog Branding. Daftar task per toko menerapkan akses task terkini, termasuk pencabutan CC. Tes terarah `vendor/bin/phpunit --do-not-cache-result --filter "test_retail_kv_creation|test_retail_branch|FixtureRetail"` lulus **7 tes / 202 asersi**. G06 tetap IN PROGRESS. Selanjutnya perkuat retry dan validasi status/file, lengkapi perbandingan laporan dan bottleneck, integrasi notifikasi, lalu regresi goal.

Laporan menampilkan rata-rata waktu tunggu task aktif menurut status dan task penyusunnya. Tes tambahan memastikan desain pengganti memerlukan ACC baru sebelum pengiriman. Tes terarah `vendor/bin/phpunit --do-not-cache-result --filter "test_retail_kv_creation|FixtureRetail"` lulus **6 tes / 139 asersi**. G06 tetap IN PROGRESS, dengan perbandingan laporan, notifikasi, pemeriksaan keamanan file dan regresi goal masih terbuka.

Perubahan task KV kini menghasilkan notifikasi persisten bagi peserta task selain pelaku melalui inbox dan antrean delivery yang ada. Tujuan notifikasi memeriksa akses task terkini. Tes `vendor/bin/phpunit --do-not-cache-result --filter "test_retail_kv_creation|test_notification_recipients|FixtureRetail"` lulus **7 tes / 187 asersi**, termasuk pembukaan tujuan sebelum dan setelah CC dicabut. G06 tetap IN PROGRESS. Lanjutkan perbandingan laporan, pemeriksaan file dan regresi goal.

Periode laporan KV dan tanggal pengiriman dibandingkan berdasarkan WIB, sementara timestamp tersimpan UTC. Tes batas tengah malam WIB dan regresi Retail `vendor/bin/phpunit --do-not-cache-result --filter "test_retail_kv_creation|FixtureRetail"` lulus **6 tes / 144 asersi**. G06 masih IN PROGRESS.

File KV development diperiksa hash-nya saat diunduh dan unggahan kosong ditolak. Tes kerusakan file beserta regresi Retail lulus **6 tes / 145 asersi**. Kebijakan ukuran dan tipe resmi masih memerlukan keputusan OD-08. Perbandingan laporan dan regresi penutupan G06 masih terbuka.

Laporan performa menerima rentang pembanding yang diminta secara eksplisit, memakai definisi dan zona waktu yang sama untuk kedua periode. Rentang pembanding otomatis masih mengikuti keputusan OD-13. Tes terarah Retail lulus **6 tes / 150 asersi**. G06 tetap IN PROGRESS.

Pada checkpoint `1a46aa0`, regresi penuh SQLite `vendor/bin/phpunit --do-not-cache-result` lulus **119 tes / 2.528 asersi**. Perubahan berikutnya membuat retry pengaturan peserta dengan isi sama tidak menggandakan histori atau notifikasi, dan histori perubahan menyimpan peserta sebelum serta sesudah. Tes terarah Retail setelah perubahan lulus **6 tes / 152 asersi**. G06 tetap IN PROGRESS. Lanjutkan pengujian cabang bisnis dan integrasi yang masih terbuka sebelum menilai DoD.

Tes akses file KV kini memverifikasi bahwa akun CC dapat mengunduh setelah ditambahkan dan segera kehilangan akses setelah dicabut. Tes terarah Retail lulus **6 tes / 158 asersi**. G06 masih IN PROGRESS. Pemeriksaan skenario penugasan Designer dan regresi goal masih perlu dilengkapi.

Tes pergantian Designer membuktikan akses task, file dan tujuan notifikasi Designer lama dicabut, Designer baru dapat membaca versi sebelumnya dan mengunggah versi berikutnya, serta histori menyimpan perubahan penugasan. Tes terarah `vendor/bin/phpunit --do-not-cache-result --filter "test_retail_kv_|FixtureRetail"` lulus **7 tes / 186 asersi**. G06 masih IN PROGRESS, dengan regresi penutupan goal dan pemeriksaan kebutuhan tersisa.

Tes tambahan membuktikan laporan mengikuti deadline terbaru, perubahan deadline tersimpan pada histori, pembatalan idempoten oleh Leader, dan task batal terpisah dari hitungan tepat waktu maupun terlambat. Tes terarah Retail lulus **8 tes / 220 asersi**. G06 tetap IN PROGRESS.

Notifikasi perubahan KV juga dikirim ke Manajer dan SPV aktif sesuai cakupan task, sehingga Leader dapat membuka unggahan Designer melalui inbox. Tes terarah Retail lulus **8 tes / 223 asersi**, termasuk pemeriksaan penerima dan tujuan notifikasi. G06 masih IN PROGRESS.

Pencatatan ACC dan pengiriman KV memeriksa integritas versi file yang dirujuk sebelum menyimpan keputusan. Tes terarah Retail lulus **8 tes / 224 asersi**, termasuk penolakan ACC untuk file rusak. G06 tetap IN PROGRESS.

Retry unggahan dengan kunci yang sama kini memeriksa isi file yang tersimpan sebelum mengembalikan hasil sebelumnya. File rusak menghasilkan konflik, sementara retry file utuh mengembalikan ID yang sama. Tes terarah Retail lulus **8 tes / 227 asersi**. G06 masih IN PROGRESS.

Pada checkpoint `5a7ab92`, regresi penuh SQLite `vendor/bin/phpunit --do-not-cache-result` lulus **121 tes / 2.605 asersi** pada PHP 8.5.13. Nama file KV kini divalidasi terhadap kapasitas kolom dan karakter kontrol sebelum disimpan. Tes terarah Retail setelah perubahan lulus **8 tes / 228 asersi**. G06 tetap IN PROGRESS sambil memeriksa batas file development, transisi dan integrasi. Kebijakan resmi OD-08/13 serta validasi provider tetap dicatat sebagai keputusan terpisah.

Leader dapat mengunggah bukti pengiriman eksternal pada task KV, termasuk setelah status Kirim Email. File mengikuti akses task dan retry idempoten yang ada. Tes terarah Retail lulus **8 tes / 234 asersi**. G06 tetap IN PROGRESS.

Pembuatan task KV kini mengembalikan daftar kandidat dari katalog ketika identitas cabang ambigu, tanpa membuat cabang atau task baru. Tes terarah KV dan katalog lulus **9 tes / 304 asersi**. G06 tetap IN PROGRESS.

Tes lanjutan membuktikan perpindahan divisi Designer mencabut akses task dan file KV melalui sesi yang sama, sedangkan histori penugasan tetap terbaca Manajer. Tes terarah Retail lulus **8 tes / 244 asersi**. G06 tetap IN PROGRESS.

Admin dan Manajer dapat mencari daftar Designer aktif untuk penugasan KV. Daftar menggunakan sumber akun yang sama dengan validasi penyimpanan, sehingga anggota yang berpindah divisi tidak lagi muncul. Tes terarah Retail lulus **8 tes / 249 asersi**. G06 tetap IN PROGRESS.

### Penutupan G06 pada Milestone 1

Pada kode `8132412`, API development mencakup katalog cabang/vendor dan agenda Branding, pembuatan task KV dengan cabang baru atau yang ada, Designer dan CC, file berversi, ACC eksternal, pengiriman atau pembatalan, histori, notifikasi serta laporan berizin. Skenario role dan perpindahan, perubahan deadline, file dan versi, retry, laporan serta akses CC telah diuji. Regresi penutupan `vendor/bin/phpunit --do-not-cache-result` menggunakan PHP 8.5.13 dan SQLite lulus **121 tes / 2.627 asersi**.

G06 dinyatakan **FEATURE COMPLETE untuk Milestone 1** pada batas API development. Implementasi file memakai penyimpanan privat pada database development dan pemeriksaan integritas. Jenis, ukuran, retensi dan pengamanan file resmi tetap OD-08. Sumber master cabang resmi, aturan pembanding otomatis dan indikator perhatian menunggu OD-13. Pengiriman email dicatat sebagai kejadian eksternal. Tidak ada klaim validasi staging, MySQL HTTP atau produksi.

Deferred pasca-M1: full MySQL acceptance, staging/provider resmi, security/performance lanjutan, backup/restore, production readiness. Blocker fungsional yang benar-benar belum teratasi tetap tercatat dan menahan goal terkait.

## Baseline Codex Cloud

- Aplikasi `main` pada `2f2f5c176b8b21535d5414cb28ee1b76abd2b260`, checkout bersih dari GitHub. Perubahan dikerjakan pada branch `codex/backend-continuation`.
- Master Guidebook `main` pada `ff29bb1d8f90cd954bc4d67c79c2c7d585333560`. Rujukan aktif untuk fondasi ialah PRD FND-01–03, Autentikasi dan Sesi, Pengelolaan Akun, Peran dan Hak Akses, ERD, serta Skenario Uji Akun dan Akses. Catatan implementasi Laravel sebelum reset dan receipt historis tetap menjadi bukti untuk revisinya masing-masing.
- Runtime Cloud memakai image resmi `composer:2` pada digest `sha256:5b2137f112f939a92788ceb5e55f54859d9dbf467a44037cf7760bdda949f365`, dengan PHP 8.5.13 dan Composer 2.11.3. `composer validate --strict`, `composer install --no-interaction --prefer-dist --no-progress` dan `composer check-platform-reqs` lulus untuk lock yang sama, termasuk Laravel 13.45.0, Sanctum 4.5.0, Pusher 7.3.0 dan PHPUnit 12.5.47.
- `php artisan test` pada baseline sebelum perubahan menghasilkan exit 2, 89 tes, 1.160 asersi, lima kegagalan path `LOCALAPPDATA` dan 83 peringatan pembacaan `.env` yang belum ada. Lima tes contention memakai direktori sementara native PHP setelah perbaikan portabilitas. Skenario dua PDO dan pemeriksaan foreign key tetap dijalankan.
- Development memakai `.env` lokal hasil template dan SQLite file `backend/database/creative-universe-dev.sqlite` yang dibuat khusus tugas. `php artisan key:generate --no-interaction` dan `php artisan migrate --no-interaction` lulus. 21 migrasi tercatat dan `PRAGMA foreign_key_check` bersih. Suite memakai SQLite in-memory dan SQLite file disposable untuk contention. `vendor/bin/phpunit --do-not-cache-result` setelah perbaikan path dan setup lokal lulus, **89 tes / 1.223 asersi**, exit 0, sebelum perubahan perilaku backend.

## Status berdasarkan handover

| Fase dan PRD | Status saat baseline | Scope yang masih diperlukan |
| --- | --- | --- |
| P1 · FND-01–03 | PARTIAL | Admin development operasional dalam cakupan loopback yang sudah opt-in. Doran, onboarding, role dan lifecycle produk hanya memiliki bukti fixture atau gap. G1 terbuka. |
| P2 · MAIN-01–03 | FIXTURE ONLY | Home lintas role, komunikasi, dukungan, operasi dan izin aktual. |
| P3 · DES-01–06 | FIXTURE ONLY | Kalender/kapasitas, workflow dan artefak operasional Design. |
| P4 · PRO-01–03 | FIXTURE ONLY | Agenda, PIC, alur produksi dan penyimpanan aktual. |
| P5 · CSP-01–03 | FIXTURE ONLY | Direktori berbasis keanggotaan aktual, rubrik, presensi dan bukti operasional. |
| P6 · RTL-01–04 | FIXTURE ONLY | Master data cabang, otoritas produk, file privat dan laporan. |
| P7 · FRM-01–04 | FIXTURE ONLY | Hak produk, mode publik, versi, respons dan retensi. |
| P8 · integrasi | PARTIAL | Verifikasi engine target, provider, operasi, data, staging dan acceptance G8. |

## Pekerjaan aktif dan dependensi

- CU-BE-21 FND-03 dimulai dari draft perubahan sandi. Baseline sudah memeriksa hash saat mutasi registry dan rollback audit sintetis. Pekerjaan berikutnya menguji kedua urutan transaksi, revokasi, isolasi akun, CSRF dan gate melalui HTTP, lalu melanjutkan lifecycle perangkat dan akses Portal Foundation.
- Migrasi identitas `090100` dan sesi `090200` secara eksplisit menolak engine selain SQLite. Unduhan image MySQL 8.4 untuk verifikasi terisolasi juga gagal karena ruang Docker habis. Kompatibilitas MySQL masih perlu implementasi dan pengujian, dengan konfirmasi versi target pada OD-07.
- OD-03/04/05 mengikat kebijakan sesi dan pemulihan produk, hierarki, katalog divisi, dan pemantauan penolakan. OD-06 mengikat adapter Doran eksternal. Skenario sintetis serta bagian kebutuhan yang telah eksplisit dapat berjalan secara independen. Status keputusan, ruang lingkup fitur dan bukti G1–G8 dirujuk ke handover dan Open Decisions.

## CU-BE-21 · FND-03 · Perubahan sandi Admin development

- **OPERATIONAL VERIFIED** untuk Admin development lokal. `POST /api/dev/admin/password` memerlukan `CU_DEVELOPMENT_ADMIN=true` dan opt-in tambahan `CU_DEVELOPMENT_PASSWORD_CHANGE=true`, peer dan Host loopback, SQLite, sesi database dan CSRF. Kedua flag default mati. Saat fitur tertutup, permintaan ditolak sebelum sesi dibuat.
- Verifikasi sandi lama mengikuti identitas lokal khusus development. Akun dengan sumber campuran ditolak. Pembaruan bersyarat mengambil lock SQLite sebelum pemeriksaan ulang role dan perangkat, lalu hash, revokasi registry dan audit commit bersama. Pada sukses, semua perangkat akun terkait dicabut dan sesi pemanggil berakhir. Batas 12–72 byte yang sudah ada berlaku pada jalur development ini. Kebijakan sesi produk tetap pada OD-03.
- Suite penuh PASS **90 tes / 1.239 asersi**, exit 0. Dua PDO SQLite pada file yang sama membuktikan dua urutan transaksi: hash lama ditolak setelah rotasi; reservasi yang commit lebih dulu tercakup saat rotasi berikutnya. Tes audit memverifikasi rollback hash dan revokasi; tes tambahan memverifikasi akun dengan identitas Doran ditolak.
- Smoke HTTP pada `127.0.0.1` melalui `php -S`, dengan database disposable, key ephemeral dan tiga cookie jar, PASS untuk gate default/production/opt-out (404, tanpa row sesi), permintaan tanpa CSRF (419), sandi lama salah (422), rotasi (204), kedua sesi sendiri (401), akun lain (200), login sandi lama (401) dan sandi baru (200), satu event audit, serta route fixture dari local (404). Harness Cloud `scratch/creative-universe-admin-smoke.py`. Uji overlap ORM dan smoke HTTP berurutan memberikan bukti terpisah.

## CU-BE-21 · FND-03 · Lifecycle perangkat dan pemulihan Admin development

- **OPERATIONAL VERIFIED** dalam scope Admin development. Login mengembalikan pilihan empat perangkat akun sendiri, berisi nama dan aktivitas terakhir. Login ulang dengan kredensial dan `replace_device_id` mencabut satu perangkat terpilih serta mengambil slot dalam transaksi yang sama. Tanpa pilihan, semua sesi lama tetap berlaku. Target asing atau yang sudah dicabut ditolak.
- `POST /api/dev/admin/logout-all` memerlukan CSRF dan `confirm: true`. Sesi pelaku dan role Admin dicek ulang dalam transaksi pencabutan dan audit. Sesi akun lain tetap berlaku.
- `php artisan dev:recover-last-admin <id>` tersedia bagi operator dengan akses shell pada SQLite lokal, saat kedua flag Admin/password aktif dan aplikasi sedang tidak dalam mode maintenance. Perintah meminta konfirmasi ID dan dua input sandi tersembunyi. Ia memeriksa bahwa ID adalah satu-satunya Admin lokal aktif dan hanya memiliki identitas development, lalu mengganti hash, mencabut perangkat dan token pada akun itu, serta mencatat audit atomik. Pemulihan produk dan akun Doran tetap mengikuti OD-03/06.
- PASS Pint untuk lima berkas PHP terkait, tes terarah **16 tes / 201 asersi** dan suite penuh **92 tes / 1.283 asersi**, exit 0. Tes perintah mencakup opt-out, pembatalan, konfirmasi berbeda, lebih dari satu Admin, target nonaktif, login ulang, token asing yang tetap ada, dan audit. Smoke HTTP loopback tambahan PASS untuk nama dan keempat slot, penolakan slot kelima, throttle, pilihan asing (404), penggantian dan pencabutan sesi terpilih, konfirmasi logout-all, CSRF (419), serta isolasi akun. Cache rate limit direset di antara dua skenario pada database disposable.
- Berikutnya FND-01/02. Satukan pemilihan login di jalur development terpisah dari fixture, pertahankan port Doran dengan adapter sandbox eksplisit dan gunakan status serta izin terkini untuk onboarding dan Home.

## CU-BE-21 · FND-01 · Pintu masuk terpadu development

- **PARTIAL FND-01.** `POST /api/portal/login` memilih identitas lokal dari username. Akun lokal dengan kredensial salah atau akses dicabut tetap melalui pemeriksaan lokal. Pengguna lain memakai `DoranLoginPort`. Adapter sandbox diikat hanya pada controller Portal development dan menggunakan akun sintetis ber-hash dari `CU_DEVELOPMENT_DORAN_ACCOUNTS`. Subject sandbox diberi namespace tersendiri. Tanpa konfigurasi sandbox, penyedia memberi 503. Tidak ada permintaan eksternal.
- `CU_DEVELOPMENT_PORTAL=true` ditambah gate lokal yang sudah berlaku untuk Admin, SQLite, loopback dan sesi database. `/api/portal/csrf` memulai sesi browser, Home membaca role dari database pada setiap permintaan, dan pemohon Doran memakai sesi terbatas yang terpisah dari fixture. Pencocokan subject dan registry perangkat memakai kembali aturan yang sudah ada.
- PASS tes terarah **11 tes / 123 asersi** dan suite penuh **95 tes / 1.320 asersi**, exit 0. Cakupan meliputi sumber bentrok, perubahan username dengan satu akun, penolakan Home dari sesi terbatas, konfigurasi default, provider tidak tersedia dan respons provider tidak lengkap. Uji socket untuk jalur portal baru digabungkan dengan onboarding. OD-06 tetap terbuka untuk kontrak dan sandbox resmi.

## CU-BE-21 · FND-01/02/03 · Onboarding dan persetujuan sandbox

- **OPERATIONAL VERIFIED** pada Portal development untuk onboarding non-Creative, pengajuan Creative, daftar/detail pemeriksa, approval dan penolakan pertama. Satu role aktif dan satu permohonan mengikuti constraint akun. Pengajuan ulang yang identik membaca hasil tersimpan. Perubahan data saat menunggu ditolak. Pemberian role dan keanggotaan dikomit bersamaan dengan keputusan dan audit. Guard membaca role dan keanggotaan terkini, serta merotasi cookie dan token registry saat sesi terbatas memperoleh akses penuh.
- Admin, Manajer dan SPV dapat memeriksa pengajuan. Hanya Admin dapat mengambil slot Manajer/SPV. Pemeriksaan slot memakai transaksi SQLite yang sama dengan keputusan. Tes membuktikan konflik urutan commit, rollback dan penolakan hierarki. Uji kompetisi slot dengan dua koneksi dan verifikasi engine target masih diperlukan.
- Penolakan pertama menghapus akun, identitas, perangkat, audit terhubung dan pengajuan. Sesi tunggu terkait dapat membaca hasil minimal `rejected` memakai hash token perangkat tanpa ID akun atau isian profil. Prototipe development memakai masa berlaku sesi untuk hasil minimal. Pembacaan status mendukung polling, sementara pengiriman realtime dan kebijakan retensi final tetap terbuka pada OD-05/08/09. Untuk data sandbox, katalog menampilkan divisi yang aktif. Validasi WhatsApp memakai format internasional dan nama yang sudah diisi oleh sandbox harus dikonfirmasi apa adanya hingga kebijakan koreksi disepakati.
- `php artisan migrate --no-interaction` menerapkan migrasi onboarding tambahan ke SQLite development. Suite penuh **98 tes / 1.405 asersi**, exit 0. Smoke HTTP melalui `scratch/cu_portal_onboarding_smoke.py` dengan database disposable dan beberapa cookie jar PASS untuk opt-in, CSRF, login kedua sumber, sesi terbatas, persetujuan, slot penuh, penolakan, pengajuan ulang tanpa data lama dan onboarding non-Creative. `PRAGMA foreign_key_check` bersih.
- Berikutnya FND-03. Lengkapi lifecycle akun dan perpindahan, audit akses, grant HRD, serta permukaan perangkat untuk sesi portal. OD-06 tetap menahan kontrak Doran nyata. G1 masih terbuka.

## CU-BE-21 · FND-03 · Penangguhan, resign, reaktivasi, divisi dan Assessment HRD

- **OPERATIONAL VERIFIED** pada Portal development untuk penangguhan dan pembukaan manual, jadwal akhir pukul 08.00 WIB, resign dan reaktivasi, perpindahan divisi, serta izin Assessment HRD. Sesi cabut berlaku pada permintaan berikutnya. Login yang sudah memverifikasi identitas saja dapat menerima alasan penangguhan. Audit status kedaluwarsa dicatat satu kali saat status pertama dibaca setelah waktu efektif, termasuk waktu efektif dan waktu pencatatan.
- Hierarki pengelolaan target dan kewenangan penetapan role diperiksa terpisah. Satu slot pimpinan tetap terikat pada role yang masih tersimpan sebagai pendekatan konservatif development sampai OD-04 menyetujui mekanisme alih/lepas slot. Resign menutup periode aktif dan mempertahankan ID. Reaktivasi memilih divisi dan role, membuka periode baru jika Creative, dan mengharuskan login baru. Akses setelah pindah mengikuti role terbaru pada sesi yang masih sah. Audit mencatat aktor, target, role dan divisi lama/baru. Role Creative mengakhiri izin HRD aktif, tanpa mengubah riwayat grant. Grant HRD hanya dapat diberikan Admin lokal kepada role User dan tidak memberikan akses modul lain.
- Pengujian menemukan rotasi browser bisa ikut rollback jika aksi domain ditolak. Rotasi sekarang selesai terlebih dahulu, kemudian sesi dan hak diperiksa ulang pada transaksi setiap aksi tulis. Uji hierarki memverifikasi bahwa penolakan aksi tidak merusak sesi yang baru dipromosikan.
- PASS Pint sembilan berkas lifecycle dan suite penuh **101 tes / 1.506 asersi**, exit 0. Smoke HTTP onboarding sebelumnya tetap lulus. Migrasi lifecycle diterapkan ke SQLite development. Tes lifecycle mencakup batas 08.00 WIB, privasi alasan, penolakan hierarki, sesi usang, histori periode lama dan baru, perpindahan tanpa permohonan kedua dan grant HRD idempoten.
- Instruksi sinkronisasi terbaru meminta fast-forward ke `main` setelah verifikasi. `git fetch origin main` berhasil. Push lima commit terverifikasi sampai `2419783` gagal karena autentikasi HTTPS. Percobaan ulang setelah koneksi GitHub disambungkan kembali juga ditolak GitHub dengan `Invalid username or token`. Commit tetap tersedia di branch lokal.

## Integrasi · Skema MySQL development

- **OPERATIONAL VERIFIED** untuk migrasi pada MySQL 8.4.13 terisolasi. Baseline MySQL berhenti pada guard SQLite untuk skema identitas. Setelah penyesuaian identitas dan registry perangkat, MySQL menemukan default JSON Assessment yang tidak didukung. Versi MySQL memakai CHECK yang diberlakukan, kolasi biner untuk identitas/slot dan `JSON_OBJECT()` untuk default Assessment. Guard migrasi yang menolak penghapusan kredensial lama pada tabel akun berisi data tetap berlaku.
- Pulih dari keterbatasan disk VFS dengan menjalankan MySQL resmi melalui Unix socket privat di direktori tugas dan PHP 8.5 dengan PDO MySQL. `php artisan migrate`, 24 rollback dan pengulangan migrasi lulus pada skema disposable yang mencakup migrasi preferensi. Harness `scratch/cu-verify-mysql.php` lulus sebelum dan sesudah rollback untuk FK, identitas peka huruf besar-kecil, credential CHECK, slot pecahan/di luar batas, token ganda, slot aktif ganda, beberapa slot dicabut, dan default JSON. Dua PDO MySQL berebut slot sama menghasilkan satu row yang tersimpan. Suite SQLite pada perubahan yang sama lulus 102 tes / 1.550 asersi. SQLite development memiliki 24 migrasi dan foreign key check bersih.
- Bukti MySQL ini mencakup skema dan constraint. Jalur Portal development masih memakai SQLite dan guard loopback. Uji transaksi domain di engine target, versi hosting, staging, restore, Doran resmi serta Pusher masih terbuka pada G8. `composer audit --locked --no-interaction` tidak menemukan advisory pada saat diperiksa.
- Login perangkat GitHub yang disetujui pengguna memulihkan akses tulis. Enam commit awal dikirim fast-forward dan HEAD remote `main` diverifikasi di `c2177821111b6497a8005d44fbec1d3b3de95741`.

## Main App · MAIN-01 dan FND-03 · Akun dan preferensi Portal development

- **OPERATIONAL VERIFIED** untuk profil privat sendiri, edit nama User atau WhatsApp anggota Creative sesuai role, pilihan tema per akun, daftar/pencabutan perangkat sendiri, logout semua dengan konfirmasi, dan histori login sendiri. Pintu Home menautkan halaman akun yang memakai pemeriksaan sesi dan izin yang sama. Sesi pemohon yang belum selesai onboarding tetap terbatas. Bahasa Indonesia dan tema Auto dipakai sebagai nilai awal development sesuai rancangan pengaturan pengguna.
- Tes mencakup preferensi persisten lintas perangkat, preservasi ketika input tidak valid, atribut identitas baca saja, pemisahan akun, penolakan perubahan dari perangkat usang dan efek logout-all. Pint berkas terkait lulus, suite penuh **102 tes / 1.550 asersi**, exit 0. Migrasi SQLite development dan fresh/rollback/apply MySQL mencakup preferensi. Commit MySQL `5a62829` telah diverifikasi di `main`.
- Berikutnya MAIN-03. Pindahkan jalur tiket login yang kontraknya sudah eksplisit ke penyimpanan dan izin Portal development, lalu lanjutkan komunikasi bersama. Foto privat operasional, katalog modul, dashboard lengkap, dan layanan tiket biasa belum tercakup pada slice akun ini.

## Main App · MAIN-03 · Tiket kendala login Portal development

- **OPERATIONAL VERIFIED** untuk pengajuan submit-only tanpa sesi portal, antrean Admin, detail terbatas, satu penanggung jawab, pengalihan, tindak lanjut manual dan pembukaan ulang. Pengajuan mempertahankan satu referensi per UUID, tanpa penautan akun dari email atau WhatsApp dan tanpa membuat percakapan. Pembatas pengajuan dan pembatas login memakai key yang terpisah. Data tiket operasional disimpan di luar tabel fixture.
- Admin dapat menangani atau menunjuk Manajer/SPV yang masih berwenang. Pimpinan hanya membaca tiket yang sedang ditugaskan kepadanya, dan petugas lama kehilangan akses detail setelah pengalihan. Status, penanggung jawab, kanal tindak lanjut, alasan dan histori disimpan secara atomik dan diperiksa saat retry. Tindak lanjut melalui email dan WhatsApp dilakukan manual sesuai Guidebook.
- PASS tes terarah **11 tes / 381 asersi** dan suite penuh **103 tes / 1.603 asersi**, exit 0. Tes memaksa kegagalan insert histori dan membuktikan pengalihan rollback. Smoke HTTP PASS untuk CSRF anonim, deduplikasi, penolakan baca publik dan pencabutan akses detail setelah perpindahan. Migrasi tiket lulus pada SQLite development dan MySQL 8.4.13 disposable. Commit akun `ce8570d` terverifikasi di `main` sebelum perubahan ini.
- Berikutnya MAIN-02. Persistensi inbox dan peristiwa lintas modul dapat menggunakan keputusan onboarding serta penugasan tiket sebagai sumber. Tiket biasa, lampiran privat, komunikasi realtime eksternal dan retensi operasional masih terbuka.

## Main App · MAIN-02 · Inbox dan peristiwa persisten Portal development

- **OPERATIONAL VERIFIED** untuk inbox berhalaman, hitungan belum dibaca, filter, tandai satu/semua dan pembukaan tujuan. Event unik disimpan dengan status terpisah per penerima. Pengajuan Creative menargetkan Manajer/SPV aktif, persetujuan menargetkan pemohon, dan penugasan/pengalihan tiket login menargetkan petugas yang ditunjuk. Tautan tiket memakai pemeriksaan akses yang sama dengan API tiket, sehingga pengalihan mencabut akses dari notifikasi lama. Proyeksi inbox hanya mengirim jenis dan waktu, tanpa isi laporan atau kontak.
- Pint sembilan berkas lulus. Tes terarah **9 tes / 333 asersi**, suite penuh **104 tes / 1.653 asersi**, exit 0. Migrasi notifikasi lulus pada MySQL 8.4.13 disposable. Commit tiket `3197fe3` terverifikasi di `main` sebelum perubahan ini.
- Penyiaran privat, retry di transport, chat langsung dan event modul bisnis belum tercakup. Berikutnya kanal privat dan antrean pengiriman yang dapat diuji tanpa Pusher eksternal, lalu kontrak percakapan.

## Main App · MAIN-02 · Kanal privat dan pemulihan sinyal notifikasi

- **OPERATIONAL VERIFIED** untuk tanda tangan SDK Pusher pada kanal penerima sendiri dan antrean sinyal lokal. Pembuatan event, penerima dan pekerjaan pengiriman memakai satu transaksi. Pekerjaan lama yang belum dibaca dimigrasikan ke antrean. Worker mengambil lease yang dapat dipulihkan, mengirim ID notifikasi saja, dan mengulang kegagalan terjadwal sampai empat percobaan development. Retry memakai ID yang sama dan tidak menambahkan event/inbox kedua. Aksi sumber tetap tersimpan jika transport gagal.
- `portal:deliver-notification-signals` terdaftar pada scheduler. Transport hanya aktif pada Portal development yang sudah opt-in dan dikonfigurasi memakai Pusher TLS. Tes memakai SDK untuk menghasilkan tanda tangan tanpa jaringan dan transport simulasi untuk kegagalan, jeda retry, lease usang, serta sukses berikutnya. Tes juga menolak subscriber tanpa sesi atau akun kanal yang berbeda.
- PASS tes terarah **10 tes / 363 asersi**, suite penuh **105 tes / 1.683 asersi**, exit 0. Pint dan `schedule:list` lulus. Migrasi inbox dan antrean diterapkan pada SQLite development, serta diuji pada MySQL 8.4.13 disposable. Inbox `093cbad` terverifikasi di `main` sebelum perubahan ini. Pusher sandbox eksternal, scheduler hosting dan petugas insiden produksi masih perlu verifikasi OD-07/09.
- Berikutnya percakapan langsung teks dan aturan peserta. Bukti lampiran, grup domain dan retensi memerlukan slice terpisah sesuai OD-08/09.

## Main App · MAIN-02 · Percakapan langsung teks

- **OPERATIONAL VERIFIED** untuk pencarian akun tujuan, satu thread per pasangan yang sah, histori/cursor, pengiriman idempoten, posisi baca yang tidak mundur, arsip dan mute per peserta. User non-Creative hanya membalas thread yang sudah dibuka. Perubahan role dapat menjadikan thread baca-saja langsung, sedangkan anggota thread yang masih aktif dapat membaca histori. Pesan baru membuka kembali arsip. Mode senyap menahan sinyal pesan baru dan tetap menyimpan notifikasi. Tautan dari notifikasi langsung memeriksa keanggotaan lagi.
- PASS Pint delapan berkas, tes terarah **14 tes / 467 asersi** dan suite penuh **106 tes / 1.735 asersi**, exit 0. Migrasi percakapan diterapkan pada SQLite development dan MySQL 8.4.13 disposable. Kanal/retry `71f4147` telah terverifikasi di `main` sebelum perubahan ini. Tes mendemonstrasikan pembuatan ulang satu thread secara serial, bukan request paralel MySQL.
- Lampiran privat, percakapan tiket biasa, grup pekerjaan, dan kebijakan retensi masih terbuka. Kontrak teks, peserta dan inbox tersedia untuk integrasi berikutnya. P2 belum memenuhi seluruh G2.

## ODCS Design · DES-01 · Draft tersimpan dan titik lanjut

- **OPERATIONAL VERIFIED** untuk membuat, membaca dan mengubah draft Design milik Pengorder pada Portal development. Draft boleh belum lengkap, pulih setelah login ulang, memakai key pembuatan idempoten, serta memakai revision saat pengeditan untuk menolak penimpaan dari perangkat lain. Pemulihan menampilkan apakah kategori masih menunggu katalog, dan apakah Designer masih aktif untuk ditinjau. Brief dan pilihan tetap tersimpan. Draft tidak mengalokasikan kapasitas, membuat task atau membuka grup.
- PASS Pint delapan berkas, tes terarah **19 tes / 605 asersi** dan suite penuh **107 tes / 1.769 asersi**, exit 0. Migrasi draft lulus pada SQLite development dan MySQL 8.4.13 disposable. Chat langsung `ee641f4` terverifikasi di `main` sebelum perubahan ini.
- **Posisi jeda.** Lanjutkan DES-01/02 dari estimasi dan kalender kerja yang eksplisit pada PRD, termasuk 7 jam Senin–Jumat, 5 jam Sabtu, nol pada hari libur, serta brief pending dan revalidasi pada ACC. Pakai konfigurasi sintetis untuk menguji aturan. Aktivasi kategori produksi, SLA per kategori, spesialisasi dan kalender libur resmi bergantung pada OD-10. Setelahnya lanjutkan DES-03–06 dan slice independen lain.

| Fase | Status saat jeda | Pekerjaan terbuka |
| --- | --- | --- |
| Fondasi Portal | Parsial, slice development terverifikasi | Doran resmi, kebijakan rilis sesi dan hasil penolakan, pemindahan slot pimpinan, acceptance G1 lintas engine dan provider. |
| Main App | Parsial, slice akun, tiket login, inbox, chat teks dan retry terverifikasi | Tiket biasa, grup, lampiran privat, dashboard, retensi dan Pusher sandbox nyata. G2 terbuka. |
| ODCS Design | Parsial, draft terverifikasi | Estimasi, ACC, timer dan workflow produksi, file dan artefak, urgent/reassign, tugas eksternal dan Big Project. |
| ODCS Video dan Foto | Fixture | Agenda dan produksi operasional, otoritas PIC, penyimpanan hasil dan aturan kuota OD-11. |
| Creative Space | Fixture | Direktori operasional dapat berjalan independen setelah P1. Rubrik, presensi dan bukti Assessment bergantung pada OD-12 dan sumber ODCS. |
| Retail Store | Fixture | Lifecycle KV dan branding operasional, master cabang dan aturan pelaporan OD-13. |
| Form | Fixture | Otorisasi, respons publik, edit dan dukungan operasional sesuai OD-14. |
| Integrasi | Parsial, skema MySQL dan regresi lokal terverifikasi | Transaksi domain MySQL, staging, provider nyata, backup/restore, dan penerimaan G1–G8. |

## Lanjutan · DES-01/02 · Estimasi, antrean, dan ACC Design

- Mulai dari checkout bersih `2ff45faba03127c5911c97fec6386d4d03064ff7`, sama dengan `main` GitHub saat eksekusi. Baseline PHP 8.5.13 lulus **107 tes / 1.769 asersi**. Guidebook `ff29bb1` merujuk *Matriks Kuadran Design*, *Brief dan Referensi Design* dan PRD DES-01/02.
- **OPERATIONAL VERIFIED** di Portal development untuk estimasi draft, pengajuan idempoten, daftar/detail milik Pengorder atau Designer, koreksi tanggal manual saat pending, serta ACC yang atomik. Brief pending yang lebih dahulu menurut kuadran dan urutan submit memengaruhi estimasi. Alokasi yang sudah di-ACC dihitung terpisah. ACC tidak menghitung brief sendiri dua kali, menyimpan snapshot SLA/kuadran/jatah revisi, dan membuat satu grup dengan dua peserta dalam transaksi yang sama. Jalur membaca dan menulis pesan grup mengikuti slice berikutnya.
- Simulator yang sama dipakai untuk auto dan manual, serta dipakai ulang oleh fixture dengan kalender fixture tetap terisolasi. Jalur Portal memakai WIB, 420 menit Senin–Jumat, 300 menit Sabtu, serta nol pada Minggu, hari libur atau ketidakhadiran Designer yang dikonfigurasi. Hari yang sedang berjalan memperhitungkan sisa jam kerja dan menyisihkan satu jam penuh karena waktu istirahat aktual belum dicatat. Horizon simulasi development 90 hari. Deadline manual bisa sesudah penyelesaian paling awal, termasuk pada hari tanpa kapasitas apabila tugas sudah bisa selesai sebelumnya.
- `CU_DEVELOPMENT_DESIGN_CALENDAR` default tanpa konfigurasi. Uji memakai `categories` berisi `minutes`, `quadrant`, `revisions`, dan `designers`, serta kalender `holidays` dan `unavailable` sintetis. Aktivasi kategori dan kalender resmi, koreksi alokasi task yang sudah di-ACC ketika libur berubah, dan timer/SLA berjalan masih pada OD-10 atau slice berikutnya.
- PASS Pint sepuluh berkas, suite penuh **108 tes / 1.815 asersi**, dan migrasi pada SQLite development serta MySQL 8.4.13 disposable. Bukti mencakup penolakan akses asing, rollback jalur ACC yang tidak layak tanpa alokasi/grup, perubahan tanggal pada request yang sama, retry, dan simulasi melintasi Sabtu, Minggu, libur serta ketidakhadiran. Verifikasi MySQL pada slice ini terbatas pada migrasi.

## Lanjutan · DES-01 · Retur, versi brief, dan histori

- **OPERATIONAL VERIFIED** untuk retur oleh Designer yang ditugaskan dan pengiriman ulang oleh Pengorder pada nomor request yang sama. Retur menghentikan konsumsi kapasitas simulasi tanpa alokasi. Resubmit menyimpan versi immutable, mempertahankan tautan yang tidak diubah, dan kembali ke posisi antrean menunggu sesuai waktu submit ulang. Pengorder dan Designer tertugaskan dapat membuka versi dan histori. ACC memeriksa versi yang dilihat Designer, sehingga keputusan terhadap brief lama ditolak. Klien versi pertama tetap dapat mengirim ACC tanpa field versi selama brief masih versi satu.
- PASS tes terarah **9 tes / 239 asersi**, suite PHP 8.5.13 **109 tes / 1.852 asersi**, Pint lima berkas, dan migrasi SQLite development. MySQL 8.4.13 disposable lulus uji upgrade dengan brief yang sudah tersimpan. Isi, author, dan tautan tetap sama di versi satu. Commit estimasi/ACC `c11c0e5` telah terverifikasi di `main`.
- Berikutnya akses grup Design sesuai penugasan dan notifikasi status. File privat dan kebijakan perubahan kategori/Designer pada brief yang sudah dikirim masih menunggu bagian terkait OD-08/10.

## Lanjutan · DES-01 dan MAIN-02 · Grup dan notifikasi Design

- **OPERATIONAL VERIFIED** untuk grup teks setelah ACC. Pengorder dan Designer tertugaskan bisa membaca, menulis, dan mengelola posisi baca. Admin, Manajer dan SPV dapat membaca sebagai pengawas tanpa hak mengirim. Role dan penugasan diperiksa saat membuka grup dan tujuan notifikasi. Designer yang pindah keluar Creative kehilangan akses tugas dan grup melalui sesi yang sama.
- Notifikasi brief baru dan resubmit ditujukan ke Designer. Retur dan ACC ditujukan ke Pengorder. Pesan grup memakai inbox, deduplikasi, mute dan antrean retry yang sama dengan pesan langsung. Isi internal tetap dibaca melalui API berizin.
- PASS tes terarah **3 tes / 172 asersi**, suite penuh **109 tes / 1.877 asersi**, serta Pint sepuluh berkas. Commit versi brief `8257e46` sudah terverifikasi di `main`. Lampiran, reassign operasional, penutupan grup, dan penyiaran Pusher eksternal tetap terbuka.

## Lanjutan · DES-03 · Timer kerja, review SPV, dan SLA penyerahan pertama

- **OPERATIONAL VERIFIED** di Portal development untuk mulai sesuai antrean dan penugasan, satu timer aktif per Designer, versi output teks, review SPV, serta jeda otomatis pekerjaan reguler ketika revisi SPV lain masuk. Revisi internal yang sedang berjalan tetap diteruskan. Jeda menyimpan task pemicu dan mempertahankan deadline task yang dijeda. Pengorder hanya dapat membaca versi yang disetujui SPV.
- Akhir timer kerja dibedakan dari akhir SLA. SLA memakai durasi yang disimpan saat ACC dan kalender WIB dari mulai pertama sampai penyerahan versi pertama yang lolos SPV. Dalam development, perhitungan menahan satu jam istirahat fleksibel pada hari kerja karena waktu istirahat aktual belum tercatat. Snapshot penyerahan pertama menyimpan versi, waktu, dan hasil terhadap deadline. Output memakai teks sintetis. File privat, tinjauan Pengorder, dan pengambilalihan review oleh Manajer saat SPV cuti atau sakit masih terbuka.
- PASS tes terarah **11 tes / 356 asersi**, suite penuh **110 tes / 1.935 asersi**, Pint sembilan berkas, serta migrasi SQLite development dan MySQL 8.4.13 disposable. Tes memverifikasi SLA lintas Jumat–Sabtu, timer idempoten, larangan dua timer, pemisahan hasil sebelum/sesudah ACC SPV, penolakan versi usang, dan deadline tetap ketika timer dilanjutkan. Commit grup/notifikasi `23d03cc` telah terverifikasi di `main`.

## Lanjutan · DES-03 · Review Pengorder dan klasifikasi revisi

- **OPERATIONAL VERIFIED** di Portal development untuk keputusan Pengorder atas versi terbaru yang sudah disetujui SPV. Batas 24 jam dimulai saat versi dibuka untuk Pengorder. Saat batas tercapai, task tetap menunggu tanpa ACC otomatis. Replay dengan versi, aktor, dan isi yang sama membaca keputusan tersimpan. Setiap versi menyimpan satu keputusan dengan alasan dan klasifikasi revisi.
- Persetujuan membuka tahap serah terima. Minor dalam kuota masuk ke penilaian estimasi Designer. Mayor dan minor di luar kuota masuk ke peninjauan untuk usulan task pengganti. Kuota hanya menghitung minor yang diterima dalam kuota snapshot ACC. SLA penyerahan pertama tetap tercatat. Pengorder mendapat notifikasi hasil dan Designer mendapat notifikasi keputusan. Tujuan notifikasi menggunakan izin task terkini.
- Referensi PRD DES-03, *Alur Design ODCS* tahap Review Pengorder Kerja, dan *Revisi Task Design* bagian SOP dan pengajuan task baru. Berikutnya penjadwalan dan pelaksanaan minor, alur persetujuan task pengganti, serta serah terima pada OD-08. Mekanisme tindak lanjut review kedaluwarsa masih terbuka.
- PASS Pint delapan berkas, tes terarah **11 tes / 387 asersi**, suite penuh **110 tes / 1.966 asersi**, dan migrasi SQLite development serta MySQL 8.4.13 disposable. Bukti mencakup pihak asing, versi yang belum diloloskan SPV, input revisi, pengajuan ulang, batas waktu, dan transisi persetujuan tanpa menutup task. Commit timer/SLA `b81b7fc` sudah terverifikasi di `main`.

## Lanjutan · DES-02/03 · Kapasitas dan pengerjaan revisi minor

- **OPERATIONAL VERIFIED** di Portal development untuk estimasi oleh Designer tertugaskan, alokasi terpisah dengan kalender yang sama, dan pengerjaan pada task serta putaran yang sama. Designer menyatakan apakah revisi bisa dibagi antarhari. Reservasi memakai ruang kalender yang masih tersisa. Sisa alokasi awal dilepas dari simulasi saat hasil menunggu review atau sudah diserahkan. Histori reservasi tetap tersimpan.
- Estimasi mempunyai tanggal mulai dan selesai tersendiri. Revisi baru masuk pemilihan pekerjaan pada atau setelah hari reservasi awal, setelah timer aktif selesai. Pemilihan mendahulukan koreksi SPV, pemulihan timer reguler yang sudah dijeda, lalu kuadran dan revisi minor yang siap dalam kuadran yang sama. Timer menautkan putaran dan persetujuan SPV menautkan versi baru. Target serta hasil SLA awal tetap tersimpan. Perencanaan ulang ketika durasi aktual melebihi estimasi atau kalender efektif berubah masih terbuka.
- Referensi PRD DES-02/03 dan *Revisi Task Design* bagian penjadwalan revisi minor dan alokasi kapasitas. Bukti mencakup alokasi Jumat, Sabtu, dan Senin, larangan membagi pekerjaan utuh, submit duplikat, larangan menjeda pekerjaan sendiri, prioritas terhadap order baru, review SPV, serta minor di atas kuota setelah versi revisi diserahkan.
- PASS Pint delapan berkas, tes terarah **11 tes / 417 asersi**, regresi **110 tes / 1.996 asersi**, dan migrasi SQLite development serta MySQL 8.4.13 disposable. Percobaan empat tes HTTP dengan MySQL berhenti saat provisioning Admin karena guard development hanya menerima SQLite. Validasi HTTP tetap menggunakan SQLite. Pengujian domain MySQL dan konfigurasi engine untuk staging masih terbuka pada G8. Commit review Pengorder `6c81bfd` sudah terverifikasi di `main`.
- Berikutnya DES-05. Hubungkan revisi mayor atau minor yang melampaui kuota dengan usulan Designer, keputusan Leader, dan pembuatan task pengganti secara atomik.

## Lanjutan · DES-05 · Usulan dan pembentukan task pengganti

- **OPERATIONAL VERIFIED** di Portal development untuk usulan Designer tertugaskan yang merujuk versi dengan revisi mayor atau minor di atas kuota. Antrean usulan tersedia untuk SPV dan Manajer. Usulan menunggu tanpa memakai kapasitas. Penolakan menyimpan alasan dan mempertahankan task asal. Persetujuan memvalidasi brief, kategori, Designer dan target melalui jalur pengajuan biasa, lalu membuat satu task berstatus pending dan menutup task asal pada transaksi yang sama.
- Pengorder dapat melihat tautan dari dan ke task pengganti. Histori brief baru menyimpan Designer yang menulis usulan. Histori task asal menyimpan keputusan penutupan serta mempertahankan hasil dan SLA. ACC biasa tetap dibutuhkan sebelum task pengganti masuk antrean. Serah terima dan rating tunggal yang dirujuk kedua task masih terbuka.
- Referensi PRD DES-05, *Revisi Task Design* bagian pengajuan task baru, dan *Skenario Uji Lintas Modul* kasus revisi mayor. Bukti HTTP mencakup izin, usulan duplikat, penolakan, rollback saat kebijakan kategori berubah, replay ACC Leader, penutupan asal, dan tautan dua arah.
- PASS Pint enam berkas, tes terarah **12 tes / 479 asersi**, regresi **111 tes / 2.058 asersi**, serta migrasi SQLite development dan MySQL 8.4.13 disposable. Percobaan migrasi awal MySQL menemukan nama indeks melebihi batas 64 karakter. Nama dipersingkat dan skema disposable yang kosong lulus migrasi ulang. Commit penjadwalan minor `d84eb7a` sudah terverifikasi di `main`.
- Berikutnya DES-04. Kerjakan persetujuan jeda dan audit timer secara terpisah dari interupsi Urgent Request, lalu pembatalan. DES-05 tetap menunggu jalur file/GA dan verifikasi serah terima sebelum rating diselesaikan.

## Lanjutan · DES-04 · Persetujuan jeda, jeda langsung, dan resume

- **OPERATIONAL VERIFIED** untuk permintaan jeda oleh Designer tertugaskan, antrean atasan, approval atau penolakan berdasarkan hierarki, dan jeda langsung oleh atasan. Selama keputusan menunggu, timer tetap aktif. Approval menutup sesi pada waktu keputusan. Resume membuka sesi baru pada task dan jenis pekerjaan yang sama, lalu menautkannya di audit. Deadline awal tetap tercatat.
- Keputusan dan retry terikat pada sesi yang dilihat. Jika hasil dikirim, revisi SPV menjeda timer, atau atasan menjeda langsung, permintaan lama ditandai sudah tergantikan. Permintaan lama tidak dapat menjeda timer berikutnya. Pengorder tetap dapat membaca waktu task yang diizinkan, sementara rincian permintaan jeda tersedia untuk Designer dan atasan dalam lingkupnya.
- Referensi PRD DES-04, *Audit Waktu Task Design* bagian Aturan mulai dan jeda, serta *Aksi per Peran Task Design*. PASS Pint delapan berkas, tes terarah **13 tes / 536 asersi**, regresi **112 tes / 2.115 asersi**, serta migrasi SQLite development dan MySQL 8.4.13 disposable. Commit task pengganti `e1bf148` sudah terverifikasi di `main`.
- Berikutnya alur pembatalan sebelum dan setelah ACC. Interupsi Urgent Request, dampak perubahan antrean, dan reassign tetap pekerjaan terpisah pada DES-04.

## Lanjutan · DES-04 · Pembatalan dan pelepasan kapasitas

- **OPERATIONAL VERIFIED** di Portal development untuk pembatalan langsung oleh Pengorder sebelum ACC, pengajuan pembatalan setelah ACC, keputusan SPV atau Manajer, serta pembatalan langsung oleh Leader setelah ACC. Pengajuan yang masih menunggu mempertahankan tahap kerja, timer, dan reservasi. Keputusan yang berlaku menutup timer jika ada, mengecualikan task dari estimasi berikutnya, dan mempertahankan histori kerja serta reservasi untuk audit.
- Permintaan dan keputusan dapat diulang dengan identitas aksi yang sama. Pembatalan langsung menggantikan pengajuan tertunda. Penutupan task asal oleh persetujuan pengganti juga membuat permintaan pembatalan tertunda berhenti berlaku. Pembatalan menonaktifkan penulisan pesan ke grup lewat pemeriksaan status yang sama. Inbox menyimpan keputusan penolakan untuk Pengorder dan pembatalan untuk pihak task lain yang berwenang.
- Referensi PRD DES-04 serta *Alur Design ODCS* bagian Pembatalan task Design. Bukti mencakup estimasi sebelum dan sesudah pembatalan, larangan ACC atas brief yang dibatalkan, izin Leader, kelanjutan saat ditolak, penutupan timer dengan histori alokasi, serta konflik keputusan yang sudah tergantikan.
- PASS Pint delapan berkas, tes terarah **14 tes / 599 asersi**, regresi **113 tes / 2.178 asersi**, serta migrasi SQLite development dan MySQL 8.4.13 disposable. Commit jeda `6fabf14` sudah terverifikasi di `main`.
- Urgent Request, perubahan target setelah ACC, dan reassign tetap terbuka. Direktori Creative Space dapat dikerjakan secara independen dari konfigurasi OD-10.

## Lanjutan · CSP-01 · Direktori internal, nama, dan histori keanggotaan

- **OPERATIONAL VERIFIED** di Portal development untuk daftar/pencarian dan showcase anggota Creative aktif dengan ID akun yang sama. Sumbernya adalah keanggotaan, divisi, role, onboarding, dan pembatasan akun Portal saat permintaan dibuka. Nama dapat dikoreksi Leader sesuai hierarki pengelolaan. SPV mengelola nama Designer. Koreksi menyimpan nilai sebelum/sesudah serta aktor tanpa mengubah role.
- Riwayat periode tersedia bagi anggota Creative yang masih aktif untuk dirinya, bagi Admin/Manajer sesuai lingkup pengelolaan, dan bagi SPV untuk periode Designer. Resign menghapus anggota dari direktori serta showcase. Saat kembali, identitas yang sama menampilkan rentang lama dan baru. Profil baca tidak memuat kontak atau nilai.
- Referensi PRD CSP-01, *Direktori dan Showcase Creative*, *Profil Anggota Divisi Creative*, dan *Report Bulanan Creative*. Jabatan, spesialisasi, foto privat, availability, serta publikasi dan akses luar Creative tetap menunggu OD-08/12. Profil development mengembalikan nilai kosong saat sumber tersebut belum tersedia.
- PASS Pint tiga berkas, tes Creative Space operasional dan fixture **4 tes / 94 asersi**, serta regresi **114 tes / 2.236 asersi**. Commit pembatalan Design `0c63346` sudah terverifikasi di `main`.
- Berikutnya FRM-01. Kerjakan draft privat dan preview tanpa respons secara independen dari izin penerbitan dan akses publik OD-14.

## Lanjutan · FRM-01 · Draft privat dan preview Form

- **OPERATIONAL VERIFIED** di Portal development untuk draft privat milik Admin, Manajer atau SPV yang membuatnya. Pengajuan ulang dengan UUID dan definisi yang sama membaca draft tersimpan. Penyimpanan ulang memakai nomor revisi agar editor tidak menimpa perubahan dari tab lain. Mode login menjadi nilai awal dan opsi edit respons dimulai nonaktif. Mode publik dapat dipilih dalam definisi draft.
- Definisi mendukung teks pendek, paragraf, pilihan tunggal, pilihan ganda, dropdown dan tanggal. Kunci bagian, pertanyaan dan pilihan tetap terpisah dari label. Preview memeriksa tipe, tanggal dan jawaban wajib pada jalur yang terlihat. Cabang menggunakan pilihan pada bagian saat ini menuju bagian setelahnya. Referensi yang dihapus, siklus dan kiriman jawaban tersembunyi ditolak. Preview tidak menyimpan respons.
- Referensi PRD FRM-01/02, *Pembuatan dan Penerbitan Form*, *Pengalaman Pengisian Form*, dan *Tabel Form*. Penerbitan, tautan publik, respons, izin kolaborasi, edit dan ekspor operasional tetap terbuka pada OD-14. Penyimpanan fixture tetap terisolasi.
- PASS Pint lima berkas, tes terarah **9 tes / 131 asersi**, regresi **115 tes / 2.281 asersi**, serta migrasi SQLite development dan MySQL 8.4.13 disposable. Commit direktori `747d8e8` sudah terverifikasi di `main`.
- Berikutnya PRO-01/03. Kerjakan pengajuan Video internal dan Foto yang kontraknya tersedia, lalu ACC brief Video oleh dua pihak pada versi yang sama. Delegasi akun sosial, kuota, dan arsip file tetap menunggu OD-08/11.

## Lanjutan · PRO-01/03 · Pengajuan Video internal dan Foto mandiri

- **OPERATIONAL VERIFIED** di Portal development untuk draft privat, brief berversi, submit, dan pembacaan permintaan oleh Pengorder serta Admin/Manajer setelah submit. Pengajuan menyimpan identitas Pengorder dan pengirim, yang sama untuk jalur langsung ini. Video internal membutuhkan tujuan, durasi, konsep dan kanal distribusi. Foto mandiri membutuhkan jenis produk/model dan subjek.
- Video masuk praproduksi setelah Pengorder dan Manajer berbeda menyetujui versi brief yang sama. Pembuatan Video internal oleh Manajer tetap tertutup pada jalur ini sebagaimana koridor fixture. Perubahan brief selama review membutuhkan dua keputusan baru. Versi dan ACC terdahulu tetap tersedia. Foto masuk antrean pemeriksaan kebutuhan, tanpa menetapkan PIC atau mengaku sudah memiliki moodboard.
- Referensi PRD PRO-01/03, *Pengajuan Video dan Foto*, *Workflow Produksi Video dan Foto*, dan *Tabel ODCS*. Penugasan per tahap, agenda bersama, script, moodboard, revisi hasil, penyerahan, delegasi akun sosial, serta kuota dan distribusi file nyata masih terbuka pada PRO-01–03 dan OD-08/11.
- PASS Pint delapan berkas, tes terarah **7 tes / 202 asersi**, regresi **116 tes / 2.339 asersi**, serta migrasi SQLite development dan MySQL 8.4.13 disposable. Bukti mencakup draft belum lengkap, akses sebelum/sesudah submit, ACC versi lama, dua pihak berbeda, retry, dan pemisahan jalur Foto serta fixture. Commit draft Form `aa6f969` sudah terverifikasi di `main`.
- Berikutnya RTL-03. Kerjakan katalog cabang dan riwayat koreksi dari aturan identitas yang tersedia. Integrasi master dan penyelesaian kandidat ambigu tetap pada OD-13.

## Lanjutan · RTL-01/03 · Katalog cabang dan vendor Retail

- **OPERATIONAL VERIFIED** di Portal development untuk pencarian, pembuatan, koreksi dan histori cabang. Manajer menulis dan SPV membaca. Kode internal serta ID cabang tetap ketika nama, lokasi atau kode resmi berubah. Permintaan yang identik mendaur ulang ID. Benturan kode resmi atau kombinasi nama/lokasi mengembalikan kandidat untuk ditinjau, tanpa mengubah histori cabang lain. Nama sama dengan lokasi berbeda dapat dikonfirmasi secara eksplisit sebagai cabang berbeda.
- Normalisasi nama dan lokasi memakai aturan yang sama pada fixture dan Portal dengan penyimpanan terpisah. Koreksi memeriksa revisi yang dilihat, menyimpan nilai lama dan baru, alasan serta aktor. Katalog vendor operasional memuat Fushion dan Mireco sesuai Guidebook.
- Referensi PRD RTL-01/03, *Branding dan Timeline Toko*, *retail_stores*, dan *Vendor Retail Store*. Sumber master kode cabang, koneksi ke task KV, izin lihat tambahan, agenda dan tahap Branding, dan laporan performa Retail masih terbuka.
- PASS Pint enam berkas, tes terarah **6 tes / 131 asersi**, regresi **117 tes / 2.389 asersi**, serta migrasi SQLite development dan MySQL 8.4.13 disposable. Bukti mencakup ambiguitas, identitas yang sama setelah rename, retry dengan dua kunci asal, benturan kode resmi dan histori yang tetap utuh. Commit produksi intake `0d1f498` sudah terverifikasi di `main`.

## Lanjutan · RTL-03 · Izin baca Branding per akun

- **OPERATIONAL VERIFIED** di Portal development untuk grant dan revoke oleh Manajer. Izin dapat dibaca dari sesi akun yang sama segera setelah perubahan. Izin mencakup katalog serta histori cabang. Aksi ubah cabang, akses daftar vendor, maupun hak modul lain tetap mengikuti pemeriksaan masing-masing. Grant yang dihentikan tetap tersimpan sebagai histori dan tindakan Manager tercatat di audit akun.
- Referensi PRD RTL-03 dan *Branding dan Timeline Toko* bagian akses. PASS Pint empat berkas, tes terarah **6 tes / 148 asersi**, dan regresi **117 tes / 2.406 asersi**. Tes mencakup role yang ditolak, grant dan revoke ganda, akses baca melalui sesi lama dan penolakan hak tulis. Commit Retail katalog `2e4f24f` sudah terverifikasi di `main`.

## Integrasi lanjutan · Bukti runtime dan posisi pekerjaan

- Baseline sesi ini `2ff45faba03127c5911c97fec6386d4d03064ff7` dengan **107 tes / 1.769 asersi**. Suite terakhir PHP 8.5.13 lulus **117 tes / 2.406 asersi**. `composer validate --no-check-publish` dan `composer check-platform-reqs` lulus memakai dependency lock repository. SQLite development mencatat **40 migrasi** dan `PRAGMA foreign_key_check` bersih.
- MySQL 8.4.13 berhasil memasang **40 migrasi** pada basis data disposable kosong, rollback 11 migrasi sesi ini, lalu memasang kembali 11 migrasi. Harness lokal `scratch/cu-verify-continuation-mysql.php` memverifikasi dua koneksi yang berebut timer Designer, peralihan setelah timer ditutup, serta histori yang tetap ada. MySQL juga menolak ACC Video untuk versi yang tidak ada, pihak ganda, atau dua persetujuan oleh aktor yang sama. Data sintetis harness dibersihkan.
- Tes HTTP operasional tetap menggunakan SQLite sesuai guard Portal development. Perubahan pada sesi ini tidak memperluas guard ke staging atau produksi. Penerimaan G1–G8, provider Doran dan Pusher resmi, kebijakan file/retensi, restore, serta pengujian operasional staging masih menunggu pemilik keputusan/penerimaan yang terkait.

| Area | Posisi dan pekerjaan tersisa |
| --- | --- |
| Portal Foundation dan Main App | Onboarding serta lifecycle, sesi, preferensi, tiket login, chat teks, notifikasi dan retry teruji di development. Lengkapi tiket biasa, dashboard operasional, storage privat, Doran/Pusher resmi dan bukti G1/G2. |
| Design | Draft sampai ACC, kapasitas, timer, review dan revisi, usulan pengganti, jeda dan pembatalan teruji di development. Berikutnya perubahan target setelah ACC, Urgent Request, reassign, serah terima dan rating, serta tugas eksternal/Big Project. OD-08/10 masih mengatur produksi. |
| Video dan Foto | Intake dan dua ACC Video teruji di development. Lanjutkan penugasan, tahap produksi, moodboard, agenda bersama, versi keluaran dan serah terima. Delegasi sosial, aturan kuota dan penyimpanan/distribusi riil menunggu OD-08/11. |
| Creative Space | Direktori dan histori keanggotaan teruji. Jabatan, spesialisasi, foto, availability, rubrik, presensi, penerbitan dan ekspor terhubung ke OD-08/12. |
| Retail Store | Katalog cabang/vendor dan izin baca teruji. **Pekerjaan independen berikutnya RTL-03** adalah agenda pembukaan, revisi jadwal, empat tahap Branding, dan kalender dengan hitungan toko unik. Lanjutkan lifecycle KV dan pelaporan dengan OD-13 untuk master dan keputusan yang belum tersedia. |
| Form | Draft dan preview teruji. Lanjutkan penerbitan berversi dan respons setelah cakupan izin/publikasi diputuskan. Akses publik, edit respons, ekspor dan retensi mengikuti OD-08/14. |
| Integrasi | Regresi SQLite, skema MySQL, dan constraint pilihan teruji. Validasi domain MySQL melalui HTTP, pemulihan data, staging dan penerimaan lintas modul masih terbuka. |

## Lanjutan · RTL-03 · Agenda, tahap pembukaan, dan kalender Branding

- **OPERATIONAL VERIFIED** di Portal development untuk pembuatan agenda idempoten, perubahan jadwal dengan revisi, pencatatan tanggal aktual, empat tahap, koreksi dan pembatalan. Histori menyimpan tanggal dan tahap sebelum/sesudah, pelaku, alasan, dan waktu. Status selesai memerlukan semua tahap wajib yang berlaku selesai. Tahap yang tidak berlaku memerlukan catatan alasan.
- Kalender menampilkan 12 bulan, menghitung toko unik, mengecualikan pembatalan, dan mengikuti tanggal terbaru ketika agenda bergeser bulan atau tahun. Penanda keterlambatan dan progres dihitung terpisah. Katalog dapat menampilkan cabang tanpa jadwal. Hak baca mengikuti grant Branding dan tindakan tulis tetap pada Manajer. Integrasi tugas KV, periode pembanding dan sumber master cabang tetap terbuka.
- Referensi PRD RTL-03, *Branding dan Timeline Toko*, *retail_store_openings*, dan *retail_opening_stages*. PASS Pint delapan berkas, tes terarah **7 tes / 201 asersi**, regresi akhir **118 tes / 2.459 asersi**, dan migrasi ke-41 pada SQLite development serta MySQL 8.4.13 disposable. Commit grant dan bukti integrasi `e6f447f` sudah terverifikasi di `main`.
- **Checkpoint berikutnya RTL-01/02.** Buat task KV dari ID cabang dan vendor yang sudah tersedia. Mulai dari kewenangan Manajer, Designer aktif, CC baca, idempotency dan histori. Gunakan aturan ACC CEO di luar portal untuk tahap berikutnya. Campur tangan provider email, impor cabang produksi, kebijakan file, dan penerimaan G1–G8 masih menunggu keputusan terkait.
