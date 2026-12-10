# Pengujian Guided CTF dan Terminal Berbasis Web — IMNEHNET

**Penanggung jawab:** Septihadi Malik (2407421001) — Portal Developer  
**Jenis pengujian:** internal, black-box dan end-to-end pada lingkungan aktual  
**Keterlacakan laporan:** TC-05 / FR-05 dan TC-06 / FR-06; BAB V §5.3, §5.4.3 dan Lampiran C  
**Skenario:** IMNEHNET Web Server Breach  
**Tanggal penyusunan:** 10 Desember 2026 (bukan tanggal pelaksanaan ulang)  
**Tanggal pelaksanaan ulang / ID sesi:** diisi operator saat pengambilan bukti.

## 1. Tujuan dan ruang lingkup

Memverifikasi konektivitas terminal berbasis web pada pasangan container milik mahasiswa, validasi enam objective secara berurutan, penolakan penyelesaian yang belum memenuhi syarat, serta pencatatan progres dan hasil course. Uji dilakukan pada akun dan target latihan milik proyek yang diizinkan; tidak mencakup target eksternal, audit keamanan menyeluruh atau uji kapasitas kelas.

## 2. Prasyarat dan instrumen

- IAAS-MGMT, LAB-ATK dan LAB-ENV aktif; portal, MySQL, worker antrean dan Incus tersedia.
- Akun Student uji aktif dengan pasangan lab sendiri; gunakan satu sesi baru atau sesi uji tanpa progres. Jangan reset sesi milik mahasiswa lain.
- Browser, terminal berbasis web, petunjuk resmi objective pada portal, screenshot dan pencatatan waktu lokal WIB. Incus CLI opsional untuk konfirmasi oleh operator berwenang.
- Catat tanggal, ID sesi, course, status awal dan akhir. Jangan menyalin password, token terminal, flag, data peserta lain atau URL bertoken ke bukti.

## 3. Metode dan prosedur

Jalankan langkah sesuai urutan di bawah pada sesi yang sama. Cek hasil aktual setelah setiap langkah sebelum melanjutkan. Untuk objective yang terverifikasi otomatis, tunggu pembaruan tampilan; source polling menggunakan interval 5 detik. Jangan memaksa progres melalui basis data, console browser atau perubahan source. Jika progress melompat karena validator otomatis, catat keadaan yang benar-benar terlihat; jangan membuat screenshot rekayasa. Gunakan hanya petunjuk di portal dan target latihan sendiri.

