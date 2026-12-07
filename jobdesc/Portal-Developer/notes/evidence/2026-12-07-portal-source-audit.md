# Audit dokumentasi Portal Developer — 7 Desember 2026

**Ruang lingkup:** Frontpage, Login, Registration, 10 modul Admin, 6 modul Student. Instalasi dipertahankan sebagai bukti historis. **Basis:** [snapshot source `e6f327d`](https://github.com/Alief1150/imnehnet-iac/commit/e6f327d9926a576282cdadd3ac0b51d0cdd7b011). Audit ini membaca repository GitHub; tidak menjalankan aplikasi di IAAS-MGMT dan tidak mengubah PHP, Blade, JavaScript, database, konfigurasi server, atau infrastruktur.

## 1. Hasil pengujian fungsional

Tim pengembang mengonfirmasi pada 7 Desember 2026 bahwa Webportal berhasil dijalankan dan diuji bersama. Rekap tingkat modul: autentikasi, Admin Panel dan Student Panel — **PASS**. Status ini berdasarkan pengujian fungsional tim pengembang. Rekap teknis historis dipertahankan di bawah.

## Rekap teknis historis

| Tanggal | Pemeriksaan | Hasil yang benar-benar tercatat | Batas interpretasi |
|---|---|---|---|
| 23 Nov 2026 | Auth dan database, read-only | 57 PASS, 0 FAIL | Verifikasi route, binding, aturan dan query; bukan percobaan login/registrasi baru |
| 23 Nov 2026 | Admin, read-only | 146 PASS, 0 FAIL | Pemeriksaan implementasi 10 modul; bukan eksekusi semua tombol |
| 23 Nov 2026 | Student, read-only | 82 PASS; salah asumsi route Pentest dikoreksi dengan verifikasi `/student/guided-ctf` | Tidak menyatakan semua workflow telah diuji ulang |
| 19–20 Okt 2026 | Guided CTF | Operator melaporkan course selesai dengan 6/6 objective | Bukti historis satu alur course; tidak mencakup seluruh negative case atau reconnect |
| 5 Des 2026 | Runtime inventory | 34/34 record DB cocok dengan Incus; 0 mismatch, collector aktif, HTTP 200; 35 instance (6 Running, 29 Stopped) pada snapshot | Angka snapshot, bukan nilai tetap dan bukan bukti seluruh UI |
| 7 Des 2026 | Dokumentasi source | 17 dokumen modul ditulis ulang, 102 cuplikan source dicocokkan ke file/baris aktual, 124 slot screenshot dipertahankan | Verifikasi statis, bukan hasil test browser/CI baru |
| 7 Des 2026 | Penggunaan bersama | Operator menyatakan web sudah diuji dan dijalankan bersama tim | Dilaporkan operator; detail setiap skenario belum diserahkan |

Sumber: [verifikasi IAAS-MGMT 23 November](2026-11-23-iaas-mgmt-verification.md), [status proyek](../../../../docs/status.md), [handoff runtime 5 Desember](../../../../docs/chat-archive/2026-12-05-runtime-inventory-handoff.md).

## 2. Status CI dan batasan

[Repository Validation — run 47399492240](https://github.com/Alief1150/imnehnet-iac/actions/runs/47399492240) untuk commit runtime `750b317` tercatat selesai dengan kesimpulan **failure**: job safety-and-shell, OpenTofu dan Ansible berhasil, tetapi job webportal gagal pada langkah Run application tests. Penyebab spesifik belum ditetapkan. Jangan menyamakan source yang tersedia atau keberhasilan operasional yang dilaporkan dengan seluruh test suite lulus.

## 3. Keamanan autentikasi berdasarkan source

- Registrasi menetapkan role Student dan status Active di server, memvalidasi nama/email/password, menerapkan limiter per kombinasi email dan IP, serta menyimpan password melalui `Hash::make()`.
- Model User mengatur cast `hashed` dan menyembunyikan password serta remember token dari serialisasi model.
- Jalur perubahan password Admin, reset Student oleh Admin, dan Student Profile memiliki guard dan aturan validasi masing-masing; jangan menganggap semua rule identik.
- Password hashing bukan enkripsi bolak-balik. Algoritma dan cost efektif mengikuti konfigurasi Laravel/runtime; belum diverifikasi pada production. Tidak mengakses atau mencetak hash/password pengguna untuk pembuktian.
- Akses panel diperiksa menurut role dan status; hal ini tidak membuktikan seluruh endpoint telah lolos pengujian otorisasi negatif.
- Penegakan `must_change_password` di setiap jalur, revokasi sesi, HTTPS end-to-end, konfigurasi secure cookie, global anti-abuse dan uji penetrasi belum disertifikasi.

Rujuk [Frontpage/Login/Register](../02-frontpage-login-register.md), [Admin Users](../03-admin/07-users.md), [Admin System Settings](../03-admin/10-system-settings.md), [Student Profile](../04-student/06-profile.md). Jangan menampilkan kredensial, hash asli, session cookie, token terminal, atau data pribadi pada screenshot.

## 4. Bukti gambar

Snapshot GitHub sebelum perubahan dokumentasi: 11/11 instalasi, 6/6 autentikasi, 28/67 Admin, 0/51 Student. Total 45/135 PNG tersedia pada snapshot; 90 slot masih menunggu upload. Keberadaan PNG bukan verifikasi isi gambar atau bukti PASS end-to-end. Nama dan path seluruh gambar dipertahankan.

## 5. Aturan pencatatan hasil berikutnya

Gunakan **PASS RUNTIME** hanya bila ada tindakan, hasil aktual, waktu, dan bukti. Gunakan **AUDITED SOURCE** untuk inspeksi source, **DILAPORKAN OPERATOR** untuk penggunaan yang dilaporkan tanpa log per skenario, dan **BELUM DIVERIFIKASI** untuk regression test yang belum dijalankan. Dokumentasikan operasi mutasi hanya pada lab/akun uji yang sah; tidak perlu melakukan reset/delete atau mengubah password akun aktif demi screenshot.
