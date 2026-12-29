# Audit modal pada layar HP

Pemeriksaan dilakukan melalui browser tersembunyi terhadap HTML yang dirender Laravel menggunakan database pengujian. Akun pribadi tidak dipakai dan formulir akun tidak disimpan. Inventaris sumber mencakup dialog deskripsi proyek, data grafik ketua, penolakan registrasi admin, dan pangkas foto.

Sebanyak 37 kemunculan dialog pada kombinasi role dan kondisi data diperiksa: 30 modal Bootstrap dan 7 dialog pangkas foto. Jumlah tersebut mencakup komponen yang sama pada halaman atau kondisi berbeda. Pengunjung dan content creator memiliki modal proyek; dosen memiliki modal proyek dan foto; admin memiliki modal proyek, penolakan, serta foto; ketua memiliki modal proyek dan grafik.

## Data dan ukuran layar

- Judul proyek 255 karakter tanpa spasi dan deskripsi 5.000 karakter.
- Nama serta alamat email panjang, alasan penolakan lebih dari 500 karakter, dan pesan validasi hampir 500 karakter tanpa pemisah kata.
- Label grafik dari nama dosen panjang dan daftar data yang membutuhkan gulir.
- Gambar dokumentasi uji untuk membuka pangkas foto pada form tambah, edit, dan profil, termasuk kondisi pesan validasi.
- Ukuran viewport 320 × 568, 390 × 844, dan 568 × 320 piksel: total 111 pemeriksaan dialog.

## Perbaikan

Dialog pangkas foto sebelumnya menggulirkan seluruh kotak, sehingga tombol berada di bawah layar pada posisi HP mendatar. Header dan tombol aksi sekarang tetap berada dalam kotak dialog, sedangkan area bantuan, gambar, dan zoom dapat digulir. Tombol tutup ditambahkan di header dan memakai mekanisme pembatalan yang sama dengan Batal.

Modal penolakan registrasi kini menggunakan isi yang dapat digulir. Aturan bersama membungkus teks panjang, membatasi tinggi judul dengan gulir, mempertahankan ukuran tombol tutup, serta mencegah isi mendorong footer keluar layar. Judul modal proyek dan grafik dapat difokuskan untuk mengakses judul yang membutuhkan gulir.

## Hasil

Seluruh 111 pemeriksaan sesudah perbaikan menunjukkan kotak dialog dan tombol penutup berada di dalam viewport. Isi serta judul panjang dapat digulir tanpa meluber secara horizontal. Pengguliran sampai akhir pesan validasi penolakan diperiksa langsung; tombol header dan footer tetap terlihat. Batal, Tutup, dan pemangkasan gambar di browser diperiksa tanpa menyimpan formulir akun ke server.

Tes render lintas role dan data panjang lulus: 25 tes dengan 6.087 assertion. Snapshot form foto kemudian diperbarui untuk memeriksa gambar yang sudah tersedia dan pemilihan gambar baru.

Pengujian memakai mesin browser desktop dengan viewport HP. Hasil ini tidak menggantikan pemeriksaan pada perangkat fisik atau seluruh versi Safari dan browser seluler lain.
