# 04.04 — History Webportal IMNEHNET

**PIC:** Malik · **Acuan:** commit [`b3370b5`](https://github.com/Alief1150/imnehnet-iac/commit/b3370b58f5cda76e6b982cc788a1cf42ef75ecdf), 23 November 2026 · **Status:** implementasi tersedia pada source final; bukti uji harus terlampir secara terpisah.

## 1. Tujuan

History menampilkan histori sesi laboratorium berdasarkan kepemilikan akun dan filter status yang diterima. Data harus terbatasi per pengguna dan status diambil dari database; beberapa nilai fallback pada template tidak boleh diklaim sebagai data nyata.

## 2. Mekanisme Kerja

1. Filament mengarahkan pengguna ke Page PHP melalui panel Student; akses mengikuti metode `canAccess()` dan konfigurasi panel.
2. Backend memeriksa user/session, menerapkan aturan domain, lalu menyiapkan data atau memproses aksi.
3. View Blade merender state yang disuplai dari PHP, menyediakan navigasi, filter atau kontrol.
4. Error/empty state harus ditampilkan sesuai data yang tersedia; jangan menyamakan placeholder dengan hasil produksi.

## 3. Cuplikan Kode, Variabel dan Logika

Baris source pada cuplikan berasal dari file yang di-commit; komentar bertanda PENJELASAN DOKUMENTASI adalah anotasi tambahan. Penjelasan diberikan di luar cuplikan, sedangkan tautan tepat di bawahnya menunjuk ke baris source.

### 3.1 Otorisasi Akses History Student

<sub>Implementasi: `StudentHistory.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/StudentHistory.php#L55-L70)</sub>

Fungsi `canAccess` dipanggil dalam konteks page Filament. Pemeriksaan akses, data, dan efek samping dilakukan melalui kode backend, bukan sekadar tampilan.

```php
// PENJELASAN DOKUMENTASI (bukan bagian source): Memeriksa akses halaman sesuai autentikasi dan role Student.


    public static function canAccess(): bool

    {

        return \Filament\Facades\Filament::getCurrentPanel()?->getId() === 'student'

            && auth()->user()?->isActive() === true;

    }


}


```

**[Buka kode asli `app/Filament/Pages/StudentHistory.php` — baris 55–70](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/StudentHistory.php#L55-L70)**

### 3.2 Rute Halaman Lab History

<sub>Implementasi: `StudentHistory.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/StudentHistory.php#L25-L45)</sub>

Fungsi `getSlug` dipanggil dalam konteks page Filament. Pemeriksaan akses, data, dan efek samping dilakukan melalui kode backend, bukan sekadar tampilan.

```php
// PENJELASAN DOKUMENTASI (bukan bagian source): Menentukan slug/route halaman pada panel Filament.


    public static function getSlug(?Panel $panel = null): string

    {

        return 'history';

    }


    public static function getNavigationLabel(): string

    {

        return 'History';

    }


```

