# Acuan proyek

Seluruh 46 giliran chat “ppw uas” yang tersedia melalui pembaca riwayat telah dibaca, sampai halaman terakhir. Riwayat memuat contoh rancangan awal yang berbeda dari database akhir; implementasi mengikuti lampiran SQL Sarah.

Pembagian tugas: Surya sebagai koordinator/integrator, Rahma mengerjakan front-end, Haikal mengerjakan backend/Controller, Sarah mengerjakan Model/integrasi data, Norel mengerjakan REST API, dan Laluy mengerjakan QA/dokumentasi.

Proyek tetap berfokus pada pelaporan lingkungan. PHP Native digunakan dengan class, method, `require_once`, array, dan `foreach`, serta pemisahan Model, Controller, dan View. Tidak memakai framework atau Composer. Model penghubung dibuat karena folder front-end belum berisi Model PHP, dan dipakai bersama oleh Controller website dan API.

SQL asli memiliki tabel `users`, `kategori`, `laporan`, dan `foto_laporan`. Kolom pemilik adalah `laporan.id_user`; waktu pengiriman adalah `tanggal_dibuat`. Status persis mengikuti SQL: `Menunggu`, `Sedang Diproses`, `Selesai`, `Ditolak`. Nama kolom contoh lama seperti `id_warga`, `nama`, `no_hp`, atau `tanggal_laporan` tidak dipakai.

File HTML/CSS/PNG asli dipertahankan. View PHP memakai struktur dan kelas CSS dari halaman tersebut. File SQL asli disertakan di `database/lapor_rt.sql`.
