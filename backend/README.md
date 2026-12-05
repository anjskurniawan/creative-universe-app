# Creative Universe · Backend lokal

Backend baru memakai Laravel 10.50.3. Dari folder ini, jalankan migrasi SQLite lokal lalu buat akun Admin pengembangan dari terminal interaktif.

```bash
php artisan migrate
php artisan account:create-local-admin
php artisan test
```

Masukkan nama, username, kata sandi minimal 6 karakter, dan konfirmasinya. Prompt kata sandi memakai input tersembunyi. Akun lokal tidak memerlukan email. Username dan hash kata sandi disimpan di auth_identities. Role Admin ditetapkan dalam transaksi yang sama. Tes memakai SQLite in-memory.

## Katalog Home dan driver sesi

`GET /api/home` membaca katalog `modules` dan izin navigasi `role_permissions`. Izin navigasi tidak menggantikan pemeriksaan akses endpoint. `modules_status` bernilai `unavailable` jika katalog gagal dimuat, tanpa menghilangkan profil dan ringkasan Home.

Driver sesi bawaan tetap `file`. Untuk mencoba driver database di lingkungan pengujian, terapkan migrasi terlebih dahulu, lalu gunakan `SESSION_DRIVER=database`. Payload sesi database dienkripsi secara default dengan kunci aplikasi. Perpindahan driver tidak membawa sesi lama; pengguna harus login ulang. Jika konfigurasi Laravel di-cache, perbarui cache konfigurasi sebelum menguji perubahan. Jangan gunakan salinan sesi lokal sebagai sesi produksi.

## API sesi Admin lokal

| Endpoint | Respons |
| --- | --- |
| GET /sanctum/csrf-cookie | 204 dan cookie CSRF untuk klien browser atau uji HTTP |
| POST /api/auth/local/login | 200 dengan id, name, username, dan role. Terima username dan password. Kredensial keliru menghasilkan 401. Validasi menghasilkan 422. |
| GET /api/auth/me | 200 dengan profil sesi. Tanpa sesi menghasilkan 401. Role Admin yang sudah dicabut menghasilkan 403 dan mengakhiri sesi. |
| POST /api/auth/logout | 204 dan sesi berakhir |

Kirim Accept: application/json dan pertahankan cookie. Untuk POST, baca cookie XSRF-TOKEN, dekode URL, dan kirim sebagai header X-XSRF-TOKEN. Login menggunakan rate limit 5 permintaan per menit. Jalankan php artisan test --filter=LocalSessionTest untuk tes otomatis.

## API onboarding Creative

- GET /api/auth/onboarding membaca status sendiri dan katalog divisi pada sesi Doran.
- POST /api/auth/onboarding menerima name, department_id, dan whatsapp_number.
- GET /api/auth/creative-approvals membuka antrean untuk pemeriksa berwenang.
- POST /api/auth/creative-approvals/{id}/decision menerima decision, role untuk approved, atau hanya decision untuk rejected.