**[Buka kode asli `app/Filament/Pages/StudentHistory.php` — baris 25–45](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/StudentHistory.php#L25-L45)**

### 3.3 Filter Status dan Permintaan Pengguna

<sub>Implementasi: `student-history.blade.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-history.blade.php#L56-L75)</sub>

Blade mengimplementasikan bagian antarmuka `$filter = request()`; interaksi dinamis dikaitkan dengan action PHP atau state hasil query.

```blade
{{-- PENJELASAN DOKUMENTASI (bukan bagian source): Blade adalah lapisan presentasi: tampilkan state, lakukan binding event, jangan menaruh otorisasi hanya di markup. --}}
    $user = auth()->user();

    $filter = request()->query('status', 'all');

    $allowed = ['all','completed','running','stopped','failed'];

    if (!in_array($filter, $allowed, true)) $filter = 'all';


    $rows = collect();

    $error = null;


    try {

        $model = new \App\Models\LabSession;

```

**[Buka kode asli `resources/views/filament/pages/student-history.blade.php` — baris 56–75](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-history.blade.php#L56-L75)**

### 3.4 Membaca Data LabSession Milik Student

<sub>Implementasi: `student-history.blade.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-history.blade.php#L72-L91)</sub>

Blade mengimplementasikan bagian antarmuka `LabSession`; interaksi dinamis dikaitkan dengan action PHP atau state hasil query.

```blade
{{-- PENJELASAN DOKUMENTASI (bukan bagian source): Blade adalah lapisan presentasi: tampilkan state, lakukan binding event, jangan menaruh otorisasi hanya di markup. --}}
    try {

        $model = new \App\Models\LabSession;

        $table = $model->getTable();

        $schema = \Illuminate\Support\Facades\Schema::connection(

            $model->getConnectionName()

        );


        $owner = collect(['user_id','owner_id','student_id'])

            ->first(fn($c) => $schema->hasColumn($table, $c));


```

**[Buka kode asli `resources/views/filament/pages/student-history.blade.php` — baris 72–91](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-history.blade.php#L72-L91)**

### 3.5 Menyusun Daftar dan Durasi Sesi

<sub>Implementasi: `student-history.blade.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-history.blade.php#L64-L83)</sub>

Blade mengimplementasikan bagian antarmuka `$rows = collect`; interaksi dinamis dikaitkan dengan action PHP atau state hasil query.

```blade
{{-- PENJELASAN DOKUMENTASI (bukan bagian source): Blade adalah lapisan presentasi: tampilkan state, lakukan binding event, jangan menaruh otorisasi hanya di markup. --}}


    $rows = collect();

    $error = null;


    try {

        $model = new \App\Models\LabSession;

        $table = $model->getTable();

        $schema = \Illuminate\Support\Facades\Schema::connection(

            $model->getConnectionName()

        );

```

**[Buka kode asli `resources/views/filament/pages/student-history.blade.php` — baris 64–83](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-history.blade.php#L64-L83)**


## Interaksi dan Alur Backend

### Pemetaan tombol, aksi, dan handler

| Kontrol | Logika saat digunakan | Bukti source |
|---|---|---|
| Filter **All Status / Completed / In Progress / Stopped / Failed** | `<select name="status">` mengirim form GET otomatis dengan `onchange="this.form.submit()"`; filter dibaca dari query string `status`. Nilai di luar *allowlist* `all, completed, running, stopped, failed` dikembalikan ke `all` | [Blade L55–70](https://github.com/Alief1150/imnehnet-iac/blob/b3370b58f5cda76e6b982cc788a1cf42ef75ecdf/webportal/resources/views/filament/pages/student-history.blade.php#L55-L70), [L260–286](https://github.com/Alief1150/imnehnet-iac/blob/b3370b58f5cda76e6b982cc788a1cf42ef75ecdf/webportal/resources/views/filament/pages/student-history.blade.php#L260-L286) |
| Nomor halaman **1, 2, ...** | Menghasilkan URL melalui `request()->fullUrlWithQuery(['page'=>$i])`, mempertahankan filter yang ada | [Blade L406–425](https://github.com/Alief1150/imnehnet-iac/blob/b3370b58f5cda76e6b982cc788a1cf42ef75ecdf/webportal/resources/views/filament/pages/student-history.blade.php#L406-L425) |
| Panah **‹ / ›** | Maju/mundur satu halaman; tidak ditampilkan di batas pertama/terakhir | [Blade L404–426](https://github.com/Alief1150/imnehnet-iac/blob/b3370b58f5cda76e6b982cc788a1cf42ef75ecdf/webportal/resources/views/filament/pages/student-history.blade.php#L404-L426) |
| Bottom navigation | Navigasi ke halaman Student lain lewat `StudentNavigation`, bukan perubahan database | [Blade L812–820](https://github.com/Alief1150/imnehnet-iac/blob/b3370b58f5cda76e6b982cc788a1cf42ef75ecdf/webportal/resources/views/filament/pages/student-history.blade.php#L812-L820) |

**Keamanan dan data:** Query riwayat dibatasi pada kepemilikan user terautentikasi, dengan pengecekan nama kolom ownership pada schema. Kontrol filter/paginasi ini merupakan request GET dan bukan `wire:click`; jangan menjelaskannya sebagai perubahan state melalui Livewire.


**Matriks uji:** verifikasi lima opsi filter; input `?status=invalid`; paginasi dengan filter tetap aktif; akun tanpa histori; akun lain tidak boleh melihat riwayat pengguna pertama. Catat setiap hasil aktual, tanggal, screenshot, dan status PASS/FAIL secara terpisah.

## 4. Pengujian dan Bukti

### Tujuan dan Metode Pengujian

Pengujian bertujuan memverifikasi kesesuaian route, class PHP, antarmuka Blade, dan interaksi/handler yang dapat diperiksa di source modul. Lingkungan pengujian: server **IAAS-MGMT**, proyek `/home/iaas/projects/webportal-iaas`, **23 November 2026**. Metode: skrip PHP CLI Laravel **read-only** tanpa mutasi database atau infrastruktur.

### Tabel Hasil Pengujian

| ID | Skenario pemeriksaan | Kriteria keberhasilan | Hasil aktual dari terminal | Status |
|---|---|---|---|---|
| ST-HIS-01 | Route History | Halaman terdaftar | GET `/student/history` terdeteksi | PASS |
| ST-HIS-02 | Class dan Blade | File implementasi tersedia | `StudentHistory` dan Blade tersedia | PASS |
| ST-HIS-03 | Kontrol akses | Method akses ada | `canAccess()` ditemukan | PASS |
| ST-HIS-04 | Filter status | Referensi filter pada view tersedia | String `status` ditemukan pada source Blade | PASS |
| ST-HIS-05 | Pagination | Referensi page pada view tersedia | String `page` ditemukan pada source Blade | PASS |

### Bukti dan Analisis

**Rekap Student:** 82 pemeriksaan PASS pada skrip awal; 1 FAIL disebabkan asumsi URL Pentest yang salah dan telah diperbaiki dengan pemeriksaan ulang route `/student/guided-ctf` (PASS). Keenam modul lolos verifikasi implementasi.

**Bukti terminal:** [Ringkasan transkrip hasil pengujian IAAS-MGMT](../evidence/2026-11-23-iaas-mgmt-verification.md). Cuplikan bukti berasal dari output yang diserahkan operator dan dikaitkan dengan source modul pada bagian implementasi dokumen ini.

**Analisis:** pada skenario yang diuji, route, class, method dan/atau hubungan binding yang relevan berhasil ditemukan. Status **PASS** pada tabel menyatakan *verifikasi implementasi*, bukan kepastian setiap operasi tombol berhasil dieksekusi secara runtime.

### Batasan Pengujian

Pengujian belum mengeksekusi klik browser, pembuatan/penghentian lab, Submit Flag, penyimpanan profil maupun perubahan password, dan belum membuktikan pembatasan akses lintas akun melalui sesi nyata. Hasil operasi tersebut harus dicatat melalui skenario end-to-end tersendiri. Untuk laporan akhir, tambahkan screenshot terminal asli yang telah disensor jika disyaratkan dosen.


## 5. Screenshot

Simpan di [`images/04-student/04-history`](../../images/04-student/04-history/). Nama file yang disarankan:

![Gambar 1 — History](../../images/04-student/04-history/01-history-overview.png)

![Gambar 2 — History](../../images/04-student/04-history/02-history-status.png)

![Gambar 3 — History](../../images/04-student/04-history/03-history-details.png)

![Gambar 4 — History](../../images/04-student/04-history/04-history-action.png)

## 6. Kesimpulan

Dokumentasi dibuat dari implementasi PHP/Blade final, termasuk alur data, pengamanan per pengguna, dan aksi yang relevan. Verifikasi implementasi di IAAS-MGMT sudah dicatat PASS; pengujian fungsi end-to-end tetap memiliki cakupan bukti tersendiri.

## Referensi

- [PHP](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/StudentHistory.php)
- [Blade](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-history.blade.php)


---

## Audit kelengkapan UI & katalog screenshot — 30 November 2026

> Addendum ini melengkapi audit sebelumnya dengan pembacaan source GitHub `main`. Nama PNG adalah target unggahan, bukan klaim file sudah ada. Patch server yang belum di-commit tidak diperlakukan sebagai source repository.

### Komponen halaman, data dan handler

Halaman Student History menyajikan riwayat lab dengan filter status. Jangan mengklaim tombol hapus/export apabila tidak terlihat dalam UI.

**Rujukan implementasi:**

- [`app/Filament/Pages/StudentHistory.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/StudentHistory.php)
- [`resources/views/filament/pages/student-history.blade.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-history.blade.php)

### Screenshot lengkap dan path unggah

Unggah ke `jobdesc/Portal-Developer/images/04-student/04-history/`:

**1. Lab History** — `01-history-overview.png`

![Lab History](../../images/04-student/04-history/01-history-overview.png)

**2. Status sesi** — `02-history-status.png`

![Status sesi](../../images/04-student/04-history/02-history-status.png)

**3. Detail riwayat** — `03-history-details.png`

![Detail riwayat](../../images/04-student/04-history/03-history-details.png)

**4. Aksi history jika tersedia** — `04-history-action.png`

![Aksi history jika tersedia](../../images/04-student/04-history/04-history-action.png)

**5. Filter status** — `05-history-status-filter.png`

![Filter status](../../images/04-student/04-history/05-history-status-filter.png)

**6. Daftar sesi historis** — `06-history-records.png`

![Daftar sesi historis](../../images/04-student/04-history/06-history-records.png)

**Batasan:** semua screenshot harus sesuai halaman aktual dan menyensor token, IP privat, email pribadi, flag CTF, data akun, serta kredensial. Kehadiran method PHP tidak sama dengan lolos pengujian end-to-end.


---

## Lampiran teknis: penelusuran kode asli lengkap (30 November 2026)

**Cakupan:** code walkthrough ini berdasarkan file aktual pada GitHub `main`. Cuplikan adalah potongan autentik dari source, bukan contoh rekaan atau keseluruhan file. Setiap potongan langsung diikuti tautan **kode asli lengkap** beserta line awal. Untuk perubahan terbaru yang baru dipasang lokal di server IAAS-MGMT, cek kesesuaian source sebelum mengklaim deploy/commit.

### 1. Riwayat Sesi Lab Mahasiswa

<sub>Komponen Blade: `Lab History` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-history.blade.php)</sub>

Judul Lab History merupakan titik entry antarmuka riwayat; list yang terlihat berasal dari data sesi milik user.

**Cuplikan kode asli:**

```blade
            <span class="imh-kicker">STUDENT / LAB HISTORY</span>

            <h1>Lab History</h1>

            <p>Riwayat lab dan status penyelesaian Anda.</p>

        </div>
```

**[Buka file kode asli lengkap pada baris terkait](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-history.blade.php#L254)**. Untuk validasi dan alur yang berlanjut, baca kode di bawah baris tersebut sampai selesai.

### 2. Filter Status Sesi Historis

<sub>Komponen Blade: `Filter status` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-history.blade.php)</sub>

Filter status menentukan subset histori yang ditampilkan. Pastikan state dan query/filter sinkron agar filter tidak hanya mengganti label.

**Cuplikan kode asli:**

```blade
            </svg>

            <select name="status" aria-label="Filter status"

                    onchange="this.form.submit()">

                <option value="all" @selected($filter==='all')>All Status</option>
```

**[Buka file kode asli lengkap pada baris terkait](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-history.blade.php#L270)**. Untuk validasi dan alur yang berlanjut, baca kode di bawah baris tersebut sampai selesai.

### 3. Badge dan Label Status History

<sub>Komponen Blade: `$state = function` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-history.blade.php)</sub>

Closure `$state` memformat status sesi untuk badge/label; itu logika presentasi dan tidak melakukan perubahan status di database.

**Cuplikan kode asli:**

```blade


    $state = function($s) {

        $rawStatus = $s->status ?? null;

        $statusValue = $rawStatus instanceof \BackedEnum
```

**[Buka file kode asli lengkap pada baris terkait](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-history.blade.php#L140)**. Untuk validasi dan alur yang berlanjut, baca kode di bawah baris tersebut sampai selesai.

### 4. Perhitungan Durasi Sesi Lab

<sub>Komponen Blade: `$duration = function` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-history.blade.php)</sub>

Closure `$duration` memformat durasi sesi; perhitungan tampilan berbeda dari penyimpanan timestamp asli.

**Cuplikan kode asli:**

```blade


    $duration = function($s) {

        try {

            $seconds = $s->durationSeconds();
```

**[Buka file kode asli lengkap pada baris terkait](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-history.blade.php#L210)**. Untuk validasi dan alur yang berlanjut, baca kode di bawah baris tersebut sampai selesai.

### Peta data, state dan efek tindakan

- **Identitas:** data yang diambil atau diubah harus terikat pada user/sesi yang telah diautentikasi; UI tidak boleh mengandalkan ID dari browser tanpa validasi.
- **State UI:** tombol, filter, modal, badge, tab, dan spinner berasal dari kombinasi state Livewire/Blade dan status model. Status di UI tidak selalu identik dengan hasil akhir job asinkron.
- **Backend:** perubahan nyata terjadi pada service, model, job/queue atau provider setelah pemeriksaan izin dan precondition. Jangan menyimpulkan PASS tanpa hasil operasi nyata.
- **Error handling:** catatan kegagalan, terminal yang tidak siap, data kosong serta state stale wajib dijelaskan apa adanya, tidak disamarkan sebagai sukses.

### Seluruh kode asli — buka file lengkap di GitHub

- **[File utama: `webportal/resources/views/filament/pages/student-history.blade.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-history.blade.php)**
- **[Buka kode asli lengkap: `webportal/app/Filament/Pages/StudentHistory.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/StudentHistory.php)**
- **[Buka kode asli lengkap: `webportal/app/Models/LabSession.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Models/LabSession.php)**

