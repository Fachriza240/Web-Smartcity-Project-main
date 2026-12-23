# Audit halaman dan interaksi

## Pemulihan aset antarmuka

Pada commit dasar `0592adb`, Bootstrap, font ikon, AOS, dan Chart.js masih dimuat melalui CDN. Jika aset tersebut gagal dimuat, navbar dapat menjadi daftar vertikal dan tata letak kehilangan aturan grid. Distribusi resmi dengan versi yang sama kini tersedia di `public/vendor` beserta lisensinya, dan seluruh layout merujuk aset lokal tersebut.

`LocalFrontendAssetsTest` memeriksa referensi aset pada lima role, halaman login dan error, serta keberadaan font yang dirujuk CSS. Pengujian ini bersama audit halaman dan form lulus: 29 tes, 5.942 assertion. Beranda hasil render Laravel juga ditinjau melalui browser tersembunyi pada lebar 1920 dan 390 px; navbar desktop, ikon, dan susunan konten ponsel tampil kembali. Pratinjau memakai data pengujian, sehingga jumlah konten berbeda dari database situs.

Tes kontrol lintas 204 snapshot lulus setelah penantian modal mengikuti peristiwa selesai animasi Bootstrap. Pengulangan seluruh tes aturan CSS dihentikan karena berjalan lama; hasil suite tersebut belum dinyatakan lulus pada perubahan ini.

Hasil pengujian langsung melalui browser pada aplikasi Laravel yang berjalan tercatat di [LIVE-AUDIT.md](LIVE-AUDIT.md), termasuk batas pengujian dan cara menjalankan lingkungan terpisah.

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
php vendor/phpunit/phpunit/phpunit tests/Feature/FormModalAuditTest.php
node --test tests/Frontend/interactions.test.cjs tests/Frontend/responsive.test.cjs
php vendor/phpunit/phpunit/phpunit
```

Alat dan HTML uji disimpan di folder sementara. Pengujian tidak membuka browser atau mengirim form ke server aplikasi yang sedang berjalan. Form dan aksi backend diuji dengan database pengujian.

jsdom tidak menghitung posisi atau ukuran piksel hasil render. API grafis seperti canvas dan layanan eksternal seperti email, WhatsApp, serta Google Maps tidak diuji secara langsung. Respons pemeriksaan konsistensi AHP pada simulasi DOM menggunakan data uji; perhitungan sebenarnya diperiksa oleh tes backend.

Masalah yang diperbaiki:

- Daftar publikasi menampilkan Unduh PDF meskipun `pdf_path` kosong, sehingga tombol menuju 404.
- Tombol tema admin dan creator tidak dapat kembali ke mode terang ketika localStorage tidak tersedia.
- Konten profil dan kontrol tema di Pengaturan belum dapat menyusut atau berpindah baris dengan baik pada layar kecil.

## Verifikasi render browser

Pemeriksaan visual dilakukan pada commit dasar `b7a16b9` menggunakan browser terpisah di latar belakang. Tab dan profil browser pribadi tidak digunakan.

- Sebanyak 192 kombinasi halaman/role dirender pada lebar 320, 768, dan 1440 px, sehingga totalnya 576 pemeriksaan render.
- Sebanyak 14 halaman publik tambahan diperiksa dengan data situs sebenarnya pada lebar 390 px.
- Pemeriksaan batas elemen penting dan gambar tidak menemukan konten yang meluber atau gambar rusak pada halaman yang diperiksa.
- Screenshot beranda, navbar ponsel, Pengaturan admin, dashboard admin, tabel dosen, dan dashboard ketua ditinjau langsung.
- Tab konten dosen pada tablet diperbaiki dari susunan empat dan dua tab menjadi tiga kolom sama lebar. Ponsel menggunakan dua kolom, sedangkan desktop mempertahankan susunan semula.

Halaman role memakai HTML hasil render Laravel dengan data pengujian agar pemeriksaan tidak memerlukan akun pribadi. Pratinjau ini hanya membaca data dan menolak pengiriman form. Pemeriksaan visual melengkapi pengujian rute dan interaksi; layanan eksternal tidak diuji dengan mengirim pesan atau data.

Untuk membuka kembali pratinjau setelah menghasilkan HTML melalui perintah audit di atas:

```powershell
python tests/Frontend/serve-visual-audit.py --manifest "$env:SMARTCITY_AUDIT_DIR/pages.jsonl" --public "$PWD/public" --port 8012
```

Buka `http://127.0.0.1:8012/audit-index` melalui browser uji. Hentikan server dengan Ctrl+C setelah pemeriksaan selesai.

## Form dan modal dengan data panjang

`FormModalAuditTest` menambahkan 12 snapshot berisi isian dan pesan validasi panjang, perbaikan registrasi dosen dan content creator, serta formulir konfirmasi dan penolakan login. Menjalankan kedua audit menghasilkan 204 kombinasi halaman, role, dan kondisi form.

Pemeriksaan browser mencakup 48 halaman tambah/edit dan akun, dengan 173 isian teks yang diisi data panjang pada lebar 320 px. Tata letak halaman tersebut juga diperiksa pada 576, 768, 1024, 1440, dan 1920 px. Form profil diperiksa setelah dibuka. Dua belas kondisi tambahan diperiksa pada tujuh lebar layar dari 320 sampai 1920 px.

Pesan kesalahan autentikasi yang berisi rangkaian karakter panjang sebelumnya meluber keluar kolom. Pembungkusan pesan kesalahan diperbaiki dan diuji melalui aturan CSS serta ukuran hasil render browser. Modal penolakan diperiksa dengan identitas panjang dan alasan melebihi 500 karakter; validasi mencegah pengiriman dan tombol tetap aktif. Dialog pangkas foto diperiksa dengan gambar uji pada layar kecil dan pendek, tanpa menyimpan profil.

## Audit aksi lintas role

Tes interaksi memeriksa kontrol pada seluruh 204 snapshot: dua pembuka panel, 174 dropdown, satu modal penolakan, sepuluh kontrol tampilan password, 240 pembatalan form, dan 30 form dengan input wajib yang sengaja dikosongkan. Tes juga mencakup menu, sidebar, tab, tema, klasifikasi DSS, jenis aktivitas, konsistensi AHP, serta pencegahan pengiriman ganda. Jumlah tersebut menghitung kemunculan kontrol pada snapshot, termasuk komponen yang dipakai bersama.

`SearchFeatureAuditTest` memeriksa hasil pencarian pada lima role, memastikan konten Draft tidak tampil, tautan hasil memiliki tujuan yang tersedia, dan kata kunci kosong atau tidak berbentuk string tetap dapat ditangani. Parameter `q[]` sebelumnya menghasilkan error 500 dan sekarang diperlakukan sebagai pencarian kosong.

Pengujian aksi backend menggunakan database SQLite pengujian. Simulasi DOM tidak mengirim permintaan ke situs asli. Pengiriman email ke penerima nyata, tujuan WhatsApp, dan layanan eksternal tidak termasuk verifikasi ini.