| ID internal | TC laporan | Skenario | Prosedur | Kriteria penerimaan | Nama bukti |
|---|---|---|---|---|---|
| CTF-01 | TC-05 | Kesiapan lab | Login Student menggunakan akun uji; buka My Labs; pilih sesi baru atau sesi uji yang belum memiliki progres; tunggu Ready. Catat ID sesi. | Lab Ready, pasangan Attacker/Victim tersedia. | 01-lab-ready.png |
| CTF-02 | TC-05 | Terminal Attacker | Buka terminal Attacker pada My Labs, jalankan `hostname` dan `whoami`. Cocokkan identitas dengan environment milik akun uji. | Terminal menampilkan hasil perintah dari container Attacker. | 02-terminal-attacker.png |
| CTF-03 | TC-05 | Terminal Victim | Buka terminal Victim yang disediakan My Labs; jalankan `hostname` dan `whoami` apabila terminal mengizinkan input; jika read-only, dokumentasikan keluaran yang tersedia dan catat batasnya. | Terminal Victim terhubung ke pasangan yang benar; keluaran tampil sesuai kemampuan terminal. | 03-terminal-victim.png |
| CTF-04 | TC-06 | Kondisi awal course | Buka menu Pentest, pilih IMNEHNET Web Server Breach; pastikan sesi yang sama, progres 0/6 dan objective pertama aktif. | Course tersedia, progres awal 0/6; objective berikutnya terkunci sesuai aturan. | 04-ctf-initial-0-of-6.png |
| CTF-05 | TC-06 | Validasi syarat belum terpenuhi | Sebelum menyelesaikan objective pertama, gunakan tombol pemeriksaan jika tersedia atau tunggu polling tanpa menjalankan aktivitas yang dipersyaratkan. Amati progres dan status objective. | Progres tidak bertambah; objective belum selesai. Tidak harus muncul pesan error. | 05-validation-incomplete.png |
| CTF-06 | TC-06 | Host Discovery | Ikuti petunjuk objective aktif di portal, hanya terhadap pasangan lab sendiri; tunggu verifikasi bukti. | Objective 1 selesai; progres 1/6. | 06-objective-01-host-discovery.png |
| CTF-07 | TC-06 | Port & Service Reconnaissance | Ikuti petunjuk objective aktif pada target lab sendiri; tunggu validasi. | Objective 2 selesai; progres 2/6. | 07-objective-02-port-service.png |
| CTF-08 | TC-06 | Web Reconnaissance | Ikuti petunjuk objective aktif; tunggu validasi. | Objective 3 selesai; progres 3/6. | 08-objective-03-web-reconnaissance.png |
| CTF-09 | TC-06 | Hidden Directory Discovery | Ikuti petunjuk objective aktif pada target yang dialokasikan; tunggu validasi. | Objective 4 selesai; progres 4/6. | 09-objective-04-hidden-directory.png |
| CTF-10 | TC-06 | Vulnerability Discovery | Ikuti skenario latihan yang disediakan portal; tunggu validasi. | Objective 5 selesai; progres 5/6. | 10-objective-05-vulnerability.png |
| CTF-11 | TC-06 | Penolakan flag tidak valid | Pada objective terakhir, gunakan nilai dummy `TEST-INVALID-FLAG` apabila kolom Submit Flag tersedia. Jika UI belum mengizinkan submit, dokumentasikan kondisi tersebut; jangan memaksa atau mengubah state. | Flag salah ditolak atau pengiriman dicegah; progres tetap 5/6. Catat perilaku aktual. | 11-invalid-flag-rejected.png |
| CTF-12 | TC-06 | Exploit & Capture Flag / penyelesaian | Selesaikan objective terakhir sesuai petunjuk resmi skenario pada target sendiri; masukkan flag yang diperoleh dari lab melalui UI. Jangan memotret nilai flag. | Progres 6/6 dan COURSE COMPLETED. | 12-course-completed-6-of-6.png |
| CTF-13 | TC-06 | Persistensi hasil | Muat ulang halaman setelah course selesai; buka History dan periksa record sesi yang sama. Jangan reset atau delete sebelum bukti dicatat. | Progres 6/6 tetap tercatat; History menampilkan hasil sesuai sesi. | 13-history-completed.png |

## 4. Hasil aktual dan status

Uji end-to-end historis pada 19 Oktober 2026 tercatat PASS untuk course IMNEHNET Web Server Breach, dengan progres 2/6 hingga 6/6 dan status COURSE COMPLETED. Operator Portal Developer juga mengonfirmasi pengujian langsung bahwa penyelesaian yang belum memenuhi persyaratan tidak diterima dan progres tidak bertambah. Bukti baru per langkah di bawah belum diunggah pada saat dokumen ini disusun. Jangan menyamakan hasil historis atau konfirmasi operator dengan pengujian ulang tanggal 10 Desember.

| ID laporan | Hasil aktual yang telah dilaporkan | Status laporan | Bukti |
|---|---|---|---|
| TC-05 / FR-05 | Terminal lab aktif dapat diakses dan menjalankan perintah; pasangan terminal Connected tercatat pada uji fungsional P1-02. | PASS (uji terdokumentasi) | [Uji fungsional P1](../../Cloud-Architect/pengujian/PENGUJIAN-01-FUNGSIONAL-LAAS.md) |
| TC-06 / FR-06 | Course mencapai 6/6 dan COURSE COMPLETED; operator mengonfirmasi validasi syarat yang belum terpenuhi tidak menambah progres. | PASS (uji historis dan konfirmasi operator) | [Milestone 19 Oktober](../../../docs/history/2026-10-19-guided-ctf-end-to-end-smoke-test.md) |

### Lembar pencatatan pengujian ulang

