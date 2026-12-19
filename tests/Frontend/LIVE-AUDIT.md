# Pengujian langsung melalui browser

Pengujian dilakukan pada aplikasi Laravel yang berjalan di `http://127.0.0.1:8013`, menggunakan browser tersembunyi. Form dikirim melalui kontrol halaman dan hasilnya diperiksa setelah respons server. Database SQLite, sesi, unggahan, dan penampung email berada di direktori sementara terpisah. Server aplikasi pengguna dan `.env` tidak diubah.

## Hasil yang terverifikasi

| Role / fitur | Hasil pengujian langsung |
| --- | --- |
| Admin: program, proyek, berita, publikasi, HKI, tim, mitra, aktivitas | Tambah, edit, dan hapus konten uji berhasil; daftar berubah setelah respons server |
| Admin: registrasi | Penolakan beserta alasan dan persetujuan akun tersimpan |
| Admin: akun dosen | Tambah profil tanpa email, edit program studi, nonaktifkan, aktifkan kembali, lihat detail, dan hapus profil berhasil |
| Admin: AHP | Pemeriksaan konsistensi melalui permintaan aplikasi, Hitung, dan Simpan sebagai bobot aktif berhasil |
| Admin: DSS | Hitung Ulang menghasilkan peringkat dan rekomendasi; Ekspor CSV menghasilkan unduhan |
| Creator: program, proyek, berita, mitra | Tambah, edit, dan hapus berhasil |
| Creator: statistik proyek | Tambah, edit, dan hapus berhasil |
| Dosen: login | Email konfirmasi dihasilkan aplikasi, tautan dibuka, persetujuan dikirim, dan dashboard tampil; login perangkat tepercaya juga berhasil |
| Dosen: publikasi | PDF diunggah melalui pemilih berkas, publikasi tersimpan dan tampil Publish, detail terbuka, PDF terunduh, edit dan hapus berhasil |
| Dosen: HKI | Tambah dan edit berhasil; HKI yang dibuat akun lain tampil bagi anggota dengan akses hanya lihat |
| Dosen: aktivitas | Pilihan jenis memperbarui subjenis; tambah, edit, dan hapus berhasil |
| Dosen: usulan program, proyek, mitra | Tambah menghasilkan Draft menunggu admin; edit dan hapus berhasil |
| Dosen: profil | Perubahan program studi, biografi, dan bidang keahlian tersimpan dan tampil kembali |
| Dosen: notifikasi | HKI dikirim dengan penerima dipilih berdasarkan nama; penerima memperoleh satu notifikasi belum dibaca; tandai semua dibaca dan tautan menuju HKI berhasil |
| Ketua: seluruh sepuluh daftar data | Daftar terbuka; pencarian tanpa hasil berhasil; tombol Lihat dan Kembali ke daftar bekerja untuk sembilan jenis data berisi; statistik proyek diuji pada kondisi kosong |
| Ketua: analisis dan panel | Hasil AHP-SAW, dua detail peringkat dosen, akun baca saja, tema, dan enam pembuka data grafik bekerja |
| Tamu: registrasi | Registrasi dosen baru berhasil; akun belum disetujui diarahkan ke status menunggu saat mencoba mengakses profil |
| Registrasi ditolak | Alasan tampil, Perbaiki Data Registrasi terbuka, perubahan program studi dapat diajukan ulang, status kembali menunggu |
| Pencarian global | Pengiriman dari navbar menghasilkan tiga hasil konten yang sesuai dari server |
| Pemulihan akun | Permintaan reset menghasilkan email lokal; tautan membuka form reset dengan email yang benar |
| Navigasi dan sesi | Menu responsif, dropdown akun, tema ketua, serta logout pada role yang diuji bekerja |

Daftar halaman yang tersedia dari panel admin serta 38 halaman yang ditautkan dari akun dosen dimuat langsung tanpa temuan error server. Cakupan ini mengikuti data uji yang tersedia dan tidak menyatakan setiap kombinasi data atau setiap keadaan layanan eksternal telah teruji.

## Batas dan kendala

- Pengujian lanjutan foto profil berhasil: gambar uji dipilih dari direktori lokal di drive C, dialog pangkas terbuka, Gunakan foto menghasilkan pratinjau, Simpan Perubahan mengirim profil ke Laravel, dan reload menampilkan gambar JPEG dari `/storage/foto-users/` dengan gambar berhasil dimuat. Pemilih berkas sempat mengalami gangguan pada percobaan sebelumnya.
- Pengiriman perubahan password, email akun, dan password baru pada form reset tidak dijalankan. Operasi kredensial melalui browser memerlukan langkah manual. Form reset hanya diperiksa sampai berhasil dibuka dari email.
- Kotak email lokal membuktikan aplikasi membentuk pesan dan tautan. Pengiriman SMTP ke penerima nyata, WhatsApp, dan layanan eksternal tidak diuji.
- Satu pengujian lintas tab sempat kembali ke login. Login ulang satu tab stabil; pengulangan konfirmasi pada akun baru berhasil pada kedua tab dan akses berikutnya tetap aktif. Tidak ada perubahan autentikasi berdasarkan kejadian yang belum terulang konsisten tersebut.
- Tidak ada bug aplikasi baru yang dipastikan dari pengujian langsung ini. Perubahan pada tahap ini menambahkan lingkungan pengujian dan laporan; perbaikan aplikasi dari audit sebelumnya tetap dipertahankan tanpa commit atau push.

## Pemeriksaan jarak judul kartu

Pada commit dasar `424437e`, judul Tambah Cepat terlalu dekat dengan tombol karena kartu khusus menggunakan kelas `card-title` tanpa mengatur jarak bawahnya. Komponen judul kartu kini memiliki margin bawah 16 px. Kelas utilitas yang sengaja merapatkan judul di dalam header tetap berlaku.

Inventaris judul kartu mencakup dashboard admin, berita terbaru creator, statistik proyek, AHP, peta kompetensi, rincian hasil DSS, dan grafik ketua. Aturan bersama memperbaiki judul dengan pola yang sama. Pengukuran langsung Tambah Cepat pada lebar 320, 768, dan 1440 px menghasilkan jarak sekitar 16 px tanpa overflow halaman, termasuk saat mode gelap. Tes regresi memeriksa judul admin, creator, dan ketua pada ketiga ukuran tersebut.

Pengiriman ke layanan eksternal nyata dibatalkan sesuai arahan pengguna. Pengujian email tetap memakai penampung lokal.

## Menjalankan lingkungan uji

```powershell
$env:SMARTCITY_LIVE_DIR = Join-Path $env:TEMP ('smartcity-live-' + [guid]::NewGuid().ToString('N'))
php tests/Frontend/live-audit.php
php -S 127.0.0.1:8013 -t public tests/Frontend/live-audit.php
```

Gunakan direktori baru untuk inisialisasi. Akun uji `admin@audit.example.com`, `content_creator@audit.example.com`, `dosen@audit.example.com`, dan `ketua@audit.example.com` menggunakan password `AuditTest123!`. Kotak email uji berada di `/__audit/mail`. Hentikan server setelah selesai. Lingkungan ini hanya untuk pengujian lokal dengan data sintetis.
