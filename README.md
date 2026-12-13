# Lapor RT

PHP Native MVC untuk front-end Rahma dan database Sarah. Controller merupakan bagian Haikal; REST API merupakan bagian Norel. Aplikasi memakai satu Model laporan untuk halaman website dan API.

## Menjalankan di XAMPP

1. Salin folder `UAS` ke `C:\xampp\htdocs\UAS`.
2. Jalankan Apache dan MySQL melalui XAMPP.
3. Buka phpMyAdmin, buat database `lapor_rt` dengan charset `utf8mb4`, pilih database itu, lalu impor `database/lapor_rt.sql`. File SQL ini sama dengan lampiran Sarah; tidak memiliki perintah `CREATE DATABASE` atau `USE`.
4. Sesuaikan host, port, nama database, username, dan password pada `config/database.php`. Nilai awal mengikuti XAMPP: `127.0.0.1:3306`, database `lapor_rt`, user `root`, password kosong.
5. Pada `C:\xampp\php\php.ini`, pastikan `file_uploads=On`, `upload_max_filesize=5M`, `post_max_size=20M`, `display_errors=Off`, `log_errors=On`, dan `max_file_uploads=20` atau lebih. `upload_tmp_dir` harus menunjuk folder yang ada dan bisa ditulis (biasanya `C:\xampp\tmp`). Jangan turunkan `max_file_uploads` menjadi 3: PHP dapat memotong unggahan sebelum aplikasi menghitungnya. Restart Apache setelah mengubah php.ini.
6. PHP minimal 8.0, dengan ekstensi `pdo_mysql`, `mbstring`, dan `fileinfo`. Folder `storage/uploads` perlu bisa ditulis oleh Apache.
7. Buka `http://localhost/UAS/`, lalu daftar sebagai warga. Gunakan `index.php`, bukan file HTML lama.

Apache perlu mengizinkan `.htaccess` (`AllowOverride All`). Aturan di dalam folder `app`, `config`, `storage`, `database`, dan `tools` membatasi akses langsung. Uji URL `http://localhost/UAS/storage/uploads/`: hasilnya harus 403. Foto hanya dibuka melalui Controller setelah hak akses diperiksa. Jangan menjalankan folder ini langsung dengan PHP built-in server tanpa router yang melindungi folder privat, karena server tersebut mengabaikan `.htaccess`.

## Akun pengurus untuk demo

Buka terminal pada folder UAS dan jalankan:

```powershell
& C:\xampp\php\php.exe tools\buat-pengurus.php
```

Isi nama, email, nomor telepon, username, dan password saat diminta. Password terlihat saat diketik di terminal. Script menyimpan hash password, bukan password asli. Script hanya dapat dijalankan melalui CLI dan tidak mengubah akun yang sudah ada. Username/email harus unik. Setelah berhasil, login lewat tab Pengurus RT. Tidak ada akun atau password pengurus bawaan, dan registrasi umum selalu menghasilkan peran `warga`.

## Alur dan pembagian file

| File/folder | Peran |
|---|---|
| `index.php` | Memilih halaman yang diizinkan, meneruskan request ke Controller, dan memanggil View |
| `app/Controllers/AuthController.php` | Registrasi, login, session, logout, dan profil |
| `app/Controllers/LaporanController.php` | Validasi laporan, unggahan, akses detail/foto, dan perubahan status |
| `app/Controllers/ApiController.php` | Routing endpoint, membaca JSON/form-data, dan respons JSON |
| `app/Models/Database.php` | Koneksi PDO MySQL |
| `app/Models/UserModel.php` | Query akun menggunakan prepared statements |
| `app/Models/LaporanModel.php` | Query kategori, laporan, foto, dan status; digunakan website dan API |
| `app/Views/` | HTML asli yang dihubungkan ke data PHP dengan `foreach` dan `htmlspecialchars` melalui fungsi `e()` |
| `app/helpers.php`, `app/bootstrap.php` | Fungsi input, CSRF, akses, dan konfigurasi session |
| `api/index.php` | Pintu masuk API dan penanganan error JSON |
| `backend.css` | Tambahan kecil untuk pesan form, tombol logout, dan pemilihan file |
| `database/lapor_rt.sql` | SQL asli Sarah, tanpa perubahan skema |
| `postman/` | Collection dan langkah pengujian API |
| `tools/buat-pengurus.php` | Membuat akun pengurus dari terminal lokal |

