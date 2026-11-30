# 04.05 — Documentation / Manual Book Webportal IMNEHNET

**PIC:** Malik · **Panel:** Student · **Basis audit:** [commit `b3370b5`](https://github.com/Alief1150/imnehnet-iac/commit/b3370b58f5cda76e6b982cc788a1cf42ef75ecdf), 23 November 2026.

**Status:** Kode implementasi terverifikasi di `main`. Bukti pengujian fungsional disajikan terpisah.

## 1. Deskripsi Pekerjaan

Documentation menyediakan panduan pengguna dan tautan Manual Book PDF secara kondisional: link unduhan ditampilkan hanya apabila file PDF fisik ada di public/downloads. Menu Documentation bukan bukti bahwa PDF telah disediakan.

## 2. Arsitektur dan Alur Pemrosesan

1. Route panel Student memanggil Page Filament dengan pembatasan akses untuk pengguna terautentikasi.
2. Class PHP memvalidasi input/kondisi akses dan menyiapkan state; handler aksi menyimpan data bila diotorisasi.
3. Blade menyusun halaman, menunjukkan pesan dan tombol sesuai kondisi, mengirim aksi Livewire jika tersedia.
4. UI harus menunjukkan keadaan sukses, gagal, dan kosong sesuai keadaan nyata, bukan placeholder.

## 3. Analisis Implementasi PHP dan Blade

Cuplikan memuat source asli dan komentar dokumentasi yang ditandai secara eksplisit, dan tautan pada setiap blok menunjuk ke baris kode asli (tanpa komentar tambahan).

### 3.1 Hak Akses Halaman Dokumentasi

<sub>Implementasi: `StudentDocumentation.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/StudentDocumentation.php#L55-L70)</sub>

Kode di bawah menangani bagian method php — canaccess(). Perhatikan argumen, validasi, pengembalian status, dan dependensi. Kode PHP menjalankan logika domain sedangkan Blade hanya menyusun tampilan serta interaksi yang disediakan.

```php
// PENJELASAN DOKUMENTASI (bukan bagian source): Memeriksa akses halaman sesuai autentikasi dan role Student.


    public static function canAccess(): bool

    {

        return \Filament\Facades\Filament::getCurrentPanel()?->getId() === 'student'

            && auth()->user()?->isActive() === true;

    }


}


```

**[Lihat source `app/Filament/Pages/StudentDocumentation.php` (L55–L70)](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/StudentDocumentation.php#L55-L70)**

### 3.2 Alamat Rute Dokumentasi Student

<sub>Implementasi: `StudentDocumentation.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/StudentDocumentation.php#L25-L48)</sub>

Kode di bawah menangani bagian method php — getslug(). Perhatikan argumen, validasi, pengembalian status, dan dependensi. Kode PHP menjalankan logika domain sedangkan Blade hanya menyusun tampilan serta interaksi yang disediakan.

```php
// PENJELASAN DOKUMENTASI (bukan bagian source): Menentukan slug/route halaman pada panel Filament.


    public static function getSlug(?Panel $panel = null): string

    {

        return 'documentation';

    }


    public static function getNavigationLabel(): string

    {

        return 'Documentation';

    }


    public function getTitle(): string

```

