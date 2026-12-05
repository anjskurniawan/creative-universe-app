# CU-FE-06 | Catatan review

Wireframe offline dengan data sintetis. Pemilih frame dan navigasi anchor hanya untuk review. Form, filter dan tombol mock tidak menyimpan, mengautentikasi, memeriksa, atau menjalankan aksi. Menu mobile dapat dibuka dan ditutup untuk melihat layout.

## Matriks varian dan role

| Route | Persona / target dan state |
| --- | --- |
| /admin | Admin: ringkasan contoh; ringkasan stale/gagal dan antrean tidak tersedia |
| /admin/activity | Admin: daftar dan filter, detail audit tersamarkan, hasil kosong |
| /admin/accounts | Admin: direktori dan filter, hasil kosong |
| /admin/accounts/{accountId} | Admin mengelola User Doran + izin HRD, Creative aktif, Admin lokal lain, target suspend, diri sendiri/Admin terakhir, mantan Manajer resign |
| /admin/operations | Admin: belum dicek/tidak tersedia, hasil stale/gagal, maintenance dan pemulihan contoh |

Akses, role, onboarding, keanggotaan dan sesi ditampilkan terpisah. Contoh aksi mencakup role, suspend/aktif, resign/reaktivasi, pindah divisi, koreksi profil, cabut perangkat/sesi, pemulihan lokal dan izin Assessment HRD. Aksi bukan alur runtime. Antrean persetujuan dan tiket hanya placeholder menuju pemilik FE-07 dan FE-05, tidak diduplikasi. Username/email/password Doran tidak diedit di sini.

## Keputusan terbuka dan batas

Rincian prosedur pemulihan Admin terakhir, operasional dan kewenangan tindakan maintenance masih memerlukan keputusan. Pemulihan ditampilkan sebagai placeholder, bukan alur operasional. Penetapan role lain, seluruh kombinasi target, transisi validasi/gagal/sukses tiap tindakan dan detail hasil pemeriksaan individual belum dirancang sebagai frame terpisah. Penjelasan dan angka hanyalah contoh, bukan kebijakan baru atau data aktual. Tidak ada console bebas atau akses nyata.

Verifier Edge headless file:// lulus: 16 frame, 5 route, 96 pemeriksaan pada 320, 390, 759, 761, 1440 dan 1920 px; tidak ada permintaan eksternal. Bukti screenshot ringkasan pada 390, 1440 dan 1920 serta browser.json berada di preview-check. Pemeriksaan tambahan seluruh frame pada 699, 700 dan 701 px tidak menemukan overflow; drawer dibuka dan ditutup dengan Escape pada 320 px. Screenshot 390 ringkasan ditinjau visual. Belum diuji pada perangkat fisik, teknologi bantu, atau seluruh frame secara visual.
