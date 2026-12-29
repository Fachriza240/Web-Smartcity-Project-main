# Audit dropdown dan notifikasi

Audit mencakup pengunjung, admin, content creator, dosen, dan ketua. Browser tersembunyi memuat 231 halaman HTML yang dirender Laravel menggunakan database pengujian dan aset aplikasi. Pemeriksaan ini menguji tampilan dan interaksi kontrol di browser; server pratinjau tidak menjalankan permintaan POST.

## Hasil

- Semua 231 halaman diperiksa pada viewport 320 × 568, termasuk 145 pembukaan menu dan 142 pemeriksaan pilihan formulir.
- Dua belas halaman dengan data ekstrem diperiksa ulang pada 390 × 844 dan 568 × 320.
- Empat halaman dosen diperiksa pada 1440 × 900 untuk dropdown notifikasi desktop.
- Data uji meliputi nama tanpa spasi sepanjang 255 karakter, judul 600 karakter, pesan 891 karakter, email panjang, dan 18 notifikasi database.
- Setelah perbaikan, teks terlihat dan panel menu tidak melampaui lebar layar. Menu akun HP dapat digulir hingga tombol Keluar tanpa mengaktifkan logout.
- Pesan autentikasi panjang dapat digulir dan tombol tutup berfungsi pada layar mendatar.
- Teks lengkap pilihan native yang melampaui lebar kolom tersedia di bawah kolom. Tampilan popup native tetap mengikuti browser dan sistem operasi.
- Label aksesibilitas `visually-hidden` dikecualikan dari kesimpulan overflow visual karena memang disembunyikan.

## Perubahan

Teks menu dan notifikasi membungkus kata panjang. Daftar notifikasi dan pesan panjang memiliki area gulir. Dropdown akun dosen menampilkan nama serta email lengkap. Pesan flash panjang tidak hilang otomatis. Pesan autentikasi memiliki tombol tutup. Pilihan formulir panjang memiliki keterangan teks lengkap yang terhubung melalui `aria-describedby`.

## Verifikasi

Perintah PHPUnit dengan filter `RolePageAuditTest|FormModalAuditTest|DropdownNotificationAuditTest|DosenResmiTest|StaffAccountEmailTest` lulus: 29 tes dan 6.225 assertion. Pemeriksaan sintaks JavaScript dan `git diff --check` juga lulus.

Kode khusus panduan hosting dikembalikan ke HEAD sebelum perubahan panduan. File tambahan khusus hosting dihapus. `.env` lokal tidak diubah. Fitur YouTube, proyek internasional, dan perbaikan antarmuka dipertahankan. Tidak ada commit atau push.