PASS jika hasil aktual memenuhi kriteria pada tabel prosedur; FAIL jika tidak; BELUM DIUJI jika langkah belum dijalankan. Apabila bukti tidak lengkap, catat kondisi sebenarnya. Hasil langkah tambahan seperti penolakan flag salah dan persistensi History dicatat terpisah, tidak dianggap sudah lulus hanya dari hasil historis.

| ID | Hasil aktual pengujian ulang | Status ulang | Bukti |
|---|---|---|---|
| CTF-01 | — | BELUM DIUJI | [Bukti](images/guided-ctf/01-lab-ready.png) |
| CTF-02 | — | BELUM DIUJI | [Bukti](images/guided-ctf/02-terminal-attacker.png) |
| CTF-03 | — | BELUM DIUJI | [Bukti](images/guided-ctf/03-terminal-victim.png) |
| CTF-04 | — | BELUM DIUJI | [Bukti](images/guided-ctf/04-ctf-initial-0-of-6.png) |
| CTF-05 | — | BELUM DIUJI | [Bukti](images/guided-ctf/05-validation-incomplete.png) |
| CTF-06 | — | BELUM DIUJI | [Bukti](images/guided-ctf/06-objective-01-host-discovery.png) |
| CTF-07 | — | BELUM DIUJI | [Bukti](images/guided-ctf/07-objective-02-port-service.png) |
| CTF-08 | — | BELUM DIUJI | [Bukti](images/guided-ctf/08-objective-03-web-reconnaissance.png) |
| CTF-09 | — | BELUM DIUJI | [Bukti](images/guided-ctf/09-objective-04-hidden-directory.png) |
| CTF-10 | — | BELUM DIUJI | [Bukti](images/guided-ctf/10-objective-05-vulnerability.png) |
| CTF-11 | — | BELUM DIUJI | [Bukti](images/guided-ctf/11-invalid-flag-rejected.png) |
| CTF-12 | — | BELUM DIUJI | [Bukti](images/guided-ctf/12-course-completed-6-of-6.png) |
| CTF-13 | — | BELUM DIUJI | [Bukti](images/guided-ctf/13-history-completed.png) |

## 5. Bukti historis yang tersedia

![Progres 2/6](../../../documents/evidence/guided-ctf/2026-10-19-guided-ctf-progress-2-of-6.jpg)

*Gambar 1. Bukti historis Guided CTF mencapai progres 2/6.*

![Course completed 6/6](../../../documents/evidence/guided-ctf/2026-10-19-guided-ctf-course-completed.jpg)

*Gambar 2. Bukti historis penyelesaian course 6/6, 19 Oktober 2026.*

## 6. Bukti pengujian ulang

Unggah PNG dengan nama persis sesuai tabel, ke `jobdesc/Portal-Developer/pengujian/images/guided-ctf/`. Tautan di bawah baru akan menampilkan bukti setelah file diunggah. Ambil gambar pada sesi yang sama, gunakan resolusi asli, dan pertahankan status/progres yang terlihat. Redaksi informasi sensitif tanpa mengubah hasil pengujian.

### Gambar 3. Kesiapan lab

![Bukti CTF-01: Kesiapan lab](images/guided-ctf/01-lab-ready.png)

*CTF-01 — Lab Ready, pasangan Attacker/Victim tersedia. (kriteria, bukan klaim hasil ulang sebelum bukti tersedia).*

### Gambar 4. Terminal Attacker

![Bukti CTF-02: Terminal Attacker](images/guided-ctf/02-terminal-attacker.png)

*CTF-02 — Terminal menampilkan hasil perintah dari container Attacker. (kriteria, bukan klaim hasil ulang sebelum bukti tersedia).*

### Gambar 5. Terminal Victim

![Bukti CTF-03: Terminal Victim](images/guided-ctf/03-terminal-victim.png)

*CTF-03 — Terminal Victim terhubung ke pasangan yang benar; keluaran tampil sesuai kemampuan terminal. (kriteria, bukan klaim hasil ulang sebelum bukti tersedia).*

### Gambar 6. Kondisi awal course

![Bukti CTF-04: Kondisi awal course](images/guided-ctf/04-ctf-initial-0-of-6.png)

