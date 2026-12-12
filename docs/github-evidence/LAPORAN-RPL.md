# Laporan GitHub dan Version Control

**Lost & Found · Tugas Rekayasa Perangkat Lunak**

Repository [aliefsatrionugroho2605/lost-found](https://github.com/aliefsatrionugroho2605/lost-found) · **Public** · Branch utama `main`

## 1. Tujuan dan ruang lingkup

Lost & Found membantu warga kampus mencatat barang hilang dan temuan. Laporan ini mendokumentasikan publikasi source PHP/MySQL, desain UI/UX FigCraft, baseline pengujian, dan alur kolaborasi GitHub. Source untuk Git disiapkan dari salinan terpisah. Source dan database asli tetap utuh.

| Direktori | Isi |
| --- | --- |
| `Admin/`, `User/`, `Asset/`, `Config/` | Modul admin dan pengguna, aset, autentikasi, dan pemuat konfigurasi database |
| `database/` | Schema bersih dan kategori awal |
| `docs/design/` | FigCraft, design system, wireframe desktop/mobile, prototype, dan screenshot aplikasi |
| `docs/testing/` | Black-Box, White-Box, CFG, jalur basis, cakupan, PDF, DOCX, XLSX, dan bukti uji |
| `docs/github-evidence/` | Laporan dan tangkapan layar halaman GitHub |

Lihat [README aplikasi](https://github.com/aliefsatrionugroho2605/lost-found#readme), [desain UI/UX](https://github.com/aliefsatrionugroho2605/lost-found/tree/main/docs/design), dan [dokumentasi pengujian](https://github.com/aliefsatrionugroho2605/lost-found/tree/main/docs/testing).

## 2. Branching, commit, dan push

Repository dibuat menggunakan GitHub CLI dan kemudian ditransfer ke pemilik saat ini. Push dilakukan melalui SSH ke `git@github.com:aliefsatrionugroho2605/lost-found.git`. Branch memisahkan integrasi, modul, dan dokumentasi agar perubahan bisa ditinjau melalui PR.

| Branch | Peran atau perubahan |
| --- | --- |
| `main` | Baseline aplikasi dan publikasi dokumentasi |
| `develop` | Integrasi perubahan sebelum PR rilis |
| `feature/authentication` | Login, logout, registrasi, dan guard sesi |
| `feature/user` | Dashboard, laporan, pencarian, profil, dan klaim User |
| `feature/admin` | Dashboard dan pengelolaan laporan, klaim, kategori, dan pengguna |
| `docs/design` | Desain FigCraft, wireframe, dan screenshot aplikasi |
| `docs/testing` | Hasil uji historis, CFG, data cakupan, dan bukti GitHub |

Contoh commit perubahan yang benar-benar dibuat meliputi `feat: import authentication baseline`, `feat: import user module baseline`, `feat: import admin module baseline`, `docs: add UI UX design and application screenshots`, dan `test: archive black-box and white-box testing evidence`. Riwayat dalam tangkapan layar awal laporan memuat **19 commit**. Commit publikasi pembaruan laporan dibuat setelah tangkapan layar tersebut. [Daftar branch](https://github.com/aliefsatrionugroho2605/lost-found/branches/all) · [Riwayat terkini](https://github.com/aliefsatrionugroho2605/lost-found/commits/main/)

## 3. Pull Request dan merge

Lima PR modul dan dokumentasi bergabung ke `develop`, diikuti PR rilis ke `main`. Empat PR berikutnya menerbitkan bukti GitHub dan laporan tugas RPL. PR memuat ringkasan perubahan dan cara verifikasi. GitHub menyimpan status merge pada halaman setiap PR.

| PR | Perubahan |
| --- | --- |
| [#1](https://github.com/aliefsatrionugroho2605/lost-found/pull/1), [#2](https://github.com/aliefsatrionugroho2605/lost-found/pull/2), [#3](https://github.com/aliefsatrionugroho2605/lost-found/pull/3) | Autentikasi, User, dan Admin |
| [#4](https://github.com/aliefsatrionugroho2605/lost-found/pull/4), [#5](https://github.com/aliefsatrionugroho2605/lost-found/pull/5) | Desain UI/UX serta arsip Black-Box dan White-Box |
| [#6](https://github.com/aliefsatrionugroho2605/lost-found/pull/6) | Rilis baseline ke `main` |
| [#16](https://github.com/aliefsatrionugroho2605/lost-found/pull/16), [#17](https://github.com/aliefsatrionugroho2605/lost-found/pull/17) | Integrasi dan rilis screenshot awal GitHub |
| [#18](https://github.com/aliefsatrionugroho2605/lost-found/pull/18), [#19](https://github.com/aliefsatrionugroho2605/lost-found/pull/19) | Integrasi dan rilis laporan RPL serta bukti Project Board |

Repository menyediakan Issue Template, Pull Request Template, dan [panduan kontribusi](https://github.com/aliefsatrionugroho2605/lost-found/blob/main/CONTRIBUTING.md).

## 4. Issues dan Project Board

[Sembilan Issues](https://github.com/aliefsatrionugroho2605/lost-found/issues) berasal dari temuan yang tercatat pada pengujian awal. Masing-masing memuat modul terdampak, prioritas, skenario QA, hasil yang diharapkan, hasil aktual, dan rujukan bukti. Pengujian baseline mencatat 26 PASS, 9 FAIL, dan 2 BLOCKED dari 37 kasus Black-Box. Enam probe White-Box menghasilkan 4 PASS dan 2 FAIL.

| Kolom | Arti dan keadaan saat screenshot Board diambil |
| --- | --- |
| To Do | Sembilan Issues baseline terbuka menunggu pengerjaan |
| In Progress | Kosong karena belum ada pekerjaan yang dinyatakan sedang dilakukan |
| In Review | Kosong karena belum ada PR aktif yang menunggu review |
| Done | Sepuluh PR yang sudah digabung pada saat pengambilan screenshot |

[Project Board public](https://github.com/users/aliefsatrionugroho2605/projects/1/views/1) menampilkan status terkini dan hanya ditautkan ke repository Lost & Found.

## 5. Transfer ownership dan audit riwayat

Transfer dari akun **abisuryoN** ke **aliefsatrionugroho2605** telah diterima oleh akun tujuan. ID repository, status Public, hash awal tujuh branch, Issues dan PR beserta identitas penulisnya cocok dengan snapshot sebelum transfer. Project Board tujuan menautkan sembilan Issues dan sepuluh PR asli dengan status yang sama. Project Board lama tetap tersedia.

Sebelum publikasi, konfigurasi lokal, dump berisi data akun, dan file unggahan runtime dikeluarkan. Surat elektronik dan kontak asli pada desain diganti di salinan FigCraft. Bukti yang disertakan diperiksa melalui pemindaian isi, metadata, dan OCR. Schema diuji pada instance MySQL sementara tanpa koneksi ke database asli.

GitHub sempat mencatat email publik profil pada commit merge yang dibuat server. Sesudah persetujuan pemilik, backup Git lokal diverifikasi. Branch `main`, `develop`, dan `docs/testing` diperbarui melalui SSH dengan atomic force-with-lease. Hash pohon sebelum dan sesudah rewrite sama pada ketiga branch. Riwayat branch baru diverifikasi memakai email GitHub `noreply`.

Pemeriksaan setelah rewrite menemukan bahwa metadata lama masih dapat diambil tanpa login melalui referensi historis GitHub. Penghapusan menyeluruh dari referensi PR lama, cache, fork, atau clone yang sudah ada tidak dapat dijamin oleh pembaruan branch. [Panduan penanganan riwayat GitHub](https://docs.github.com/en/authentication/keeping-your-account-and-data-secure/removing-sensitive-data-from-a-repository)

## 6. Kolaborasi anggota kelompok

1. Pemilik repository mengundang anggota melalui **Settings → Collaborators** menggunakan username yang diberikan anggota.
2. Anggota menerima undangan dari akun sendiri dan mengkloning repository. Jika sudah membuat clone sebelum rewrite, buat clone baru sebelum memulai pekerjaan agar riwayat lama tidak terpublikasi ulang.
3. Pilih Issue nyata, sepakati pembagian tugas, pindahkan kartu ke **In Progress** ketika mulai, dan buat branch dari `develop`.
4. Kerjakan perubahan, verifikasi dengan data demo, buat commit atas nama sendiri, lalu push branch dan buka PR ke `develop`. Pindahkan kartu ke **In Review** ketika PR siap ditinjau.
5. Anggota lain memeriksa diff, menjalankan pengujian yang relevan, dan memberi review dari akun sendiri. Pindahkan kartu ke **Done** setelah perubahan diterima dan merge dilakukan.

## 7. Lampiran bukti GitHub

Tangkapan layar berikut direkam dari Chrome pada sesi tanpa login setelah transfer repository dan Project Board selesai. Bukti ini menggambarkan keadaan halaman saat masing-masing gambar diambil.

<a id="lampiran-repository"></a>
### 1. Repository public
[Halaman repository](https://github.com/aliefsatrionugroho2605/lost-found)
![Halaman repository public Lost & Found](setelah-transfer/01-repository.png)

<a id="lampiran-source"></a>
### 2. Struktur source
[Pohon source](https://github.com/aliefsatrionugroho2605/lost-found/tree/main)
![Struktur source pada branch main](setelah-transfer/02-struktur-source.png)

<a id="lampiran-readme"></a>
### 3. README
[README](https://github.com/aliefsatrionugroho2605/lost-found#readme)
![README GitHub dengan screenshot aplikasi](setelah-transfer/03-readme.png)

<a id="lampiran-branch"></a>
### 4. Branch
[Daftar branch](https://github.com/aliefsatrionugroho2605/lost-found/branches/all)
![Daftar tujuh branch](setelah-transfer/04-branch.png)

<a id="lampiran-commit"></a>
### 5. Commit history
[Riwayat commit](https://github.com/aliefsatrionugroho2605/lost-found/commits/main/)
![Riwayat commit GitHub](setelah-transfer/05-commit-history.png)

<a id="lampiran-issues"></a>
### 6. Issues
[Issues](https://github.com/aliefsatrionugroho2605/lost-found/issues)
![Issues baseline Lost & Found](setelah-transfer/06-issues.png)

<a id="lampiran-pr"></a>
### 7. Pull Requests
[Pull Requests](https://github.com/aliefsatrionugroho2605/lost-found/pulls?q=is%3Apr+is%3Amerged)
![Pull Requests yang telah digabung](setelah-transfer/07-pull-requests.png)

<a id="lampiran-project"></a>
### 8. Project Board
[Board RPL](https://github.com/users/aliefsatrionugroho2605/projects/1/views/1)
![Project Board Lost & Found dengan empat kolom status](setelah-transfer/08-project-board.png)

<a id="lampiran-testing"></a>
### 9. Dokumentasi pengujian
[Dokumentasi pengujian](https://github.com/aliefsatrionugroho2605/lost-found/tree/main/docs/testing)
![Folder laporan pengujian pada GitHub](setelah-transfer/09-dokumentasi-pengujian.png)
