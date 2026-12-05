# CU-FE-14 · Catatan review

Wireframe offline dan data sintetis. Selector frame adalah alat review, bukan pemilih role produk. Aksi dan form hanya contoh, tidak menyimpan, mengirim, mengunggah, atau mengatur otorisasi. CEO memeriksa di luar portal, tidak ada layar ACC CEO.

## Matriks varian / role

- Retail: Manajer (navigasi), CC (cakupan terbatas).
- KV: Manajer (daftar, pembuatan, penugasan dan CC), Designer ditugaskan (daftar dan area unggah), CC (daftar dan detail baca saja), Leader berwenang (pencatatan tahap), daftar kosong dan validasi.
- Branding: Manajer (tahun, buat cabang, detail, jadwal dan pembukaan ulang), SPV / izin baca eksplisit (daftar dan detail baca saja).
- Vendor: referensi Manajer dan tampilan kontak terbatas.
- Performa: Manajer / SPV / izin baca eksplisit, dan periode kosong.
- Izin lihat: Manajer mengelola izin Branding dan Performa secara terpisah; akun tanpa wewenang ditolak.

## State dan batas

KV menampilkan kandidat cabang, vendor dan Designer wajib, CC opsional, brief, deadline awal/terbaru, versi ACC eksternal, histori, waktu email aktual, pengembalian, batal dan versi diganti. Branding menampilkan 12 bulan, belum terjadwal, tahapan, riwayat jadwal, keterlambatan, dan KV terkait sesuai izin. Performa memisahkan terlambat terkirim dan terbuka, batal, nol, tidak ada data, serta histori bottleneck tidak lengkap. Pengiriman aktual dan pencatatan status terpisah; perubahan jadwal toko tidak menggeser deadline KV.

Keputusan terbuka: cakupan rinci Leader untuk masing-masing status, ambang prioritas dan periode pembanding performa belum ditetapkan. Input alasan, waktu dan versi adalah representasi struktur, bukan validasi atau alur kerja interaktif lengkap. Vendor PIC pada contoh bukan data kontak nyata. Drill-down dan tautan contoh hanya berlaku bila pengguna berhak, tidak membuktikan keamanan. Tidak ada contoh lengkap tiap kombinasi status dan tiap skenario kegagalan, maupun pengujian perangkat fisik. Konteks akses lintas role pada link review perlu diputuskan dalam rancangan lanjutan.
