# Handoff — Dokumentasi Portal per Screenshot, 7 Desember 2026

## Ruang lingkup
Operator meminta seluruh dokumentasi Portal Developer menjelaskan tiap gambar dan action secara langsung, bukan beberapa gambar dengan satu cuplikan source umum. 18 dokumen diperbarui: 11 bukti instalasi, 6 autentikasi, 67 Admin, 51 Student (135 slot). Nama/relative path gambar dipertahankan. Susunan setiap gambar UI: judul, gambar/caption, uraian fungsi dan mekanisme, cuplikan source asli serta tautan commit dan nomor baris. Bukti instalasi mempertahankan prosedur historis dan menambah konfigurasi/source di bawah setiap gambar.

## Referensi source
Snapshot [891d542](https://github.com/Alief1150/imnehnet-iac/commit/891d54256e4e6a687b16a769d81687e14a42a281) adalah source production yang disinkronkan sebelumnya untuk 11 file; Activity Logs dan System Settings memakai snapshot [cb18197](https://github.com/Alief1150/imnehnet-iac/commit/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4). Cuplikan diambil dari file repository pada commit yang ditautkan; bukan rekonstruksi. Pemeriksaan struktur: 135/135 gambar memiliki penjelasan dan cuplikan terkait. Rincian pengujian sebelumnya dipertahankan; tidak ada hasil uji runtime baru. Source aplikasi, migration, PNG, dan server tidak diubah oleh batch dokumentasi ini.

## Batas verifikasi dan berikutnya
- 17 tracked file dan satu migration production masih berbeda menurut inventory sebelumnya; lihat [handoff V41.1](./2026-12-07-ctf-history-production-handoff.md). Referensi GitHub pada modul tersebut bukan jaminan full production parity.
- Slot gambar bukan jumlah PNG yang telah diunggah. Lanjutkan pengumpulan screenshot menggunakan manifest existing, tanpa memicu operasi destruktif untuk bukti. Jangan tampilkan data pribadi/secret.
- Permanent Delete aktual, cross-role mutation dan browser Student V41.1 tetap membutuhkan bukti terpisah. Tidak ada CI atau runtime test baru pada dokumentasi ini.
- Perbaikan dokumentasi saja dapat direvert per commit non-force jika diperlukan; jangan revert source production atau screenshot yang diunggah pengguna.