**[Lihat source `app/Filament/Pages/StudentDocumentation.php` (L25–L48)](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/StudentDocumentation.php#L25-L48)**

### 3.3 Lokasi File Buku Panduan

<sub>Implementasi: `student-documentation.blade.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-documentation.blade.php#L58-L79)</sub>

Kode di bawah menangani bagian blade — $manualbookpath. Perhatikan argumen, validasi, pengembalian status, dan dependensi. Kode PHP menjalankan logika domain sedangkan Blade hanya menyusun tampilan serta interaksi yang disediakan.

```blade
{{-- PENJELASAN DOKUMENTASI (bukan bagian source): Blade adalah lapisan presentasi: tampilkan state, lakukan binding event, jangan menaruh otorisasi hanya di markup. --}}
@php

    $manualBookPath = public_path('downloads/IMNEHNET-Manual-Book.pdf');

    $manualBookReady = is_file($manualBookPath);

@endphp

<div class="im-doc-manual">

    <div>

        <strong>Manual Book IMNEHNET</strong>

        <p>

            @if($manualBookReady)

                Panduan lengkap tersedia dalam format PDF.

            @else

```

**[Lihat source `resources/views/filament/pages/student-documentation.blade.php` (L58–L79)](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-documentation.blade.php#L58-L79)**

### 3.4 Pemeriksaan Ketersediaan Panduan

<sub>Implementasi: `student-documentation.blade.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-documentation.blade.php#L60-L81)</sub>

Kode di bawah menangani bagian blade — $manualbookready. Perhatikan argumen, validasi, pengembalian status, dan dependensi. Kode PHP menjalankan logika domain sedangkan Blade hanya menyusun tampilan serta interaksi yang disediakan.

```blade
{{-- PENJELASAN DOKUMENTASI (bukan bagian source): Blade adalah lapisan presentasi: tampilkan state, lakukan binding event, jangan menaruh otorisasi hanya di markup. --}}
    $manualBookPath = public_path('downloads/IMNEHNET-Manual-Book.pdf');

    $manualBookReady = is_file($manualBookPath);

@endphp

<div class="im-doc-manual">

    <div>

        <strong>Manual Book IMNEHNET</strong>

        <p>

            @if($manualBookReady)

                Panduan lengkap tersedia dalam format PDF.

            @else

                Manual Book sedang disiapkan. Download akan aktif setelah PDF tersedia.

```

**[Lihat source `resources/views/filament/pages/student-documentation.blade.php` (L60–L81)](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-documentation.blade.php#L60-L81)**

### 3.5 Tampilan File Panduan Bila Tersedia

<sub>Implementasi: `student-documentation.blade.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-documentation.blade.php#L72-L93)</sub>

Kode di bawah menangani bagian blade — @if($manualbookready). Perhatikan argumen, validasi, pengembalian status, dan dependensi. Kode PHP menjalankan logika domain sedangkan Blade hanya menyusun tampilan serta interaksi yang disediakan.

```blade
{{-- PENJELASAN DOKUMENTASI (bukan bagian source): Blade adalah lapisan presentasi: tampilkan state, lakukan binding event, jangan menaruh otorisasi hanya di markup. --}}
        <p>

            @if($manualBookReady)

                Panduan lengkap tersedia dalam format PDF.

            @else

                Manual Book sedang disiapkan. Download akan aktif setelah PDF tersedia.

            @endif

        </p>

    </div>

    @if($manualBookReady)

        <a href="{{ asset('downloads/IMNEHNET-Manual-Book.pdf') }}"

           download="IMNEHNET-Manual-Book.pdf">

```

**[Lihat source `resources/views/filament/pages/student-documentation.blade.php` (L72–L93)](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-documentation.blade.php#L72-L93)**


## Interaksi dan Alur Backend

### Pemetaan tombol, aksi, dan handler

| Kontrol | Fungsi dan logika | Source |
|---|---|---|
| **Ke Dashboard** | Anchor menuju `/student` dan tidak mengubah data | [Blade L54](https://github.com/Alief1150/imnehnet-iac/blob/b3370b58f5cda76e6b982cc788a1cf42ef75ecdf/webportal/resources/views/filament/pages/student-documentation.blade.php#L54) |
| **Download PDF** | Tautan `downloads/IMNEHNET-Manual-Book.pdf` hanya muncul bila `$manualBookReady` benar; ketika tidak siap, UI menampilkan **Segera Tersedia**, bukan tautan unduh aktif | [Blade L70–99](https://github.com/Alief1150/imnehnet-iac/blob/b3370b58f5cda76e6b982cc788a1cf42ef75ecdf/webportal/resources/views/filament/pages/student-documentation.blade.php#L70-L99) |
| **Cari bagian panduan...** | Input `type="search"` melakukan penyaringan tautan sidebar di browser melalui handler `oninput`; bukan pencarian database atau request ke API | [Blade L112–140](https://github.com/Alief1150/imnehnet-iac/blob/b3370b58f5cda76e6b982cc788a1cf42ef75ecdf/webportal/resources/views/filament/pages/student-documentation.blade.php#L112-L140) |
| **Mengenal IMNEHNET / Membuat Lab / Mengakses Containers / Pentest & Submit Flag / Mengelola Sesi Lab / Troubleshooting** | Tautan menuju anchor seksi dalam halaman dokumentasi yang sama, bukan menjalankan lifecycle lab | [Blade L148–164](https://github.com/Alief1150/imnehnet-iac/blob/b3370b58f5cda76e6b982cc788a1cf42ef75ecdf/webportal/resources/views/filament/pages/student-documentation.blade.php#L148-L164) |
| **Ketentuan Penggunaan** dan **Selanjutnya: Ketentuan Penggunaan** | Navigasi ke `/student/documentation/terms` | [Blade L166–205](https://github.com/Alief1150/imnehnet-iac/blob/b3370b58f5cda76e6b982cc788a1cf42ef75ecdf/webportal/resources/views/filament/pages/student-documentation.blade.php#L166-L205) |
| **DI HALAMAN INI** | Daftar *table of contents* dengan anchor lokal seperti `#about`, `#first`, `#containers`; tanpa operasi backend | [Blade L206](https://github.com/Alief1150/imnehnet-iac/blob/b3370b58f5cda76e6b982cc788a1cf42ef75ecdf/webportal/resources/views/filament/pages/student-documentation.blade.php#L206) |


**Uji:** cek ketersediaan berkas PDF dan dua state unduhan; uji search dengan kata yang ada/tidak ada; cek setiap anchor dan tautan Terms, termasuk kondisi mobile. Ini merupakan verifikasi fungsi navigasi dan aset, bukan pengujian mutasi database.

## 4. Matriks Pengujian

### Tujuan dan Metode Pengujian

Pengujian bertujuan memverifikasi kesesuaian route, class PHP, antarmuka Blade, dan interaksi/handler yang dapat diperiksa di source modul. Lingkungan pengujian: server **IAAS-MGMT**, proyek `/home/iaas/projects/webportal-iaas`, **23 November 2026**. Metode: skrip PHP CLI Laravel **read-only** tanpa mutasi database atau infrastruktur.

### Tabel Hasil Pengujian

| ID | Skenario pemeriksaan | Kriteria keberhasilan | Hasil aktual dari terminal | Status |
|---|---|---|---|---|
| ST-DOC-01 | Route dokumentasi | Halaman Student tersedia | GET `/student/documentation` ditemukan | PASS |
| ST-DOC-02 | Class dan Blade | Implementasi PHP/Blade tersedia | `StudentDocumentation` dan view ditemukan | PASS |
| ST-DOC-03 | Kontrol akses | Method akses didefinisikan | `canAccess()` ditemukan | PASS |
| ST-DOC-04 | Ketersediaan manual | State file manual dirujuk Blade | Referensi `manualBookReady` terdeteksi | PASS |

### Bukti dan Analisis

**Rekap Student:** 82 pemeriksaan PASS pada skrip awal; 1 FAIL disebabkan asumsi URL Pentest yang salah dan telah diperbaiki dengan pemeriksaan ulang route `/student/guided-ctf` (PASS). Keenam modul lolos verifikasi implementasi.

**Bukti terminal:** [Ringkasan transkrip hasil pengujian IAAS-MGMT](../evidence/2026-11-23-iaas-mgmt-verification.md). Cuplikan bukti berasal dari output yang diserahkan operator dan dikaitkan dengan source modul pada bagian implementasi dokumen ini.

**Analisis:** pada skenario yang diuji, route, class, method dan/atau hubungan binding yang relevan berhasil ditemukan. Status **PASS** pada tabel menyatakan *verifikasi implementasi*, bukan kepastian setiap operasi tombol berhasil dieksekusi secara runtime.

### Batasan Pengujian

Pengujian belum mengeksekusi klik browser, pembuatan/penghentian lab, Submit Flag, penyimpanan profil maupun perubahan password, dan belum membuktikan pembatasan akses lintas akun melalui sesi nyata. Hasil operasi tersebut harus dicatat melalui skenario end-to-end tersendiri. Untuk laporan akhir, tambahkan screenshot terminal asli yang telah disensor jika disyaratkan dosen.


## 5. Screenshot

Upload ke [`images/04-student/05-documentation/`](../../images/04-student/05-documentation/).

![Gambar 1 — Documentation / Manual Book](../../images/04-student/05-documentation/01-documentation-overview.png)

![Gambar 2 — Documentation / Manual Book](../../images/04-student/05-documentation/02-documentation-main.png)

![Gambar 3 — Documentation / Manual Book](../../images/04-student/05-documentation/03-documentation-interaction.png)

![Gambar 4 — Documentation / Manual Book](../../images/04-student/05-documentation/04-documentation-result.png)

## 6. Kesimpulan

Modul ini telah dikaitkan dengan implementasi PHP/Blade pada commit final. Penilaian keberhasilan sistem dilengkapi dengan tangkapan layar dan bukti pengujian nyata.

## Referensi Source

- [PHP](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/StudentDocumentation.php)
- [Blade](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-documentation.blade.php)


---

## Audit kelengkapan UI & katalog screenshot — 30 November 2026

> Addendum ini melengkapi audit sebelumnya dengan pembacaan source GitHub `main`. Nama PNG adalah target unggahan, bukan klaim file sudah ada. Patch server yang belum di-commit tidak diperlakukan sebagai source repository.

### Komponen halaman, data dan handler

Dokumentasi Student memuat panduan mulai lab, pengenalan Attacker/Victim, pentest dan pengiriman flag, lifecycle sesi serta troubleshooting; tombol pencarian/navigasi berasal dari Blade.

**Rujukan implementasi:**

- [`app/Filament/Pages/StudentDocumentation.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/StudentDocumentation.php)
- [`resources/views/filament/pages/student-documentation.blade.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-documentation.blade.php)
- [`app/Filament/Pages/StudentDocumentationTerms.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/StudentDocumentationTerms.php)
- [`resources/views/filament/pages/student-documentation-terms.blade.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-documentation-terms.blade.php)

### Screenshot lengkap dan path unggah

Unggah ke `jobdesc/Portal-Developer/images/04-student/05-documentation/`:

**1. Halaman Documentation** — `01-documentation-overview.png`

![Halaman Documentation](../../images/04-student/05-documentation/01-documentation-overview.png)

**2. Panduan penggunaan lab** — `02-documentation-main.png`

![Panduan penggunaan lab](../../images/04-student/05-documentation/02-documentation-main.png)

**3. Navigasi dan pencarian** — `03-documentation-interaction.png`

![Navigasi dan pencarian](../../images/04-student/05-documentation/03-documentation-interaction.png)

**4. Materi dokumentasi** — `04-documentation-result.png`

![Materi dokumentasi](../../images/04-student/05-documentation/04-documentation-result.png)

**5. Mulai lab pertama Anda** — `05-documentation-first-lab.png`

![Mulai lab pertama Anda](../../images/04-student/05-documentation/05-documentation-first-lab.png)

**6. Kenali containers Anda** — `06-documentation-containers.png`

![Kenali containers Anda](../../images/04-student/05-documentation/06-documentation-containers.png)

**7. Pentest dan Submit Flag** — `07-documentation-pentest-flag.png`

![Pentest dan Submit Flag](../../images/04-student/05-documentation/07-documentation-pentest-flag.png)

**8. Kelola sesi lab** — `08-documentation-session-lifecycle.png`

![Kelola sesi lab](../../images/04-student/05-documentation/08-documentation-session-lifecycle.png)

**9. Troubleshooting** — `09-documentation-troubleshooting.png`

![Troubleshooting](../../images/04-student/05-documentation/09-documentation-troubleshooting.png)

**Batasan:** semua screenshot harus sesuai halaman aktual dan menyensor token, IP privat, email pribadi, flag CTF, data akun, serta kredensial. Kehadiran method PHP tidak sama dengan lolos pengujian end-to-end.


---

## Lampiran teknis: penelusuran kode asli lengkap (30 November 2026)

**Cakupan:** code walkthrough ini berdasarkan file aktual pada GitHub `main`. Cuplikan adalah potongan autentik dari source, bukan contoh rekaan atau keseluruhan file. Setiap potongan langsung diikuti tautan **kode asli lengkap** beserta line awal. Untuk perubahan terbaru yang baru dipasang lokal di server IAAS-MGMT, cek kesesuaian source sebelum mengklaim deploy/commit.

### 1. Panduan Penggunaan Lab Student

<sub>Komponen Blade: `Panduan Penggunaan Lab` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-documentation.blade.php)</sub>

Panduan Penggunaan Lab adalah halaman pembelajaran, bukan pemicu langsung provisioning.

**Cuplikan kode asli:**

```blade
<b>MULAI DI SINI</b>

<a href="{{ url('/student/documentation') }}">Panduan Penggunaan Lab</a>

<a href="{{ url('/student/documentation') }}#about">Mengenal IMNEHNET</a>

<b>PANDUAN LAB</b>
```

**[Buka file kode asli lengkap pada baris terkait](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-documentation.blade.php#L148)**. Untuk validasi dan alur yang berlanjut, baca kode di bawah baris tersebut sampai selesai.

### 2. Langkah Create Lab Pertama

<sub>Komponen Blade: `Mulai lab pertama Anda` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-documentation.blade.php)</sub>

Materi Mulai Lab menjelaskan penggunaan Start Lab; metode backend sebenarnya berada pada MyLabs::startLab().

**Cuplikan kode asli:**

```blade
<div class="imd-note" id="about"><strong>Sebelum memulai</strong><div>Masuk ke akun Anda dan gunakan koneksi internet yang stabil. Lakukan pengujian hanya pada target lab yang disediakan.</div></div>

<section id="first"><h2>Mulai lab pertama Anda</h2>

<ol>

<li><strong>Pilih course di My Labs.</strong><p>Buka My Labs dan pilih course yang tersedia.</p></li>
```

**[Buka file kode asli lengkap pada baris terkait](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-documentation.blade.php#L180)**. Untuk validasi dan alur yang berlanjut, baca kode di bawah baris tersebut sampai selesai.

### 3. Mengenal Container Attacker dan Victim

<sub>Komponen Blade: `Kenali containers Anda` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-documentation.blade.php)</sub>

Bagian containers menjelaskan peran Attacker/Victim; implementasi harus dikonfirmasi dengan LabSession dan environment model.

**Cuplikan kode asli:**

```blade
</ol></section>

<section id="containers"><h2>Kenali containers Anda</h2><p>Satu lab menggunakan container dengan peran berbeda. Selalu gunakan alamat target dari sesi lab aktif.</p>

<div class="imd-cards"><div><strong>LAB-ATK · Attacker</strong><p>Lingkungan untuk menjalankan pengujian.</p></div><div><strong>LAB-ENV · Victim</strong><p>Target latihan yang boleh diuji sesuai course.</p></div></div></section>

<section id="pentest"><h2>Selesaikan Pentest & kirim flag</h2><p>Kerjakan objective secara berurutan. Gunakan format jawaban sesuai instruksi. Jika jawaban ditolak, periksa kapitalisasi, spasi, dan karakter khusus.</p></section>
```

**[Buka file kode asli lengkap pada baris terkait](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-documentation.blade.php#L194)**. Untuk validasi dan alur yang berlanjut, baca kode di bawah baris tersebut sampai selesai.

### 4. Pentest, Objective dan Submit Flag

<sub>Komponen Blade: `Selesaikan Pentest` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-documentation.blade.php)</sub>

Materi Pentest dan Submit Flag adalah panduan; validasi benar-benar dilakukan server-side oleh GuidedCtf dan LabSessionManager.

**Cuplikan kode asli:**

```blade
<div class="imd-cards"><div><strong>LAB-ATK · Attacker</strong><p>Lingkungan untuk menjalankan pengujian.</p></div><div><strong>LAB-ENV · Victim</strong><p>Target latihan yang boleh diuji sesuai course.</p></div></div></section>

<section id="pentest"><h2>Selesaikan Pentest & kirim flag</h2><p>Kerjakan objective secara berurutan. Gunakan format jawaban sesuai instruksi. Jika jawaban ditolak, periksa kapitalisasi, spasi, dan karakter khusus.</p></section>

<section id="session"><h2>Kelola sesi lab dengan aman</h2><p><strong>Stop:</strong> hentikan lab yang sedang berjalan. <strong>Reset:</strong> ulangi environment sesuai ketentuan. <strong>Hapus Lab:</strong> menghapus sesi dan data terkait; simpan catatan penting terlebih dahulu.</p></section>

<section id="troubleshooting"><h2>Troubleshooting</h2><p>Jika kuota penuh, periksa sesi aktif di My Labs. Jika terminal tidak terhubung, pastikan lab Running lalu coba kembali. Jika pembuatan lab gagal, catat Lab ID dan pesan error untuk pengelola.</p></section>
```

**[Buka file kode asli lengkap pada baris terkait](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-documentation.blade.php#L198)**. Untuk validasi dan alur yang berlanjut, baca kode di bawah baris tersebut sampai selesai.

### 5. Penyelesaian Masalah Umum

<sub>Komponen Blade: `Troubleshooting` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-documentation.blade.php)</sub>

Troubleshooting menampilkan langkah pengguna ketika state provisioning atau terminal bermasalah; ini tidak menggantikan log backend.

**Cuplikan kode asli:**

```blade
<b>BANTUAN & KEBIJAKAN</b>

<a href="{{ url('/student/documentation') }}#troubleshooting">Troubleshooting</a>

<a href="{{ url('/student/documentation/terms') }}">Ketentuan Penggunaan</a>

</aside>
```

**[Buka file kode asli lengkap pada baris terkait](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-documentation.blade.php#L164)**. Untuk validasi dan alur yang berlanjut, baca kode di bawah baris tersebut sampai selesai.

### Peta data, state dan efek tindakan

- **Identitas:** data yang diambil atau diubah harus terikat pada user/sesi yang telah diautentikasi; UI tidak boleh mengandalkan ID dari browser tanpa validasi.
- **State UI:** tombol, filter, modal, badge, tab, dan spinner berasal dari kombinasi state Livewire/Blade dan status model. Status di UI tidak selalu identik dengan hasil akhir job asinkron.
- **Backend:** perubahan nyata terjadi pada service, model, job/queue atau provider setelah pemeriksaan izin dan precondition. Jangan menyimpulkan PASS tanpa hasil operasi nyata.
- **Error handling:** catatan kegagalan, terminal yang tidak siap, data kosong serta state stale wajib dijelaskan apa adanya, tidak disamarkan sebagai sukses.

### Seluruh kode asli — buka file lengkap di GitHub

- **[File utama: `webportal/resources/views/filament/pages/student-documentation.blade.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-documentation.blade.php)**
- **[Buka kode asli lengkap: `webportal/app/Filament/Pages/StudentDocumentation.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/StudentDocumentation.php)**
- **[Buka kode asli lengkap: `webportal/app/Filament/Pages/MyLabs.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php)**
- **[Buka kode asli lengkap: `webportal/app/Filament/Pages/GuidedCtf.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/GuidedCtf.php)**

