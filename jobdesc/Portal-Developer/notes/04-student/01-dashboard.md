# 04.01 — Dashboard Student Webportal IMNEHNET

**Proyek:** IMNEHNET · **PIC:** Malik · **Panel:** Student · **Acuan:** commit [`b3370b5`](https://github.com/Alief1150/imnehnet-iac/commit/b3370b58f5cda76e6b982cc788a1cf42ef75ecdf), 23 November 2026.

**Status:** Source final tersedia dan telah diaudit. Pengujian individual dicatat sesuai bukti, bukan diasumsikan PASS otomatis.

## 1. Tujuan dan Cakupan

Dashboard Student menyajikan data ringkasan mahasiswa melalui StudentDashboard::dashboardData, sementara Blade menyusun tampilan dan partial shell. KPI harus dibaca dari hasil query sesuai akun aktif.

## 2. Arsitektur dan Alur

1. Student mengakses halaman di panel Filament yang sesuai; pemeriksaan role dilakukan oleh class PHP/panel.
2. Page PHP menyediakan query, lifecycle, dan aksi Livewire sesuai sumber data.
3. Blade mengikat state dan interaksi pengguna; komponen yang memerlukan update ditampilkan ulang sesuai mekanisme Livewire.
4. Service/queue melaksanakan operasi backend yang memerlukan pemrosesan asinkron (bila digunakan oleh handler).

## 3. Pembahasan Fitur dan Implementasi Backend/Frontend

Komentar penjelas berada di luar cuplikan agar baris kode tetap persis sama dengan source yang di-commit.

### 3.1 Statistik Lab dan Aktivitas Student

<sub>Implementasi: `StudentDashboard.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/StudentDashboard.php#L49-L67)</sub>

Method `dashboardData()` perlu dibaca bersama validasi, state, dan pemanggilan service setelah cuplikan; perhatikan parameter, guard, serta pemutakhiran state.

```php
// PENJELASAN DOKUMENTASI (bukan bagian source): Mengambil data ringkasan untuk Dashboard Student; output dikonsumsi oleh tampilan.
    public function dashboardData(): array
    {
        $uid = auth()->id();
        $days = collect(range(6, 0))->map(fn ($i) => now()->startOfDay()->subDays($i));
        $empty = [
            'total' => 0, 'active' => 0, 'completed' => 0, 'objectives' => 0,
            'hours' => 0, 'activity' => array_fill(0, 7, 0),
            'usage' => array_fill(0, 7, 0), 'history' => collect(),
            'days' => $days->map(fn ($day) => $day->format('D'))->all(),
            'course_name' => 'Web Server Breach',
        ];
        if (! $uid) {
            return $empty;
        }

        $sessions = LabSession::query()->where('user_id', $uid)
            ->with('course')->orderByDesc('id')->get();
```

**[Buka kode asli: `app/Filament/Pages/StudentDashboard.php` baris 49–67](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/StudentDashboard.php#L49-L67)**

### 3.2 Pembatasan Akses Dashboard Student

<sub>Implementasi: `StudentDashboard.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/StudentDashboard.php#L169-L183)</sub>

Method `canAccess()` perlu dibaca bersama validasi, state, dan pemanggilan service setelah cuplikan; perhatikan parameter, guard, serta pemutakhiran state.

```php
// PENJELASAN DOKUMENTASI (bukan bagian source): Memeriksa akses halaman sesuai autentikasi dan role Student.


    public static function canAccess(): bool

    {

        return \Filament\Facades\Filament::getCurrentPanel()?->getId() === 'student'

            && auth()->user()?->isActive() === true;

    }


}

```

**[Buka kode asli: `app/Filament/Pages/StudentDashboard.php` baris 169–183](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/StudentDashboard.php#L169-L183)**

### 3.3 Grafik dan Ringkasan Pemakaian Lab

<sub>Implementasi: `student-dashboard.blade.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-dashboard.blade.php#L46-L65)</sub>

Blade menggunakan ekspresi PHP/komponen dan atribut Livewire untuk merender data. Elemen markup hanya tampilan; operasi sesungguhnya berada di method PHP yang dipanggil.

```blade
{{-- PENJELASAN DOKUMENTASI (bukan bagian source): Blade adalah lapisan presentasi: tampilkan state, lakukan binding event, jangan menaruh otorisasi hanya di markup. --}}
<div id="im-v4" class="im-v4" data-theme="dark" data-im-v4-root wire:ignore.self>
    <div class="im-v4-ambient" aria-hidden="true"></div>
    @include('filament.pages.partials.student-shell-sidebar')
    <div class="im-v4-workspace">
        @include('filament.pages.partials.student-shell-header')
        <main class="im-v4-content" id="im-v4-main">
            <section class="im-v4-welcome"><span class="im-v4-welcome-icon">{!! $svg('sun') !!}</span><div><h1>Welcome back, {{ $user?->name ?? 'Student' }}!</h1><p>Continue your cybersecurity learning journey.</p></div></section>
            <section class="im-v4-stats" aria-label="Your lab statistics">
                <article class="card im-v4-stat"><span class="im-v4-stat-icon teal">{!! $svg('server') !!}</span><p>Total Labs</p><strong>{{ $d['total'] }}</strong><small>Aktif &amp; sudah dihapus</small></article>
                <article class="card im-v4-stat"><span class="im-v4-stat-icon blue">{!! $svg('activity') !!}</span><p>Active Lab</p><strong>{{ $d['active'] }}</strong><small>{{ $d['active'] > 0 ? 'Running / Ready' : 'No active labs' }}</small></article>
                <article class="card im-v4-stat"><span class="im-v4-stat-icon violet">{!! $svg('circle-check') !!}</span><p>CTF Progress</p><strong>{{ $completed }} / {{ $objectives }}</strong><small>{{ $d['course_name'] }} · latest attempt</small></article>
                <article class="card im-v4-stat"><span class="im-v4-stat-icon amber">{!! $svg('clock') !!}</span><p>Total Lab Time</p><strong id="imnehnet-lab-time-v3" data-seconds="{{ (int) ($d['lab_time_seconds'] ?? 0) }}" data-live="{{ (int) ($d['lab_time_active_count'] ?? 0) }}">{{ intdiv(max(0, (int) ($d['lab_time_seconds'] ?? 0)), 60) }}</strong><small>Akumulasi waktu lab</small></article>
            </section>
            <div class="im-v4-section-head"><h2>Usage Statistics</h2><span class="im-v4-period badge">Last 7 Days</span></div>
            <section class="im-v4-charts" aria-label="Usage charts">
                <article class="card im-v4-chart"><h3>Lab Session Activity (Daily)</h3><div class="im-v4-chart-area" id="im-v4-activity" aria-label="Activity in the last 7 days"></div></article>
                <article class="card im-v4-chart"><h3>Pentest Objective Progress</h3><div class="im-v4-chart-area" id="im-v4-completion" aria-label="Completed objectives"></div><p class="im-v4-chart-caption">{{ $completed }} / {{ $objectives }} objectives</p></article>
                <article class="card im-v4-chart"><h3>Pentest Terminal Usage (Hours)</h3><div class="im-v4-chart-area" id="im-v4-usage" aria-label="Usage hours in the last 7 days"></div></article>
            </section>
            <section class="im-v4-history" id="im-v4-history"><div class="im-v4-section-head"><div><h2>History</h2><p class="im-v4-history-sub">Tiga sesi lab terbaru</p></div><a href="{{ url('/student/my-labs') }}" class="im-v4-see-all">Lihat Semua {!! $svg('arrow-right') !!}</a></div>
```

**[Buka kode asli: `resources/views/filament/pages/student-dashboard.blade.php` baris 46–65](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-dashboard.blade.php#L46-L65)**


## Interaksi dan Alur Backend

**Referensi handler dashboard terbaru:** **[Buka kode asli — app/Filament/Pages/StudentDashboard.php (L51–L83)](https://github.com/Alief1150/imnehnet-iac/blob/b3370b58f5cda76e6b982cc788a1cf42ef75ecdf/webportal/app/Filament/Pages/StudentDashboard.php#L51-L83)**

### Pemetaan tombol, aksi, dan handler

| Elemen UI | Perilaku riil | Kode dan logika |
|---|---|---|
| Total Labs | Menampilkan jumlah sesi lab mahasiswa | `StudentDashboard::dashboardData()` mengumpulkan sesi yang terikat `auth()->id()`; card hanya menampilkan nilai, bukan tombol |
| Active Lab | Menampilkan jumlah sesi aktif | Data berasal dari query backend, bukan angka statis |
| CTF Progress | Menampilkan objective selesai dibanding objective course pada *latest attempt* | Query progress di class PHP; Blade menggunakan `$completed` dan `$objectives` |
| Total Lab Time | Menampilkan akumulasi durasi lab | Blade mengisi atribut `data-seconds` dan `data-live` untuk penghitungan/tampilan waktu di sisi klien; backend tetap sumber data awal |
| Lab Session Activity, Pentest Objective Progress, Terminal Usage | Merender tiga grafik statistik | Payload `days/activity/usage/completed/objectives` diproses pada sisi view/asset JavaScript; grafik bukan kontrol untuk memodifikasi sesi |
| **Lihat Semua** pada History | Membuka `/student/my-labs` | Ini navigasi melalui `href`, **bukan** operasi Livewire maupun halaman `/student/history` |
| Bottom navigation (Dashboard, Labs, Pentest, History, Documentation) | Pindah halaman | URL dihasilkan `StudentNavigation::items()`; `aria-current` menandai menu aktif |


**Uji yang harus dicatat:** buka dashboard sebagai Student; cocokkan angka statistik dengan data sesi milik akun uji; cek keadaan akun tanpa sesi; tekan Lihat Semua dan pastikan URL mengarah ke My Labs; periksa grafik dan pergantian menu mobile. Status PASS hanya boleh diisi setelah hasil aktual dan bukti tersimpan.

## 4. Perilaku yang Perlu Diverifikasi

### Tujuan dan Metode Pengujian

Pengujian bertujuan memverifikasi kesesuaian route, class PHP, antarmuka Blade, dan interaksi/handler yang dapat diperiksa di source modul. Lingkungan pengujian: server **IAAS-MGMT**, proyek `/home/iaas/projects/webportal-iaas`, **23 November 2026**. Metode: skrip PHP CLI Laravel **read-only** tanpa mutasi database atau infrastruktur.

### Tabel Hasil Pengujian

| ID | Skenario pemeriksaan | Kriteria keberhasilan | Hasil aktual dari terminal | Status |
|---|---|---|---|---|
| ST-DB-01 | Route dashboard | Halaman Student terdaftar | GET `/student` terdeteksi | PASS |
| ST-DB-02 | PHP dan Blade | Class dan view tersedia | `StudentDashboard` dan Blade ditemukan | PASS |
| ST-DB-03 | Statistik dashboard | Method data tersedia | `dashboardData()` dan `canAccess()` terdeteksi | PASS |
| ST-DB-04 | Data khusus pengguna | Query memperhatikan pengguna login | Pemeriksaan `auth()->id()` pada source berhasil | PASS |
| ST-DB-05 | Navigasi My Labs | Rujukan UI tersedia | Tautan/referensi `my-labs` ditemukan | PASS |

### Bukti dan Analisis

**Rekap Student:** 82 pemeriksaan PASS pada skrip awal; 1 FAIL disebabkan asumsi URL Pentest yang salah dan telah diperbaiki dengan pemeriksaan ulang route `/student/guided-ctf` (PASS). Keenam modul lolos verifikasi implementasi.

**Bukti terminal:** [Ringkasan transkrip hasil pengujian IAAS-MGMT](../evidence/2026-11-23-iaas-mgmt-verification.md). Cuplikan bukti berasal dari output yang diserahkan operator dan dikaitkan dengan source modul pada bagian implementasi dokumen ini.

**Analisis:** pada skenario yang diuji, route, class, method dan/atau hubungan binding yang relevan berhasil ditemukan. Status **PASS** pada tabel menyatakan *verifikasi implementasi*, bukan kepastian setiap operasi tombol berhasil dieksekusi secara runtime.

### Batasan Pengujian

Pengujian belum mengeksekusi klik browser, pembuatan/penghentian lab, Submit Flag, penyimpanan profil maupun perubahan password, dan belum membuktikan pembatasan akses lintas akun melalui sesi nyata. Hasil operasi tersebut harus dicatat melalui skenario end-to-end tersendiri. Untuk laporan akhir, tambahkan screenshot terminal asli yang telah disensor jika disyaratkan dosen.


## 5. Screenshot

Folder: [`images/04-student/01-dashboard/`](../../images/04-student/01-dashboard/)

**Gambar 1 — Tampilan keseluruhan halaman.**

![Tampilan keseluruhan halaman](../../images/04-student/01-dashboard/01-dashboard-overview.png)

**Gambar 2 — Komponen KPI/daftar utama.**

![Komponen KPI/daftar utama](../../images/04-student/01-dashboard/02-dashboard-main.png)

**Gambar 3 — Kontrol dan status alur.**

![Kontrol dan status alur](../../images/04-student/01-dashboard/03-dashboard-interaction.png)

**Gambar 4 — Detail atau hasil pada data uji.**

![Detail atau hasil pada data uji](../../images/04-student/01-dashboard/04-dashboard-detail.png)

## 6. Kesimpulan

Dokumen mengacu langsung ke implementasi pada commit final, dengan pemisahan tanggung jawab page PHP dan Blade. Pengujian implementasi dari IAAS-MGMT telah PASS. Uji interaksi browser, role lintas akun, dan screenshot tetap dipisahkan sesuai bukti yang tersedia.

## Referensi Source

- [PHP — app/Filament/Pages/StudentDashboard.php](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/StudentDashboard.php)
- [Blade — resources/views/filament/pages/student-dashboard.blade.php](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-dashboard.blade.php)


---

## Audit kelengkapan UI & katalog screenshot — 30 November 2026

> Addendum ini melengkapi audit sebelumnya dengan pembacaan source GitHub `main`. Nama PNG adalah target unggahan, bukan klaim file sudah ada. Patch server yang belum di-commit tidak diperlakukan sebagai source repository.

### Komponen halaman, data dan handler

StudentDashboard::dashboardData() menyediakan data; Blade memuat Your Lab Statistics, Usage Statistics/Charts, Lab Session Activity (Daily), Pentest Objective Progress dan Terminal Usage. Chart usage dibedakan dari progres objective; nilai mengikuti data user terautentikasi.

**Rujukan implementasi:**

- [`app/Filament/Pages/StudentDashboard.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/StudentDashboard.php)
- [`resources/views/filament/pages/student-dashboard.blade.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-dashboard.blade.php)

### Screenshot lengkap dan path unggah

Unggah ke `jobdesc/Portal-Developer/images/04-student/01-dashboard/`:

**1. Dashboard Student** — `01-dashboard-overview.png`

![Dashboard Student](../../images/04-student/01-dashboard/01-dashboard-overview.png)

**2. Statistik lab utama** — `02-dashboard-main.png`

![Statistik lab utama](../../images/04-student/01-dashboard/02-dashboard-main.png)

**3. Interaksi dashboard** — `03-dashboard-interaction.png`

![Interaksi dashboard](../../images/04-student/01-dashboard/03-dashboard-interaction.png)

**4. Detail ringkasan** — `04-dashboard-detail.png`

![Detail ringkasan](../../images/04-student/01-dashboard/04-dashboard-detail.png)

**5. Usage Statistics** — `05-usage-statistics.png`

![Usage Statistics](../../images/04-student/01-dashboard/05-usage-statistics.png)

**6. Lab Session Activity (Daily)** — `06-lab-session-activity.png`

![Lab Session Activity (Daily)](../../images/04-student/01-dashboard/06-lab-session-activity.png)

**7. Pentest Objective Progress** — `07-pentest-objective-progress.png`

![Pentest Objective Progress](../../images/04-student/01-dashboard/07-pentest-objective-progress.png)

**8. Pentest Terminal Usage (Hours)** — `08-pentest-terminal-usage.png`

![Pentest Terminal Usage (Hours)](../../images/04-student/01-dashboard/08-pentest-terminal-usage.png)

**Batasan:** semua screenshot harus sesuai halaman aktual dan menyensor token, IP privat, email pribadi, flag CTF, data akun, serta kredensial. Kehadiran method PHP tidak sama dengan lolos pengujian end-to-end.


---

## Lampiran teknis: penelusuran kode asli lengkap (30 November 2026)

**Cakupan:** code walkthrough ini berdasarkan file aktual pada GitHub `main`. Cuplikan adalah potongan autentik dari source, bukan contoh rekaan atau keseluruhan file. Setiap potongan langsung diikuti tautan **kode asli lengkap** beserta line awal. Untuk perubahan terbaru yang baru dipasang lokal di server IAAS-MGMT, cek kesesuaian source sebelum mengklaim deploy/commit.

### 1. Data Statistik Lab, Usage dan Progres Pentest

<sub>Method: `dashboardData()` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/StudentDashboard.php)</sub>

`dashboardData()` mengumpulkan ringkasan aktivitas/pemakaian lab untuk akun Student; angka hasil query seharusnya tidak disalin menjadi konstanta di HTML.

**Cuplikan kode asli:**

```php

    public function dashboardData(): array
    {
        $uid = auth()->id();
        $days = collect(range(6, 0))->map(fn ($i) => now()->startOfDay()->subDays($i));
        $empty = [
            'total' => 0, 'active' => 0, 'completed' => 0, 'objectives' => 0,
            'hours' => 0, 'activity' => array_fill(0, 7, 0),
            'usage' => array_fill(0, 7, 0), 'history' => collect(),
            'days' => $days->map(fn ($day) => $day->format('D'))->all(),
            'course_name' => 'Web Server Breach',
        ];
        if (! $uid) {
```

**[Buka file kode asli lengkap pada baris terkait](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/StudentDashboard.php#L51)**. Untuk validasi dan alur yang berlanjut, baca kode di bawah baris tersebut sampai selesai.

### 2. Akses Dashboard Khusus Student

<sub>Method: `canAccess()` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/StudentDashboard.php)</sub>

`canAccess()` menjaga halaman berada pada panel/role yang tepat, sehingga menyembunyikan navigasi bukan satu-satunya pengaman.

**Cuplikan kode asli:**

```php

    public static function canAccess(): bool

    {

        return \Filament\Facades\Filament::getCurrentPanel()?->getId() === 'student'

            && auth()->user()?->isActive() === true;

    }


}
```

**[Buka file kode asli lengkap pada baris terkait](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/StudentDashboard.php#L171)**. Untuk validasi dan alur yang berlanjut, baca kode di bawah baris tersebut sampai selesai.

### Peta data, state dan efek tindakan

- **Identitas:** data yang diambil atau diubah harus terikat pada user/sesi yang telah diautentikasi; UI tidak boleh mengandalkan ID dari browser tanpa validasi.
- **State UI:** tombol, filter, modal, badge, tab, dan spinner berasal dari kombinasi state Livewire/Blade dan status model. Status di UI tidak selalu identik dengan hasil akhir job asinkron.
- **Backend:** perubahan nyata terjadi pada service, model, job/queue atau provider setelah pemeriksaan izin dan precondition. Jangan menyimpulkan PASS tanpa hasil operasi nyata.
- **Error handling:** catatan kegagalan, terminal yang tidak siap, data kosong serta state stale wajib dijelaskan apa adanya, tidak disamarkan sebagai sukses.

### Seluruh kode asli — buka file lengkap di GitHub

- **[File utama: `webportal/app/Filament/Pages/StudentDashboard.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/StudentDashboard.php)**
- **[Buka kode asli lengkap: `webportal/resources/views/filament/pages/student-dashboard.blade.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/student-dashboard.blade.php)**

