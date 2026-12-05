# CU-BE-02: PRD, ERD dan batas fondasi Laravel 13

## Sumber dan baseline

- Guidebook `anjskurniawan/project-notes`, `main` saat pemeriksaan: `ff29bb1d8f90cd954bc4d67c79c2c7d585333560`. Acuan: `Creative Universe/PRD Creative Universe.md`, `Skema Database/ERD Creative Universe.md`, katalog akun/otorisasi/onboarding dan spesifikasi tabel masing-masing. Blueprint logis dan catatan implementasi historis bukan bukti fitur sudah ada.
- Aplikasi: `C:/laragon/www/creative-universe-new`, working tree rebuild lokal di atas `5ed532c4e606a8bd1e9ee92ce92f08fe873d3d09`. Tidak ada fetch, pull atau push aplikasi. PHP CLI 8.5.7, Laravel 13.45.0, PHPUnit 12.5.47. Development SQLite file; tes SQLite `:memory:`.
- `artisan migrate:status`: keempat migrasi skeleton berstatus Ran. PHPUnit: 3 tes, 6 asersi lulus. `route:list --except-vendor` tidak menemukan route aplikasi. Hasil ini tidak membuktikan implementasi kebutuhan produk.

## Fondasi: kontrak target dan acceptance

| PRD | ERD dan kondisi aktual | Kontrak fondasi serta tes yang harus ada |
| --- | --- | --- |
| FND-01 | `users`, `departments`, `auth_identities`, `roles`, `user_roles`, `role_permissions`, `user_permissions`, `auth_audit_events`; hanya `users` starter tersedia | Satu pintu login, jalur lokal Admin dan Doran dipisah secara eksplisit. Akun stabil menurut `(provider, provider_subject)`, bukan email/username. Hash hanya untuk lokal. Sesi stateful Laravel; jangan menjadikan token Sanctum sebagai kontrak portal. Uji email kosong, duplikat subject ditolak, Doran tanpa hash, Admin aktif, kegagalan Doran tidak jatuh ke login lokal, dan akses Home sesuai role. |
| FND-02 | `onboarding_states`, `creative_approval_requests`, `creative_profiles`, `creative_memberships`, `specializations`, join profil-spesialisasi belum ada | Katalog menggunakan kode divisi stabil. Sesi calon anggota terbatas; non-Creative selesai setelah setup. Pengajuan Creative pertama menunggu keputusan berizin. Uji akses langsung ditolak saat pending, persetujuan terlihat tanpa refresh manual, hasil penolakan berujung login dan akun/identitas sementara dibersihkan, serta keputusan kedua tidak membuat efek ganda. Mekanisme untuk membaca penolakan setelah pembersihan masih gate OD-05. |
| FND-03 | Laravel `sessions` menyimpan payload, `last_activity`, dan `user_id` nullable berindeks tanpa FK; bukan `account_device_sessions`. `user_preferences`, histori role/keanggotaan serta metadata pencabutan belum ada | Driver sesi dipisah dari registry domain perangkat. Uji empat perangkat aktif, perangkat kelima hanya setelah pencabutan milik sendiri, revoke/logout, izin terbaru, resign efektif, dan reaktivasi dengan identitas stabil. Simpan hash token perangkat, bukan cookie. Uji dua koneksi pada DB SQLite file terisolasi dan ulangi invariannya di MySQL. |

## Perbedaan yang tidak boleh diwariskan diam-diam

- `users` starter mewajibkan `name`, `email` dan `password`; desain memerlukan akun pra-onboarding dengan nama, divisi dan email opsional. Kredensial lokal milik `auth_identities`, bukan `users`. `password_reset_tokens` berbasis email adalah fasilitas skeleton, bukan jalur pemulihan yang disetujui. Untuk CU-BE-03, ubah lewat migrasi lanjutan dan verifikasi fresh serta upgrade dari skeleton; jangan pakai `migrate:fresh` pada DB development.
- `sessions.user_id`: katalog driver menyebut FK tetapi skeleton tidak menerapkannya. Pertahankan sesi anonim. Usulkan keputusan fisik FK dan kebijakan pembersihan secara eksplisit bersama pencabutan sesi. Cache, queue, Sanctum, dan health tidak menggantikan tabel domain maupun otorisasi aplikasi.
- Satu role utama aktif, HRD izin tambahan, keputusan menggunakan izin server terkini. Jangan mengunci matriks approval, mekanisme alih pejabat, nilai throttle, TTL, pemulihan Admin, atau aturan produksi katalog pada nilai contoh. OD-03/04/05 tetap terbuka untuk bagian yang terpengaruh; aturan Doran riil OD-06 terpisah.

## Cakupan kartu berikutnya

| PRD | Area ERD | Kartu dan bukti penerimaan minimal |
| --- | --- | --- |
| MAIN-01 | Proyeksi portal dari akun dan domain sumber | 07, 09: Home/dashboard dan deep link menegakkan izin yang sama. |
| MAIN-02 | Percakapan, member, pesan, file/referensi, notifikasi dan penerima | 08, 10: grup Design tunggal setelah ACC, notifikasi idempoten per penerima, izin tujuan diperiksa ulang. |
| MAIN-03 | Tiket, event dan file | 09: satu klaim aktif; jalur tiket login tanpa sesi tidak menautkan akun dari kontak. |
| DES-01 s.d. DES-06 | Task/assignment/versions/reviews plus detail Design, alokasi, kalender, SLA dan histori | 10, 11: kuota setelah ACC; review mengacu versi milik task; reassign, revisi dan rating menjaga histori. |
| PRO-01 s.d. PRO-03 | Detail produksi, agenda bersama, PIC, akun dan kuota | 12, 13: dua ACC Video pada versi sama, kuota atomik, publikasi terpisah, moodboard Foto berversi. |
| CSP-01 s.d. CSP-03 | Profil dan rentang anggota, assessment, rubrik, nilai, event | 14, 15: identitas stabil, akses ringkasan/detail/PDF dipisah, rapor terbit memakai bukti versi terbit. |
| RTL-01 s.d. RTL-04 | Cabang, agenda, vendor, KV, assignee/CC, file/event | 16: vendor dan assignee wajib, CC baca, rekam ACC eksternal, jadwal dan deadline terpisah. |
| FRM-01 s.d. FRM-04 | Form, versi, grant, respons, jawaban, token edit rancangan | 17: preview tanpa respons, versi immutable, satu respons per akun per Form pada mode login, ekspor berizin. |
| Lintas produk | Integrasi, konsistensi, snapshot audit, operasi | 18: bukti MySQL target dan staging, layanan riil nonproduksi berizin serta acceptance rilis; tidak diklaim melalui SQLite. |

CU-BE-03 dapat menyiapkan struktur katalog dan fixture sintetis yang tidak mengunci kebijakan. Gate migrasi penuh: kontrak skema sesuai bagian relevan OD-03/04/05, fixture tidak mengandung data/rahasia riil, uji constraint negatif dan lifecycle migrasi SQLite. Jangan melanjutkan ke implementasi otorisasi sebelum gate kartu sebelumnya terpenuhi.
