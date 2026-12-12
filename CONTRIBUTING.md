# Kontribusi Lost & Found

Gunakan `develop` untuk integrasi dan `main` untuk versi yang disepakati tim. Ambil branch dari `develop`. Gunakan `feature/<nama-modul>` untuk perubahan aplikasi dan `docs/<topik>` untuk dokumentasi.

1. Ambil branch terbaru, misalnya `git switch develop` dan `git pull --ff-only`.
2. Buat branch pekerjaan, misalnya `git switch -c docs/instalasi`.
3. Jalankan verifikasi yang sesuai dengan perubahan. Gunakan database dan data demo terpisah saat menguji aplikasi.
4. Periksa `git diff` dan file yang di-stage. Simpan konfigurasi lokal, kredensial, data unggahan, dan sesi di luar commit.
5. Buat commit yang menjelaskan perubahan nyata, misalnya `docs: clarify MySQL setup`. Push branch sendiri dan buka Pull Request ke `develop`.
6. Anggota tim yang melakukan review mencatat hasil verifikasi dengan akun sendiri. Setelah perubahan terintegrasi, buka PR `develop` → `main` untuk rilis.

Simpan laporan baseline di `docs/testing/`. Cantumkan ID temuan ketika mengusulkan perbaikan, serta simpan bukti pengujian ulang sebagai hasil terpisah.

## Akses anggota kelompok

Pemilik repository membuka **Settings → Collaborators → Add people**, menggunakan username GitHub yang diberikan anggota, dan mengirim undangan. Setiap anggota menerima undangan melalui akun masing-masing kemudian mengkloning dengan `git clone git@github.com:aliefsatrionugroho2605/lost-found.git`. Anggota memilih issue yang disepakati, membuat branch dan commit sendiri, lalu membuka atau meninjau PR sesuai pembagian tugas.