Jalankan php artisan test --filter=OnboardingTest untuk mencoba alur dengan identitas Doran simulasi. Login Doran nyata masih menunggu integrasi. Katalog awal hanya berisi Creative.

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains over 2000 video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the Laravel [Patreon page](https://patreon.com/taylorotwell).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Cubet Techno Labs](https://cubettech.com)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[Many](https://www.many.co.uk)**
- **[Webdock, Fast VPS Hosting](https://www.webdock.io/en)**
- **[DevSquad](https://devsquad.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[OP.GG](https://op.gg)**
- **[WebReinvent](https://webreinvent.com/?utm_source=laravel&utm_medium=github&utm_campaign=patreon-sponsors)**
- **[Lendio](https://lendio.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Login web otomatis

POST /api/auth/login menerima username dan password memakai sesi web dan CSRF. Username yang terdaftar sebagai identitas lokal memakai pemeriksa Admin lokal. Username lain memakai pemeriksa Doran. Upaya berbagi batas per menit dengan endpoint eksplisit sumber yang sama.

## Login Doran

POST /api/auth/doran/login menerima username dan password dengan sesi web dan CSRF. Atur DORAN_API_URL, DORAN_API_KEY, dan DORAN_SUBJECT_FIELD di environment. DORAN_SUBJECT_FIELD adalah path respons untuk pengenal karyawan stabil yang dikonfirmasi IT. Jalankan php artisan test --filter=DoranSessionTest untuk menguji integrasi dengan respons simulasi.

GET /api/auth/onboarding returns prefill.username and prefill.email from the Doran login. Email is optional and can populate users.email at login.

GET /api/auth/creative-approvals/{id} returns application details and role options with availability for authorized reviewers.

## Menu terminal pemeriksa onboarding

Dari Git Bash di folder backend, jalankan php artisan onboarding:review. Jika prompt kata sandi tersembunyi tidak berjalan di Git Bash, gunakan winpty php artisan onboarding:review. Menu membuka server loopback sementara, meminta login Admin lokal, lalu menyediakan antrean, detail, persetujuan dengan role, penolakan dengan konfirmasi, dan keluar. Cookie dan CSRF dikelola selama perintah berlangsung. Aksi simpan meminta konfirmasi.

The reviewer menu shows the role recorded on the application. Before approval, it shows Belum ditetapkan.

Untuk menyetujui lewat terminal, pilih Tetapkan role, pilih role yang tersedia, lalu konfirmasi persetujuan. Pilihan role masih sementara hingga konfirmasi. Backend menyimpan role dan persetujuan dalam satu transaksi. Pemeriksa tetap bisa menolak dengan alasan.

Detail pemeriksaan menampilkan nama lengkap dan divisi saat pengajuan, serta WhatsApp profil terkini melalui application.current_whatsapp_number. Ketiga atribut wajib sudah terisi pada kedua akun dummy. Email adalah isian otomatis opsional dari sesi Doran.

## Menu utama terminal

Menu utama terminal dibuka dengan php artisan creative:terminal. Login satu kali sebagai Admin lokal, lalu pilih Sesi saya, Daftar akun, Persetujuan Creative, atau Keluar. Persetujuan Creative menyediakan Lihat antrean, Buka permohonan, dan Kembali. Perintah onboarding:review tetap menjadi alias. Endpoint GET /api/auth/local/accounts hanya menerima sesi Admin lokal aktif dan memberikan daftar akun baca saja berisi ID, nama, divisi, status onboarding, dan role.

Menu Detail akun membuka profil berdasarkan ID melalui GET /api/auth/local/accounts/{id}. Hanya sesi Admin lokal aktif yang dapat membacanya. Detail berisi nama, username dan sumber login, email tersimpan, WhatsApp, divisi, onboarding, role aktif, dan tanggal pembuatan. Login Doran mengisi users.email yang kosong jika respons memuat email valid dan email belum digunakan akun lain. Email yang sudah tersimpan tetap dipertahankan. Benturan email tidak menghalangi login atau menggabungkan akun. Akun lama memperoleh email saat login Doran berikutnya.

Detail akun di terminal memakai label tabel.kolom. Username ditampilkan sebagai auth_identities.username dan sumber login sebagai auth_identities.provider, masing-masing pada baris terpisah untuk setiap identitas.

## Uji login Doran dari terminal

Terminal menyediakan pilihan Admin lokal dan Doran. Sesi Doran dapat membuka Sesi saya, Onboarding saya, dan Keluar. Pada lingkungan lokal DORAN_SUBJECT_FIELD memakai id untuk pengujian. Login Doran nyata, baca onboarding, dan logout sudah diuji melalui HTTP dengan salinan SQLite. Stabilitas id dan katalog divisi resmi masih perlu dikonfirmasi sebelum produksi.

Menu terminal memakai kunci pilihan divisi-<id> (misalnya divisi-1). Backend menerima ID angka dari pilihan itu. Verifikasi mencakup dua entri katalog dan regresi HTTP 422 karena nama divisi sebelumnya terbaca sebagai ID 0.

## Status akses akun

Admin lokal dapat menangguhkan atau mengaktifkan kembali akun lain dari Detail akun melalui PATCH /api/auth/local/accounts/{id}/access. Kirim access_status dan reason. Aksi memerlukan konfirmasi di terminal. Perubahan dicatat secara atomik dan status onboarding serta role dipertahankan. Sesi lama ditolak pada permintaan berikutnya dan pengguna perlu login kembali setelah pengaktifan.

## Perpindahan divisi API awal

API awal perpindahan divisi tersedia untuk pengguna Doran sendiri dan Admin lokal. Pemilihan Creative membuat permohonan menunggu dan mengakhiri role aktif. Pemilihan divisi lain memberikan role User. Perubahan status akun dan pekerjaan aktif masih perlu penanganan lebih lanjut. Menu terminal sekarang tersedia.

Menu terminal mendukung Pindah divisi untuk pengguna Doran dan dari Detail akun oleh Admin lokal. Creative membuat permohonan menunggu persetujuan serta mengakhiri role aktif. Divisi non-Creative menetapkan role User. Jika ada permohonan menunggu, perubahan ditolak. Selesaikan penanganan penugasan aktif sebelum integrasi modul kerja.

## Pengelolaan akun melalui terminal

Admin lokal dapat mengelola role, mencabut semua sesi, memberi atau mencabut izin assessment.hrd untuk role User, mereset password identitas lokal, mengoreksi nama/email/WhatsApp atau username lokal, serta membaca riwayat tindakan dari Detail akun. Semua perubahan meminta alasan. Username Doran mengikuti sumber. Pencarian daftar akun mendukung nama/username dan filter akses, role, onboarding, serta divisi. Creative memerlukan persetujuan sebelum role Creative diberikan. Admin sendiri dan role Admin dilindungi dari perubahan role atau reset melalui jalur ini.

## Izin Sub App

Pengelolaan izin tambahan di terminal berada di Detail akun → Izin Sub App → Creative Space → Assessment HRD. Pemberian dan pencabutan tetap memakai permission assessment.hrd pada user_permissions. Izin ini hanya untuk akun dengan role User dan tidak mengubah role utama. Pilihan izin Sub App lain ditambahkan setelah kebutuhannya ditetapkan.

Doran username, password, and email are read-only for users and administrators. Valid email is refreshed at successful login if unique. Name and WhatsApp remain editable.

## Hierarki perubahan role

Perubahan atau pencabutan role setelah onboarding mengikuti hierarki. Admin dapat mengelola role akun lain, termasuk Admin lokal. Manajer dapat mengelola SPV, Creative Agent, dan User. SPV dapat mengelola Creative Agent dan User. Setiap pemeriksa hanya memilih role di bawah wewenangnya, kecuali Admin yang dapat mengelola Admin lain. Role diri sendiri tidak diubah melalui jalur ini. Role Creative tetap memerlukan persetujuan onboarding dan slot Manajer/SPV tetap diperiksa. Penetapan awal Manajer atau SPV saat persetujuan onboarding tetap dilakukan Admin.

## Profil dan sesi pengguna

Menu terminal menyediakan Profil saya untuk melihat nama, username, email, WhatsApp, divisi, role, status akun, dan status onboarding. Pengguna dapat memperbarui nama dan WhatsApp setelah onboarding selesai. Endpoint GET dan PATCH /api/auth/account memakai sesi sendiri. POST /api/auth/logout-all mencabut seluruh sesi dan token Creative Universe, termasuk sesi saat ini. Password, username, dan email Doran tetap mengikuti sumber. Pindah divisi tetap memakai alur persetujuan Creative yang sudah ada.

## Pengaturan akun tambahan

Pengaturan akun menyediakan foto profil privat JPEG/PNG/WebP maksimal 5 MB, tema light/dark/auto dan bahasa id yang tersimpan per akun, serta perubahan kata sandi lokal dengan pemeriksaan kata sandi saat ini. Sesi lain dan token dicabut setelah perubahan password lokal. Akun dengan identitas Doran tidak dapat mengubah password melalui Creative Universe. Nilai bawaan id dan auto serta batas foto merupakan pilihan awal untuk review. Terminal menerima path foto dan tidak menyediakan crop. Daftar perangkat aktif, pencabutan per perangkat, dan riwayat login sudah tersedia.

## Perangkat dan riwayat login

Menu Pengaturan akun menyediakan Perangkat aktif dan Riwayat login. Pengguna dapat mencabut sesi perangkat lain berdasarkan ID. Logout tetap dipakai untuk perangkat saat ini. Backend menyimpan metadata di account_device_sessions dan peristiwa autentikasi di auth_audit_events. Riwayat pengguna hanya berisi peristiwa yang dapat dikaitkan dengan akun. Kegagalan Doran yang belum diketahui pemiliknya disimpan tanpa user_id dan tidak tampil pada riwayat pribadi. Sesi sebelumnya didaftarkan saat permintaan privat berikutnya. Batas tidak aktif mengikuti session.lifetime. Retensi audit masih keputusan terbuka.
