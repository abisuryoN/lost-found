# Lost & Found

![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777BB4)
![MySQL 8](https://img.shields.io/badge/MySQL-8-4479A1)
![Baseline pengujian](https://img.shields.io/badge/QA-baseline%20terdokumentasi-2563EB)

Lost & Found adalah aplikasi web untuk mencatat barang hilang dan barang temuan di lingkungan kampus. Aplikasi ini dikembangkan untuk mata kuliah Rekayasa Perangkat Lunak. Pencatatan terpusat membantu pelapor dan pencari menelusuri barang berdasarkan kategori, lokasi, dan status, serta membantu admin memoderasi laporan.

## Fitur

| Peran | Fitur |
| --- | --- |
| Pengunjung | Beranda, registrasi, dan login |
| User | Dashboard, laporan hilang atau ditemukan, unggah foto, pencarian dan filter, detail barang, serta daftar laporan pribadi |
| Admin | Dashboard, moderasi laporan dan klaim, daftar kategori, serta daftar pengguna |

Baseline mencakup UI profil dan klaim dengan keterbatasan yang dirinci pada bagian **Known issues**.

## Teknologi dan arsitektur

PHP native memakai sesi untuk autentikasi dan mengakses MySQL melalui `mysqli`. Halaman PHP memproses permintaan dan merender HTML. CSS dan JavaScript berada di `Asset/`. Entitas MySQL meliputi pengguna, kategori, barang, dan klaim. Desain interaktif dibuat dengan FigCraft, sementara hasil pengujian baseline berasal dari browser dan Xdebug.

```text
.
├── Admin/                  Modul moderator
├── User/                   Modul pengguna
├── admin → Admin           Alias rute pada Linux
├── user → User             Alias rute pada Linux
├── Asset/                  CSS dan JavaScript
├── Config/                 Autentikasi dan konfigurasi koneksi
├── Upload/                 Aturan Apache dari source baseline
├── uploads/                Direktori runtime untuk file unggahan
├── database/               Schema dan kategori awal
├── docs/
│   ├── design/             FigCraft, wireframe, dan screenshot aplikasi
│   ├── testing/            Laporan, CFG, screenshot, dan data cakupan
│   └── github-evidence/     Bukti Version Control
├── index.php
├── login.php
├── logout.php
└── register.php
```

## Instalasi

Gunakan Git dengan dukungan symlink, PHP CLI 8.3 atau lebih baru dengan ekstensi `mysqli`, `mbstring`, dan `fileinfo`, serta MySQL 8. Gunakan akun MySQL yang dapat membuat schema pengembangan dan memberikan izin pada akun aplikasi.

```sh
git clone git@github.com:aliefsatrionugroho2605/lost-found.git
cd lost-found
```

Buat schema dan akun aplikasi baru melalui sesi administratif MySQL. Ganti placeholder sandi dengan sandi lokal pilihan sendiri.

```sql
CREATE DATABASE lost_found_dev CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
CREATE USER 'lost_found_app'@'localhost' IDENTIFIED BY '<sandi-lokal>';
GRANT SELECT, INSERT, UPDATE, DELETE ON lost_found_dev.* TO 'lost_found_app'@'localhost';
```

Impor struktur dan kategori dengan akun instalasi yang memiliki izin untuk membuat dan mengisi tabel.

```sh
mysql -u NAMA_ADMIN_MYSQL -p lost_found_dev < database/schema.sql
mysql -u NAMA_ADMIN_MYSQL -p lost_found_dev < database/categories.sql
cp Config/database.example.php Config/database.local.php
```

Isi sandi pada `Config/database.local.php`. Variabel `LF_DB_HOST`, `LF_DB_PORT`, `LF_DB_NAME`, `LF_DB_USER`, dan `LF_DB_PASSWORD` dapat digunakan untuk memasok konfigurasi dari environment. Pastikan proses PHP dapat menulis ke `uploads/items`, `uploads/profiles`, dan `uploads/claims`.

```sh
php -S 127.0.0.1:8080 -t .
```

Buka [aplikasi lokal](http://127.0.0.1:8080/), lalu daftarkan akun demo. Untuk mencoba modul Admin, ubah kolom `role` menjadi `admin` untuk akun demo pilihan sendiri melalui klien MySQL pada schema pengembangan. Keluar lalu masuk kembali agar sesi memuat peran terbaru.

## Tampilan aplikasi

| Beranda desktop | Dashboard User mobile |
| --- | --- |
| ![Beranda aplikasi di desktop](docs/design/screenshots/landing-desktop.png) | ![Dashboard aplikasi di ponsel](docs/design/screenshots/user-dashboard-mobile.png) |

Lihat [desain UI/UX, prototype FigCraft, dan wireframe](docs/design/README.md) serta [galeri screenshot aplikasi](docs/design/screenshots/).

## Ringkasan pengujian

Baseline Black-Box mencatat **37 kasus** dengan 26 PASS, 9 FAIL, dan 2 BLOCKED. White-Box mencatat **6 probe** dengan 4 PASS dan 2 FAIL. Dari 157 permintaan PHP, cakupan baris mencapai **67,0%** (1131/1687) dan cakupan outcome keputusan opcode **48,9%** (318/650). [Dokumentasi pengujian](docs/testing/README.md) memuat laporan, grafik, jalur basis, dan bukti asli.

## Known issues

- Daftar publik mengalihkan pengunjung ke login dan formulir laporan belum menangani batas panjang judul sesuai ekspektasi.
- Alur pengajuan klaim, daftar klaim User, profil, dan pengubahan kategori memiliki kendala pada baseline.
- Pengujian mencatat ketidaksesuaian pembatasan peran, validasi server untuk email, dan visibilitas detail laporan. Rujuk [ringkasan dan workbook temuan](docs/testing/README.md).

## Kontribusi

Gunakan `develop` untuk integrasi, branch terpisah untuk setiap pekerjaan, dan Pull Request untuk review. [Panduan kontribusi](CONTRIBUTING.md) memuat alur kerja dan cara memberikan akses kepada anggota kelompok.
