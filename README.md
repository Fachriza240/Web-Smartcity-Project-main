# Website CoE Smart City - Universitas Telkom

Aplikasi web Center of Excellence Smart City Telkom University. Menampilkan profil, program, proyek, berita, mitra, tim, publikasi, dan HKI, dilengkapi Sistem Pendukung Keputusan (DSS) metode AHP dan SAW untuk memetakan potensi dosen.

Teknologi: Laravel 12, PHP 8.2 atau lebih baru, MySQL, Bootstrap, JavaScript.

## Peran pengguna

- Pengunjung: melihat halaman publik dan mencari konten.
- Dosen: registrasi (divalidasi admin), mengelola publikasi, HKI, dan aktivitas sendiri, serta melihat analisis kompetensi pribadi.
- Content creator: mengelola konten situs.
- Admin: validasi registrasi, kelola seluruh konten, pembobotan AHP, dan hasil penilaian DSS.

## Instalasi

    composer install
    cp .env.example .env
    php artisan key:generate

Atur koneksi database di `.env`, lalu:

    php artisan migrate
    php artisan db:seed
    php artisan storage:link
    php artisan serve

Di environment production, `php artisan db:seed` sengaja dilewati. Isi kriteria DSS dengan:

    php artisan db:seed --class=DssKriteriaSeeder

Akun contoh ada di `database/seeders/AkunSeeder.php`.

## Data spreadsheet saat hosting

Snapshot data resmi disimpan di `database/seeders/data/smartcity_dataset.json` dan ikut diunggah bersama kode. Snapshot mempertahankan data lama, menambahkan entri terbaru, serta melengkapi kolom kosong. Nomor baris internal tetap stabil meskipun posisi baris spreadsheet berubah.

Sesudah mengatur database hosting dan mengunggah kode beserta `database/seeders/data/assets`, jalankan:

    php artisan migrate --force
    php artisan db:seed --class=DssKriteriaSeeder --force
    php artisan smartcity:import-dataset
    php artisan smartcity:import-dataset --apply
    php artisan storage:link

Perintah tanpa `--apply` hanya menampilkan pratinjau. Impor dengan `--apply` dapat diulang: data yang sudah ada tidak dihapus, kolom yang sudah terisi dipertahankan, kolom kosong dilengkapi, dan anggota konten digabungkan. Catatan administratif seperti skema CV, sumber dokumen, dan verifikasi dibersihkan; nama dosen, pencipta, penulis, serta anggota kegiatan dipertahankan. Untuk MySQL, perintah menyimpan backup sebelum impor di `storage/app/private/backups`.

Jangan gunakan `migrate:fresh`, `--cleanup-demo`, atau `--replace-existing` untuk pembaruan yang harus mempertahankan data hosting. Opsi `--replace-existing` hanya digunakan bila memang ingin menyelaraskan ulang kolom terisi dari snapshot.

## Sistem Pendukung Keputusan (DSS)

1. Admin menentukan bobot kriteria lewat menu Pembobotan AHP. Bobot hanya bisa disimpan jika Consistency Ratio tidak melebihi 0,1.
2. Dosen mengisi publikasi, HKI, dan aktivitas (penelitian, abdimas, produk, kolaborasi, kepemimpinan).
3. Admin menekan Hitung Ulang di menu Hasil Penilaian, atau menjalankan:

        php artisan dss:hitung --tampilkan

Aturan poin, ambang kategori, dan kata kunci dimensi Smart City ada di `config/dss.php`. Skor SAW bersifat relatif terhadap dosen terbaik, jadi ambang `kategori` perlu dikalibrasi mengikuti sebaran skor pada data asli. Setelah mengubah config jalankan `php artisan config:clear`.

Data demo (dosen fiktif, hanya untuk lokal atau database salinan):

    php artisan db:seed --class=DssDemoSeeder

Hapus data demo lewat `php artisan tinker`:

    Database\Seeders\DssDemoSeeder::bersihkan();

## Pengujian

    php artisan test