*CTF-04 — Course tersedia, progres awal 0/6; objective berikutnya terkunci sesuai aturan. (kriteria, bukan klaim hasil ulang sebelum bukti tersedia).*

### Gambar 7. Validasi syarat belum terpenuhi

![Bukti CTF-05: Validasi syarat belum terpenuhi](images/guided-ctf/05-validation-incomplete.png)

*CTF-05 — Progres tidak bertambah; objective belum selesai. Tidak harus muncul pesan error. (kriteria, bukan klaim hasil ulang sebelum bukti tersedia).*

### Gambar 8. Host Discovery

![Bukti CTF-06: Host Discovery](images/guided-ctf/06-objective-01-host-discovery.png)

*CTF-06 — Objective 1 selesai; progres 1/6. (kriteria, bukan klaim hasil ulang sebelum bukti tersedia).*

### Gambar 9. Port & Service Reconnaissance

![Bukti CTF-07: Port & Service Reconnaissance](images/guided-ctf/07-objective-02-port-service.png)

*CTF-07 — Objective 2 selesai; progres 2/6. (kriteria, bukan klaim hasil ulang sebelum bukti tersedia).*

### Gambar 10. Web Reconnaissance

![Bukti CTF-08: Web Reconnaissance](images/guided-ctf/08-objective-03-web-reconnaissance.png)

*CTF-08 — Objective 3 selesai; progres 3/6. (kriteria, bukan klaim hasil ulang sebelum bukti tersedia).*

### Gambar 11. Hidden Directory Discovery

![Bukti CTF-09: Hidden Directory Discovery](images/guided-ctf/09-objective-04-hidden-directory.png)

*CTF-09 — Objective 4 selesai; progres 4/6. (kriteria, bukan klaim hasil ulang sebelum bukti tersedia).*

### Gambar 12. Vulnerability Discovery

![Bukti CTF-10: Vulnerability Discovery](images/guided-ctf/10-objective-05-vulnerability.png)

*CTF-10 — Objective 5 selesai; progres 5/6. (kriteria, bukan klaim hasil ulang sebelum bukti tersedia).*

### Gambar 13. Penolakan flag tidak valid

![Bukti CTF-11: Penolakan flag tidak valid](images/guided-ctf/11-invalid-flag-rejected.png)

*CTF-11 — Flag salah ditolak atau pengiriman dicegah; progres tetap 5/6. Catat perilaku aktual. (kriteria, bukan klaim hasil ulang sebelum bukti tersedia).*

### Gambar 14. Exploit & Capture Flag / penyelesaian

![Bukti CTF-12: Exploit & Capture Flag / penyelesaian](images/guided-ctf/12-course-completed-6-of-6.png)

*CTF-12 — Progres 6/6 dan COURSE COMPLETED. (kriteria, bukan klaim hasil ulang sebelum bukti tersedia).*

### Gambar 15. Persistensi hasil

![Bukti CTF-13: Persistensi hasil](images/guided-ctf/13-history-completed.png)

*CTF-13 — Progres 6/6 tetap tercatat; History menampilkan hasil sesuai sesi. (kriteria, bukan klaim hasil ulang sebelum bukti tersedia).*

## 7. Referensi implementasi

- [Dokumentasi Student Pentest](../notes/04-student/03-pentest.md)
- [GuidedCtf.php — source pada snapshot sebelum penyusunan](https://github.com/Alief1150/imnehnet-iac/blob/8cf1fbca56edca1d7a9cca50485c768df0e3cc28/webportal/app/Filament/Pages/GuidedCtf.php): pemilihan sesi milik akun, polling validator, submitFlag, objectiveList.
- [My Labs](../notes/04-student/02-my-labs.md) dan [History](../notes/04-student/04-history.md).
- [Status proyek](../../../docs/status.md).

## 8. Kesimpulan

Bukti historis mendukung keberhasilan fungsi terminal dan penyelesaian enam objective pada skenario yang diuji. Konfirmasi operator mendukung perilaku validasi syarat yang belum terpenuhi. Pengujian ulang dengan bukti per langkah akan memperkuat keterlacakan TC-05 dan TC-06 pada laporan akhir. Tidak ada klaim pengujian ulang atau perubahan server dalam penyusunan dokumen ini.
