# Baseline pengujian Lost & Found

Dokumen ini merangkum pengujian aplikasi PHP dan schema sebelum persiapan GitHub. Snapshot Git mengganti cara memasok konfigurasi database dan memisahkan data awal kategori dari DDL. Checksum dalam paket merupakan bukti untuk source asli yang diuji.

| Ukuran | Hasil historis |
| --- | --- |
| Black-Box | 37 kasus · 26 PASS · 9 FAIL · 2 BLOCKED |
| White-Box | 6 probe · 4 PASS · 2 FAIL |
| CFG | 20 grafik · kompleksitas V(G) antara 1 dan 48 |
| Basis Path | 32 dari 348 jalur basis teramati |
| Pengukuran Xdebug | 157 permintaan PHP |
| Line coverage | 1131/1687 (67,0%) |
| Outcome keputusan opcode | 318/650 (48,9%) |
| Guard tingkat source | 6/6 (100%) |
| Temuan | 9 temuan tercatat |

- [Laporan PDF](Laporan%20Pengujian%20Lost%20and%20Found.pdf) dan [DOCX](Laporan%20Pengujian%20Lost%20and%20Found.docx)
- [Black-Box Testing](Blackbox%20Testing.xlsx), [White-Box Testing](Whitebox%20Testing.xlsx), dan [Bug Report](Bug%20Report.xlsx)
- [Bukti Black-Box](Screenshots/Blackbox/) dan [bukti White-Box](Screenshots/Whitebox/)
- [Control Flow Graph](Flowgraphs/) dalam format DOT, SVG, PNG, dan PDF
- [Matriks kasus, hasil, trace cakupan, CSV, dan skrip verifikasi](Test%20Scripts/)

Hasil, angka, trace, dan tangkapan layar berasal dari pengujian terdokumentasi. Dokumen DOCX yang disertakan telah menghapus penanda path lokal dan metadata pribadi, lalu PDF diekspor dari salinan tersebut.
