# Hasil pengujian

Pemeriksaan dilakukan pada 13 Desember 2026.

## Sudah dijalankan

- Seluruh 31 file PHP diperiksa dengan `php -l` menggunakan PHP CLI 8.0.30: tidak ada kesalahan sintaks.
- Sebanyak 72 pemeriksaan HTTP otomatis lulus pada server PHP sementara di loopback. Aplikasi diuji pada salinan terpisah dengan koneksi database diganti ke SQLite dan skema uji yang mengikuti kolom SQL Sarah. Kode aplikasi yang diserahkan tetap menggunakan PDO MySQL.
- Alur yang diperiksa mencakup registrasi dua warga, duplikat akun, login benar/salah, pemilihan peran, penggantian ID session/token saat login, logout, CSRF, daftar/detail laporan, pembatasan akses warga lain, perubahan empat status, dan hasil status pada akun warga.
- Unggahan tiga PNG berhasil. Empat foto, file PHP yang menyamar sebagai gambar, ekstensi PHP, dan ukuran lebih dari 5 MiB ditolak. Permintaan melampaui `post_max_size` menghasilkan 413. Foto dapat dibuka oleh pemilik dan pengurus; warga lain mendapat 404.
- Form website membuat laporan dan memperbarui status berhasil melalui HTTP. Judul yang mengandung tag script ditampilkan sebagai teks HTML yang di-escape.
- Request invalid diperiksa untuk JSON rusak, body array, Content-Type salah, kategori/tanggal/judul tidak valid, metode HTTP tidak didukung, dan laporan yang tidak ada.
- Collection Postman berisi 28 request berurutan, skrip pengujian status respons, pengambilan CSRF, serta pemeriksaan peran/status. JSON collection dapat diparse.

Rincian pemeriksaan HTTP tersedia pada `postman/hasil-uji-http.txt`. Hasil tersebut berasal dari skrip pengujian HTTP otomatis, bukan dari aplikasi Postman.

## Temuan dan perbaikan

Pada uji unggahan awal, PHP menampilkan notice tentang direktori temporary sebelum respons JSON. Konfigurasi pengujian diperbaiki dengan direktori unggahan sementara yang dapat ditulis dan `display_errors=Off`. Proyek menyertakan pengaturan display_errors untuk Apache mod_php serta petunjuk php.ini. Uji berikutnya melewati seluruh 72 pemeriksaan. Log peringatan request di atas 20 MiB memang muncul pada skenario 413; respons tetap berupa JSON.

## Belum dijalankan

- Impor `lapor_rt.sql` ke MySQL/MariaDB, transaksi pada MySQL asli, serta pengujian aplikasi melalui Apache XAMPP. Pengguna akan menjalankannya sendiri.
- Penegakan `.htaccess` oleh Apache, termasuk larangan akses langsung ke folder foto dan konfigurasi. Server PHP pengujian tidak membaca `.htaccess`.
- Eksekusi collection di aplikasi Postman dan pengambilan screenshot hasil runner.
- Pemeriksaan visual semua halaman melalui browser serta pengujian seluruh ukuran layar.
- Unggahan JPG asli, batas tepat 5 MiB, dan simulasi disk penuh/kegagalan commit database. Validasi dan pembersihan file saat gagal sudah dibuat, tetapi skenario ini belum dijalankan.

SQLite tidak membuktikan kompatibilitas penuh dengan MySQL. Setelah impor SQL, ikuti `postman/PANDUAN.md` untuk pemeriksaan akhir di XAMPP.
