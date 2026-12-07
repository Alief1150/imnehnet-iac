# Portal Developer — Dokumentasi Implementasi Webportal IMNEHNET

**PIC:** Septihadi Malik · **Audit dokumentasi:** 7 Desember 2026 · **Basis:** [snapshot source `e6f327d`](https://github.com/Alief1150/imnehnet-iac/commit/e6f327d9926a576282cdadd3ac0b51d0cdd7b011).

Dokumentasi menjelaskan hubungan antara tampilan web, source asli, logika backend, validasi, otorisasi, dan hasil yang dapat dibuktikan. Cuplikan bertaut ke commit sumber tetap agar referensi baris tidak berubah ketika main berkembang.

## Daftar bab

| Bab | Cakupan | Screenshot tersedia pada snapshot audit |
|---|---|---:|
| [01 — Persiapan dan instalasi](01-persiapan-instalasi-webportal-imnehnet.md) | PHP, Composer, Laravel, Filament, MySQL, Node/Vite, Apache, queue, akses | 11/11 |
| [02 — Frontpage, Login, Register](02-frontpage-login-register.md) | Auth, role, validasi, hashing, middleware, redirect | 6/6 |
| [03 — Admin Panel](03-admin/README.md) | 10 modul pengelolaan portal | 28/67 |
| [04 — Student Panel](04-student/README.md) | 6 modul praktikum dan akun | 0/51 |
| **Total** | 17 dokumen modul + instalasi | **45/135** |

## Cara membaca

Setiap modul mengelompokkan screenshot terkait, cuplikan source PHP/Blade/JavaScript yang relevan, penjelasan alur data/aksi, dan batas verifikasi. Cuplikan parsial bukan file lengkap siap ditempel. Gambar yang belum tersedia tetap menggunakan path manifest agar muncul otomatis setelah upload.

- [Manifest 118 screenshot Admin dan Student](../images/SCREENSHOT-NAMING-COMPLETE-2026-11-30.md)
- [Status pengumpulan screenshot](../images/README.md)
- [Audit source dan bukti 7 Desember](evidence/2026-12-07-portal-source-audit.md)
- [Bukti read-only IAAS-MGMT 23 November](evidence/2026-11-23-iaas-mgmt-verification.md)
- [Status proyek dan bukti runtime](../../../docs/status.md)

## Status pengujian

| Area | Bukti terdokumentasi |
|---|---|
| Autentikasi | 57 PASS, 0 FAIL pada pemeriksaan read-only 23 November |
| Admin | 146 PASS, 0 FAIL pada pemeriksaan read-only 23 November |
| Student | 82 PASS; satu asumsi route Pentest dikoreksi dengan verifikasi route aktual |
| Guided CTF | Riwayat course selesai 6/6 objective dilaporkan operator |
| Runtime inventory | 34/34 record cocok, 0 mismatch dan HTTP 200 pada verifikasi 5 Desember |
| Penggunaan bersama | Dilaporkan operator telah berjalan dan diuji bersama tim |
| CI webportal | [Run 47399492240](https://github.com/Alief1150/imnehnet-iac/actions/runs/47399492240): gagal pada application tests; belum ada dasar menyatakan seluruh suite lulus |

**PASS read-only tidak sama dengan PASS end-to-end.** Dokumentasi tidak mengubah aplikasi atau server, tidak menambah bukti pengujian buatan, dan tidak menyatakan seluruh keamanan production terjamin.