File HTML, CSS, dan PNG awal tetap ada sebagai referensi desain. Halaman aktif berada di `app/Views` dan dibuka melalui `index.php?page=...`. Profil terhubung ke akun sendiri. Tombol hapus laporan tidak ditampilkan pada View aktif karena penghapusan bukan bagian endpoint yang diminta dan aturan penghapusannya belum ditentukan.

Satu laporan disimpan satu kali. Warga melihat hasil query berdasarkan `id_user` session; pengurus melihat semua laporan. Detail dan foto warga lain mengembalikan 404. Status yang tersimpan hanya `Menunggu`, `Sedang Diproses`, `Selesai`, atau `Ditolak`. Perubahan terlihat setelah halaman warga dimuat kembali. Tampilan status menunjukkan status saat ini, bukan riwayat waktu perubahan: SQL Sarah tidak menyediakan tabel riwayat, catatan pengurus, atau tanggal pembaruan.

## REST API

Gunakan alamat dasar `http://localhost/UAS/api/index.php?path=`. Bentuk query string ini tidak membutuhkan mod_rewrite. Cookie session harus disimpan oleh client/Postman.

| Metode | path | Akses/fungsi |
|---|---|---|
| GET | `csrf` | Ambil token dan cookie awal |
| POST | `register` | Registrasi warga |
| POST | `login` | Login warga/pengurus |
| POST | `logout` | Hapus session |
| GET | `me` | Akun yang login |
| GET | `kategori` | Pilihan kategori dari database |
| GET | `laporan` | Laporan sendiri untuk warga; semua laporan untuk pengurus |
| GET | `laporan/1` | Detail laporan dengan pemeriksaan pemilik/peran |
| POST | `laporan` | Membuat laporan sebagai warga |
| PATCH | `laporan/1/status` | Memperbarui status sebagai pengurus |

Ambil token dari `GET csrf`, lalu kirim header `X-CSRF-Token` pada setiap POST/PATCH. Login menghasilkan token baru; gunakan token baru untuk request berikutnya. API menggunakan session dan CSRF yang sama dengan website. Tidak perlu token Bearer.

Contoh JSON login:

```json
{"login":"warga_demo","password":"password-yang-Anda-buat","role":"warga"}
```

Contoh JSON membuat laporan, dengan `Content-Type: application/json`:

```json
{"id_kategori":1,"judul":"Lampu jalan mati","tanggal_kejadian":"2026-12-01","lokasi":"Gang Melati RT 006","keterangan":"Lampu di depan rumah nomor 12 tidak menyala."}
```

Untuk foto, gunakan POST `multipart/form-data` dengan field yang sama dan hingga tiga field `foto[]` bertipe File. Biarkan Postman mengatur Content-Type beserta boundary. Foto opsional; setiap foto maksimal 5 MiB (5 × 1024 × 1024 byte), dengan ekstensi dan isi JPG/PNG yang cocok. Nama file diacak. Jika penyimpanan database gagal, foto yang baru dipindahkan dibersihkan.

Contoh PATCH:

```json
{"status":"Sedang Diproses"}
```

Respons sukses menggunakan `data` dan/atau `message`. Error menggunakan `message`. Status HTTP: 200 berhasil, 201 dibuat, 400 JSON/path tidak valid, 401 belum login/login salah, 403 peran atau CSRF ditolak, 404 laporan/endpoint tidak ditemukan, 405 metode tidak didukung, 409 username/email duplikat, 413 permintaan terlalu besar, 415 tipe body tidak didukung, 422 validasi gagal, dan 500 kegagalan server. Password/hash tidak pernah dikirim dalam respons akun.

## Pemeriksaan

Lihat `PENGUJIAN.md` untuk hasil pemeriksaan aktual dan batasannya. Collection ada di `postman/Lapor-RT.postman_collection.json`. Bukti Postman harus diambil setelah aplikasi berjalan pada XAMPP; jangan menyebut collection sebagai bukti bahwa request sudah dijalankan.
