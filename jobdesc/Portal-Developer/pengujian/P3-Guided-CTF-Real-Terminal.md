# Pengujian Guided CTF dan Terminal Berbasis Web — IMNEHNET

**Penanggung jawab:** Septihadi Malik (2407421001) — Portal Developer  
**Jenis pengujian:** internal, black-box dan end-to-end pada lingkungan aktual  
**Keterlacakan laporan:** TC-05 / FR-05 dan TC-06 / FR-06; BAB V §5.3, §5.4.3 dan Lampiran C  
**Skenario:** IMNEHNET Web Server Breach  
**Tanggal pengujian:** 10 Desember 2026 (berdasarkan konfirmasi operator)  
**Versi portal:** V4.3.5 — [commit 76a2c7f](https://github.com/Alief1150/imnehnet-iac/commit/76a2c7f9833b3e82110c61ebae88b79635619e5b)  
**ID sesi:** tidak dicatat dalam metadata pengujian.

## 1. Tujuan dan ruang lingkup

Memverifikasi konektivitas terminal berbasis web pada pasangan container milik mahasiswa, validasi enam objective secara berurutan, penolakan penyelesaian yang belum memenuhi syarat, serta pencatatan progres dan hasil course. Uji dilakukan pada akun dan target latihan milik proyek yang diizinkan; tidak mencakup target eksternal, audit keamanan menyeluruh atau uji kapasitas kelas.

## 2. Prasyarat dan instrumen

- IAAS-MGMT, LAB-ATK dan LAB-ENV aktif; portal, MySQL, worker antrean dan Incus tersedia.
- Akun Student uji aktif dengan pasangan lab sendiri; gunakan satu sesi baru atau sesi uji tanpa progres. Jangan reset sesi milik mahasiswa lain.
- Browser, terminal berbasis web, petunjuk resmi objective pada portal, screenshot dan pencatatan waktu lokal WIB. Incus CLI opsional untuk konfirmasi oleh operator berwenang.
- Catat tanggal, ID sesi, course, status awal dan akhir. Jangan menyalin password, token terminal, flag, data peserta lain atau URL bertoken ke bukti.

## 3. Metode dan prosedur

Jalankan langkah sesuai urutan di bawah pada sesi yang sama. Cek hasil aktual setelah setiap langkah sebelum melanjutkan. Untuk objective yang terverifikasi otomatis, tunggu pembaruan tampilan; source polling menggunakan interval 5 detik. Jangan memaksa progres melalui basis data, console browser atau perubahan source. Jika progres melompat karena validator otomatis, catat keadaan yang benar-benar terlihat; jangan membuat screenshot rekayasa. Gunakan hanya petunjuk di portal dan target latihan sendiri.

| ID internal | TC laporan | Skenario | Prosedur | Kriteria penerimaan | Nama bukti |
|---|---|---|---|---|---|
| CTF-01 | TC-05 | Kesiapan lab | Login Student menggunakan akun uji; buka My Labs; pilih sesi baru atau sesi uji yang belum memiliki progres; tunggu Ready. Catat ID sesi. | Lab Ready, pasangan Attacker/Victim tersedia. | 01-lab-ready.png |
| CTF-02 | TC-05 | Terminal Attacker | Buka terminal Attacker pada My Labs, jalankan `hostname` dan `whoami`. Cocokkan identitas dengan environment milik akun uji. | Terminal menampilkan hasil perintah dari container Attacker. | 02-terminal-attacker.png |
| CTF-03 | TC-05 | Terminal Victim | Buka terminal Victim yang disediakan My Labs; jalankan `hostname` dan `whoami` apabila terminal mengizinkan input; jika read-only, dokumentasikan keluaran yang tersedia dan catat batasnya. | Terminal Victim terhubung ke pasangan yang benar; keluaran tampil sesuai kemampuan terminal. | 03-terminal-victim.png |
| CTF-04 | TC-06 | Kondisi awal course | Buka menu Pentest, pilih IMNEHNET Web Server Breach; pastikan sesi yang sama, progres 0/6 dan objective pertama aktif. | Course tersedia, progres awal 0/6; objective berikutnya terkunci sesuai aturan. | 04-ctf-initial-0-of-6.png |
| CTF-05 | TC-06 | Validasi syarat belum terpenuhi | Sebelum memenuhi persyaratan objective aktif, buka tab Validasi dan klik Periksa progres. Amati notifikasi, status objective dan jumlah progres. | Notifikasi menampilkan objective aktif dan progres aktual; progres tidak bertambah. | 05-validation-incomplete.png |
| CTF-06 | TC-06 | Host Discovery | Ikuti petunjuk objective aktif di portal, hanya terhadap pasangan lab sendiri; tunggu verifikasi bukti. | Objective 1 selesai; progres 1/6. | 06-objective-01-host-discovery.png |
| CTF-07 | TC-06 | Port & Service Reconnaissance | Ikuti petunjuk objective aktif pada target lab sendiri; tunggu validasi. | Objective 2 selesai; progres 2/6. | 07-objective-02-port-service.png |
| CTF-08 | TC-06 | Web Reconnaissance | Ikuti petunjuk objective aktif; tunggu validasi. | Objective 3 selesai; progres 3/6. | 08-objective-03-web-reconnaissance.png |
| CTF-09 | TC-06 | Hidden Directory Discovery | Ikuti petunjuk objective aktif pada target yang dialokasikan; tunggu validasi. | Objective 4 selesai; progres 4/6. | 09-objective-04-hidden-directory.png |
| CTF-10 | TC-06 | Vulnerability Discovery | Ikuti skenario latihan yang disediakan portal; tunggu validasi. | Objective 5 selesai; progres 5/6. | 10-objective-05-vulnerability.png |
| CTF-11 | TC-06 | Penolakan flag tidak valid | Pada objective terakhir, gunakan nilai dummy `TEST-INVALID-FLAG` apabila kolom Submit Flag tersedia. Jika UI belum mengizinkan submit, dokumentasikan kondisi tersebut; jangan memaksa atau mengubah state. | Flag salah ditolak atau pengiriman dicegah; progres tetap 5/6. Catat perilaku aktual. | 11-invalid-flag-rejected.png |
| CTF-12 | TC-06 | Exploit & Capture Flag / penyelesaian | Selesaikan objective terakhir sesuai petunjuk resmi skenario pada target sendiri; masukkan flag yang diperoleh dari lab melalui UI. Jangan memotret nilai flag. | Progres 6/6 dan COURSE COMPLETED. | 12-course-completed-6-of-6.png |
| CTF-13 | TC-06 | Persistensi hasil | Muat ulang halaman setelah course selesai; buka History dan periksa record sesi yang sama. Jangan reset atau delete sebelum bukti dicatat. | Progres 6/6 tetap tercatat; History menampilkan hasil sesuai sesi. | 13-history-completed.png |

## 4. Hasil aktual pengujian

Pengujian internal pada 10 Desember 2026 menggunakan portal IMNEHNET V4.3.5. Berdasarkan konfirmasi langsung Septihadi Malik sebagai pelaksana pengujian, seluruh 13 skenario memenuhi kriteria penerimaan. Sebanyak 13 berkas screenshot tersedia di direktori bukti. Status PASS merupakan hasil yang dilaporkan operator; pemeriksaan repository memastikan keberadaan berkas, bukan pengujian ulang independen atau inspeksi visual setiap screenshot.

| ID | Hasil aktual (konfirmasi operator) | Status | Bukti |
|---|---|---|---|
| CTF-01 | Lab mencapai status Ready dan pasangan Attacker/Victim tersedia. | PASS | [Gambar 1](images/guided-ctf/01-lab-ready.png) |
| CTF-02 | Terminal Attacker terhubung dan menampilkan hasil perintah. | PASS | [Gambar 2](images/guided-ctf/02-terminal-attacker.png) |
| CTF-03 | Terminal Victim terhubung dan menampilkan keluaran lingkungan praktikum. | PASS | [Gambar 3](images/guided-ctf/03-terminal-victim.png) |
| CTF-04 | Progres awal 0/6; objective pertama aktif dan objective berikutnya terkunci. | PASS | [Gambar 4](images/guided-ctf/04-ctf-initial-0-of-6.png) |
| CTF-05 | Pemeriksaan manual menampilkan notifikasi objective belum terpenuhi beserta progres aktual; progres tidak bertambah. | PASS | [Gambar 5](images/guided-ctf/05-validation-incomplete.png) |
| CTF-06 | Host Discovery selesai; progres 1/6. | PASS | [Gambar 6](images/guided-ctf/06-objective-01-host-discovery.png) |
| CTF-07 | Port & Service Reconnaissance selesai; progres 2/6. | PASS | [Gambar 7](images/guided-ctf/07-objective-02-port-service.png) |
| CTF-08 | Web Reconnaissance selesai; progres 3/6. | PASS | [Gambar 8](images/guided-ctf/08-objective-03-web-reconnaissance.png) |
| CTF-09 | Hidden Directory Discovery selesai; progres 4/6. | PASS | [Gambar 9](images/guided-ctf/09-objective-04-hidden-directory.png) |
| CTF-10 | Vulnerability Discovery selesai; progres 5/6. | PASS | [Gambar 10](images/guided-ctf/10-objective-05-vulnerability.png) |
| CTF-11 | Flag tidak valid tidak diterima; progres tidak bertambah dari 5/6. | PASS | [Gambar 11](images/guided-ctf/11-invalid-flag-rejected.png) |
| CTF-12 | Seluruh enam objective selesai; progres 6/6 dan Course Completed. | PASS | [Gambar 12](images/guided-ctf/12-course-completed-6-of-6.png) |
| CTF-13 | Hasil penyelesaian tersimpan dan tersedia melalui History. | PASS | [Gambar 13](images/guided-ctf/13-history-completed.png) |

### Rekapitulasi ketercapaian

| Test ID / Req ID | Cakupan | Lulus | Status |
|---|---|---:|---|
| TC-05 / FR-05 | Kesiapan lab dan terminal berbasis web | 3/3 | PASS |
| TC-06 / FR-06 | Guided CTF, validasi positif dan negatif, persistensi hasil | 10/10 | PASS |
| **Total** | **Skenario internal Guided CTF dan terminal** | **13/13 (100%)** | **PASS** |

Persentase tersebut hanya berlaku untuk 13 skenario dalam dokumen ini, bukan seluruh pengujian sistem LaaS atau kapasitas pengguna.

## 5. Dokumentasi bukti pengujian

Bukti menggunakan screenshot portal terbaru yang diunggah oleh Portal Developer. Uraian setiap gambar merujuk pada hasil yang dikonfirmasi operator.

### Gambar 1. Kesiapan lab

![CTF-01 — Kesiapan lab](images/guided-ctf/01-lab-ready.png)

*CTF-01 — Lab mencapai status Ready dan pasangan Attacker/Victim tersedia. Status: PASS.*

### Gambar 2. Terminal Attacker

![CTF-02 — Terminal Attacker](images/guided-ctf/02-terminal-attacker.png)

*CTF-02 — Terminal Attacker terhubung dan menampilkan hasil perintah. Status: PASS.*

### Gambar 3. Terminal Victim

![CTF-03 — Terminal Victim](images/guided-ctf/03-terminal-victim.png)

*CTF-03 — Terminal Victim terhubung dan menampilkan keluaran lingkungan praktikum. Status: PASS.*

### Gambar 4. Kondisi awal course

![CTF-04 — Kondisi awal course](images/guided-ctf/04-ctf-initial-0-of-6.png)

*CTF-04 — Progres awal 0/6; objective pertama aktif dan objective berikutnya terkunci. Status: PASS.*

### Gambar 5. Validasi syarat belum terpenuhi

![CTF-05 — Validasi syarat belum terpenuhi](images/guided-ctf/05-validation-incomplete.png)

*CTF-05 — Pemeriksaan manual menampilkan notifikasi objective belum terpenuhi beserta progres aktual; progres tidak bertambah. Status: PASS.*

### Gambar 6. Host Discovery

![CTF-06 — Host Discovery](images/guided-ctf/06-objective-01-host-discovery.png)

*CTF-06 — Host Discovery selesai; progres 1/6. Status: PASS.*

### Gambar 7. Port & Service Reconnaissance

![CTF-07 — Port & Service Reconnaissance](images/guided-ctf/07-objective-02-port-service.png)

*CTF-07 — Port & Service Reconnaissance selesai; progres 2/6. Status: PASS.*

### Gambar 8. Web Reconnaissance

![CTF-08 — Web Reconnaissance](images/guided-ctf/08-objective-03-web-reconnaissance.png)

*CTF-08 — Web Reconnaissance selesai; progres 3/6. Status: PASS.*

### Gambar 9. Hidden Directory Discovery

![CTF-09 — Hidden Directory Discovery](images/guided-ctf/09-objective-04-hidden-directory.png)

*CTF-09 — Hidden Directory Discovery selesai; progres 4/6. Status: PASS.*

### Gambar 10. Vulnerability Discovery

![CTF-10 — Vulnerability Discovery](images/guided-ctf/10-objective-05-vulnerability.png)

*CTF-10 — Vulnerability Discovery selesai; progres 5/6. Status: PASS.*

### Gambar 11. Penolakan flag tidak valid

![CTF-11 — Penolakan flag tidak valid](images/guided-ctf/11-invalid-flag-rejected.png)

*CTF-11 — Flag tidak valid tidak diterima; progres tidak bertambah dari 5/6. Status: PASS.*

### Gambar 12. Exploit & Capture Flag / penyelesaian

![CTF-12 — Exploit & Capture Flag / penyelesaian](images/guided-ctf/12-course-completed-6-of-6.png)

*CTF-12 — Seluruh enam objective selesai; progres 6/6 dan Course Completed. Status: PASS.*

### Gambar 13. Persistensi hasil

![CTF-13 — Persistensi hasil](images/guided-ctf/13-history-completed.png)

*CTF-13 — Hasil penyelesaian tersimpan dan tersedia melalui History. Status: PASS.*

## 6. Referensi implementasi

- [Dokumentasi Student Pentest](../notes/04-student/03-pentest.md)
- [GuidedCtf.php — V4.3.5](https://github.com/Alief1150/imnehnet-iac/blob/76a2c7f9833b3e82110c61ebae88b79635619e5b/webportal/app/Filament/Pages/GuidedCtf.php): pemilihan sesi pengguna, polling validator, pemeriksaan manual, submitFlag dan objectiveList.
- [Commit V4.3.5 — Manual Guided CTF Validation Feedback](https://github.com/Alief1150/imnehnet-iac/commit/76a2c7f9833b3e82110c61ebae88b79635619e5b).
- [Direktori bukti pengujian](images/guided-ctf/).

## 7. Kesimpulan

Berdasarkan hasil pengujian yang dikonfirmasi pelaksana, terminal berbasis web dapat digunakan pada pasangan lingkungan praktikum, enam objective Guided CTF dapat diselesaikan secara berurutan, dan hasil penyelesaian tersimpan dalam riwayat praktikum. Validasi negatif menunjukkan bahwa persyaratan yang belum terpenuhi dan flag yang tidak valid tidak menambah progres. Pembaruan V4.3.5 memberikan umpan balik pada pemeriksaan manual berupa informasi objective aktif dan progres aktual tanpa mengubah kriteria validator. Dengan demikian, TC-05 dan TC-06 dinyatakan PASS dalam lingkup pengujian internal ini. Hasil tersebut tidak membuktikan kapasitas layanan untuk seluruh kelas atau keamanan sistem secara menyeluruh.
