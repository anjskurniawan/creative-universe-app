# CU-FE-01 | Catatan review

Wireframe offline, konten sintetis. Selector di luar produk adalah alat review, bukan mekanisme perubahan role riil. Tombol tujuan selain pilihan frame adalah mock. Tidak ada login, backend, penyimpanan, jaringan, atau validasi izin sebenarnya.

## Matriks Home

| Persona | Fokus | Katalog contoh |
| --- | --- | --- |
| User | Request sendiri | ODCS Request |
| User + HRD | Home User yang sama | Request dan bagian HRD Assessment; HRD bukan role baru |
| Designer | Pekerjaan Design ditugaskan | Request, Design, Creative Space |
| Video | Pekerjaan produksi ditugaskan | Request, Produksi, Creative Space |
| Content Creator | Konten ditugaskan | Request, Produksi, Creative Space |
| Video Analyst | Pekerjaan produksi ditugaskan | Request, Produksi, Creative Space |
| SPV | Pengajuan Creative | Dashboard Pimpinan, Request, Design, Creative Space; tanpa Produksi |
| Manajer | Pengajuan Creative | Dashboard Pimpinan, Request, Design, Produksi, Creative Space, Retail Store |
| Admin | Dashboard Admin | Dashboard Admin, Request, Design, Produksi, Creative Space |

Katalog ini contoh konservatif, bukan matriks izin lengkap. Akses objek dan tindakan tetap mengikuti izin sumber. Perubahan persona melalui selector menampilkan Home yang sesuai sebagai simulasi, bukan sinkronisasi.

## State dan kontrak bersama

Tersedia, modul sementara dimatikan, katalog kosong, ringkasan gagal, 403, 404, tujuan hilang/akses berubah, maintenance, modul sementara tidak tersedia, dan login diperlukan. Bagian kerja kosong dicontohkan pada Creative Agent. User tidak menampilkan panel tindak lanjut ketika tidak ada tindakan. Status Login hanya menunjukkan tujuan, bukan layar Login.

Navbar dipakai bersama: Home, Aplikasi, Messages, Notifikasi, Akun. Katalog Home dan launcher memakai daftar contoh yang sama. Sidebar portal berubah menjadi drawer pada lebar 700 px ke bawah. Konten halaman lain dimount di area main; navbar/sidebar dan menu akun tetap konsisten. Status tujuan berdiri sendiri agar bisa dipakai pada konteks tanpa sesi. Ini kontrak visual, bukan komponen atau API implementasi.

## Keputusan terbuka dan batas

Penetapan rinci modul per role, lingkup data dan tindakan, isi serta urutan pintasan, dan perilaku pemulihan riil masih perlu keputusan di kartu/modul pemilik. Akses tambahan Retail dan Form tidak diasumsikan. Link Bantuan/Login serta tombol modul hanya placeholder, tidak menavigasi ke layar lain. Tidak ada simulasi akses objek atau pembaruan role otomatis. Verifier Edge headless lulus untuk semua 18 frame pada 320, 390, 759, 761, 1440, dan 1920 px; bukti di preview-check. Pemeriksaan tambahan breakpoint 699, 700, dan 701 px menunjukkan tidak ada overflow horizontal; drawer dan launcher SPV dibuka pada 320 px. Belum diuji pada perangkat fisik atau teknologi bantu.
