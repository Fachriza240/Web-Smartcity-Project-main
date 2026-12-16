# Audit halaman dan interaksi

Audit backend mencakup 192 kombinasi halaman dan role: tamu 20, admin 56, content creator 31, dosen 45, dan ketua 40. Halaman berisi data, daftar kosong, tujuan link internal, rute form, dan target tombol diperiksa menggunakan SQLite sementara.

Pengujian frontend menjalankan JavaScript lokal dan Bootstrap di jsdom. Cakupannya meliputi navbar, sidebar, tab, tema, pembukaan form profil, validasi, konfirmasi, modal penolakan, pilihan klasifikasi DSS, perubahan jenis aktivitas, AHP, dan pemulihan tombol setelah kembali melalui riwayat.

Aturan CSS diperiksa pada lebar 320, 390, 576, 768, 1024, 1440, dan 1920 px. Pemeriksaan memperhitungkan media query, prioritas selector, dan `!important`.

Jalankan dari direktori proyek melalui PowerShell:

```powershell
$auditTools = Join-Path $env:TEMP 'smartcity-dom-audit'
npm install --prefix $auditTools --no-audit --no-fund jsdom@26 bootstrap@5.3.3 postcss@8 css-mediaquery@0.1.2 specificity@1.0.0
$env:SMARTCITY_AUDIT_DIR = Join-Path $env:TEMP 'smartcity-page-audit'
$env:SMARTCITY_DOM_MODULES = Join-Path $auditTools 'node_modules'
php vendor/phpunit/phpunit/phpunit tests/Feature/RolePageAuditTest.php
node --test tests/Frontend/interactions.test.cjs tests/Frontend/responsive.test.cjs
php vendor/phpunit/phpunit/phpunit
```

Alat dan HTML uji disimpan di folder sementara. Pengujian tidak membuka browser atau mengirim form ke server aplikasi yang sedang berjalan. Form dan aksi backend diuji dengan database pengujian.

jsdom tidak menghitung posisi atau ukuran piksel hasil render. API grafis seperti canvas dan layanan eksternal seperti email, WhatsApp, serta Google Maps tidak diuji secara langsung. Respons pemeriksaan konsistensi AHP pada simulasi DOM menggunakan data uji; perhitungan sebenarnya diperiksa oleh tes backend.

Masalah yang diperbaiki:

- Daftar publikasi menampilkan Unduh PDF meskipun `pdf_path` kosong, sehingga tombol menuju 404.
- Tombol tema admin dan creator tidak dapat kembali ke mode terang ketika localStorage tidak tersedia.
- Konten profil dan kontrol tema di Pengaturan belum dapat menyusut atau berpindah baris dengan baik pada layar kecil.
