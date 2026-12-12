# Verifikasi bukti pengujian

Skrip `verify_artifacts.py` membaca hasil JSON, spreadsheet, link bukti, grafik, laporan, dan trace Xdebug. Skrip menghitung ulang agregat rekaman tanpa menjalankan PHP, browser, atau MySQL.

Gunakan lingkungan Python terpisah dengan `openpyxl`, `Pillow`, dan perintah `pdftotext`, lalu jalankan dari root repository.

```sh
python3 "docs/testing/Test Scripts/verify_artifacts.py"
```

`source-sha256.txt` dan `php-lint.txt` mencatat baseline historis. Konfigurasi database dan dump lokal diganti saat persiapan Git, sehingga pemeriksaan checksum baseline berlaku pada pohon source asli.
