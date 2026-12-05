# Backend: baseline eksekusi lokal

Target perubahan: `C:/laragon/www/creative-universe-new`, baseline lokal `5ed532c`. Branch aplikasi remote bukan sumber baseline dan tidak disinkronkan. Guidebook Project Notes adalah referensi domain; paket lokal `C:/laragon/www/creative-universe-backend-inputs-ff29bb1` yang diperiksa memuat PRD, Fondasi Portal, dan Teknis dan Pengujian. Paket ini bukan bukti bahwa semua ERD dan dokumen tiap modul sudah diperiksa.

## Bukti

- Checkout target memakai Laravel 10.50.3 dan sudah memiliki kode login lokal/Doran, sesi, onboarding, manajemen akun, portal, komunikasi, notifikasi dan tiket bantuan. Cakupan dan penerimaan per kebutuhan belum disimpulkan dari keberadaan file.
- Worktree Laravel 13 sebelumnya adalah baseline berbeda. Jangan menyalin patch migrasi atau harness darinya tanpa pemetaan kontrak lokal. Hasil tes P1 dari worktree tersebut bukan bukti pengujian checkout ini.
- `backend/config/database.php`: gunakan konstanta PDO MySQL baru pada PHP 8.5+, tanpa mengganti konfigurasi koneksi atau perilaku versi PHP lama.
- PHPUnit 10.5.67, PHP 8.5.7: regresi seluruh suite lokal **86 tes, 997 asersi, exit 0**. Tes auth/Doran/sesi/onboarding/manajemen akun: **25 tes, 251 asersi, exit 0**. Snapshot backend disposable, tanpa menyalin dotenv dan DB lokal, memakai SQLite in-memory. Bukti ini tidak mewakili integrasi Doran nyata, MySQL target, staging, atau penerimaan produk.
- Receipt: `cache/scratch/cu-local-baseline-cumezdtu/full-after.txt` relatif ke Hermes home.

## Urutan slice

1. Petakan FND dan MAIN per kebutuhan PRD, ERD, kontrak dan tes aktual. Tutup gap fondasi sebelum menandai G1.
2. Petakan MAIN dan pilih vertical slice Design menurut dependensi yang sudah terverifikasi. Bedakan implementasi ada dengan verifikasi runtime dan acceptance.
3. Lanjutkan Video/Foto, Creative Space, Retail dan Form dari dokumen masing-masing, lalu integrasi dan kesiapan rilis. Jangan mengesahkan kebijakan yang masih terbuka atau mengaktifkan koneksi eksternal hanya untuk memenuhi checklist.
