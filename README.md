# Go-On

Go-On adalah aplikasi web manajemen event kampus. Mahasiswa mencari dan mendaftar event, mengunduh sertifikat, dan memberi ulasan. Panitia membuat event, memproses pendaftaran, mencatat kehadiran, dan membagikan sertifikat.

Dibuat dengan PHP 8 (mysqli), MySQL/MariaDB, Bootstrap 4, dan jQuery.

## Menjalankan di XAMPP

1. Clone repo ini ke `C:\xampp\htdocs\Goon-Event-Management`.
2. Jalankan Apache dan MySQL dari XAMPP Control Panel.
3. Buka phpMyAdmin, pilih **Import**, lalu impor `goon_pbw.sql`. File ini membuat database `goon_pbw` beserta tabelnya, tanpa data.
4. Buka `http://localhost/Goon-Event-Management/`.
5. Daftarkan satu akun panitia dan satu akun peserta (email harus berbeda) untuk mencoba kedua sisi aplikasi.

Koneksi bawaan memakai `root` tanpa password di `localhost:3306`. Untuk hosting, setel environment variable `GOON_DB_HOST`, `GOON_DB_USER`, `GOON_DB_PASS`, `GOON_DB_NAME`, dan `GOON_DB_PORT`.

## Struktur

| Lokasi | Isi |
| --- | --- |
| `*.php` | Halaman yang dibuka pengguna |
| `includes/` | Potongan halaman bersama: head, navbar, footer, form event |
| `php/config.php` | Konfigurasi, sesi, dan koneksi database |
| `php/fungsi.php` | Fungsi bantu: query, login, CSRF, upload, aturan event |
| `php/proses*.php` | Pemroses form dan AJAX |
| `css/`, `js/` | Gaya dan skrip bersama |
| `uploads/` | Banner, sertifikat, dan foto profil; tidak disimpan di repo |
| `goon_pbw.sql` | Struktur database tanpa data |

## Aturan yang berlaku

- Pendaftaran dibuka sampai akhir hari batas pendaftaran, selama event berstatus dipublikasikan atau berlangsung dan kuota belum penuh.
- Kuota dihitung dari peserta yang sudah dikonfirmasi (termasuk yang akhirnya tidak hadir), bukan dari yang masih menunggu.
- Peserta bisa membatalkan pendaftaran sampai event dimulai, lalu boleh mendaftar lagi. Peserta yang ditolak tidak bisa mendaftar lagi.
- Kehadiran bisa dicatat panitia mulai hari event berlangsung.
- Ulasan hanya bisa diberikan setelah event selesai, satu kali per event, oleh peserta terkonfirmasi atau hadir.
- Peserta yang ditandai tidak hadir tidak bisa memberi ulasan atau menerima sertifikat.

## Mencari kesalahan

Pesan error tidak ditampilkan ke pengguna. Lihat log PHP (`C:\xampp\php\logs\php_error_log` atau `C:\xampp\apache\logs\error.log`), atau ubah `APP_DEBUG` menjadi `true` di `php/config.php` selama pengembangan.

## Tentang

Proyek mata kuliah Pemrograman Berbasis Web oleh kelompok 2, kelas 4B Sistem Informasi, Universitas Singaperbangsa Karawang.
