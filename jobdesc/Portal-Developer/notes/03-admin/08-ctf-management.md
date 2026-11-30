# 03 — Admin CTF Management: Dokumentasi Implementasi

**Proyek:** IMNEHNET  
**Penanggung jawab:** Septihadi Malik — Portal Developer  
**Source audit:** `Alief1150/imnehnet-iac`, branch `main`, 23 November 2026  
**Status:** Dokumentasi source; screenshot dan pengujian fungsional masih perlu bukti.

> Kode di bawah merupakan cuplikan **source asli** yang ditambahkan komentar penjelasan. Cuplikan parsial tidak selalu merupakan fungsi lengkap yang siap dieksekusi. Tautan setelah blok membuka baris sumber langsung di GitHub. Tidak ada perubahan source aplikasi.

## 1. Ruang lingkup dan fungsi

Panel Admin untuk memantau status Guided CTF mahasiswa, sesi current/history, course, objective, serta inspector sesi. Pengelolaan dilakukan melalui CtfControlCenter dan Blade.

## 2. Alur implementasi

1. Pengguna mengakses halaman melalui panel Admin yang telah diautentikasi.
2. Class PHP Filament menyiapkan state, model, query atau service backend.
3. Komponen Blade atau tabel Filament menampilkan data, form dan tombol aksi.
4. Interaksi diteruskan ke method PHP melalui Livewire/Filament.
5. Operasi yang memengaruhi data harus diverifikasi hasil dan otorisasinya di sisi server.

## 3. Penjelasan Fungsi Halaman dan Implementasi Kode

### 3.1 Dashboard Pengelolaan CTF

<sub>Implementasi: `CtfControlCenter.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/CtfControlCenter.php#L23-L35)</sub>

```php
// Penjelasan: Property Livewire digunakan sebagai keyword pencarian sesi.

    public string $search = '';
    public string $statusFilter = 'all';
    public string $courseFilter = 'all';
    public ?int $selectedSession = null;
    public string $viewMode = 'current';
    public int $historyPage = 1;
    public string $inspectorTab = 'overview';
    public ?int $editingCourse = null;
    public string $courseTitle = '';
    public string $courseDifficulty = '';
    public string $courseSummary = '';
    public ?int $editingObjective = null;
```

<sub>Kode asli:</sub> [CtfControlCenter.php — baris 23–35](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/CtfControlCenter.php#L23-L35).

**Pembahasan:** Property Livewire digunakan sebagai keyword pencarian sesi. Method/properti PHP menerima state, melakukan pemeriksaan dan mengolah data sesuai kebutuhan modul. Validasi backend tetap diperlukan walaupun UI menyediakan indikator visual.

### 3.2 Daftar Sesi Aktif dan Riwayat

<sub>Implementasi: `CtfControlCenter.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/CtfControlCenter.php#L49-L61)</sub>

```php
// Penjelasan: Handler memilih sesi sesuai ID dan memeriksa hak Admin.

    public function inspect(int $sessionId): void
    {
        $this->ensureAdmin();
        $this->selectedSession = LabSession::query()->whereKey($sessionId)->value('id');
        $this->inspectorTab = 'overview';
    }

    public function editCourse(int $id): void
    {
        $this->ensureAdmin();
        $course = Course::query()->findOrFail($id);
        $this->editingCourse = $course->id;
```

<sub>Kode asli:</sub> [CtfControlCenter.php — baris 49–61](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/CtfControlCenter.php#L49-L61).

**Pembahasan:** Handler memilih sesi sesuai ID dan memeriksa hak Admin. Method/properti PHP menerima state, melakukan pemeriksaan dan mengolah data sesuai kebutuhan modul. Validasi backend tetap diperlukan walaupun UI menyediakan indikator visual.

### 3.3 Inspektor Sesi dan Status Lab

<sub>Implementasi: `CtfControlCenter.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/CtfControlCenter.php#L67-L79)</sub>

```php
// Penjelasan: Course hanya disimpan setelah validasi backend.

    public function saveCourse(): void
    {
        $this->ensureAdmin();
        $data = $this->validate([
            'courseTitle' => 'required|string|max:128',
            'courseDifficulty' => 'required|string|max:32',
            'courseSummary' => 'nullable|string|max:5000',
        ]);
        abort_if($this->editingCourse === null, 404);
        $course = Course::query()->findOrFail($this->editingCourse);
        $course->update([
            'title' => $data['courseTitle'],
```

<sub>Kode asli:</sub> [CtfControlCenter.php — baris 67–79](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/CtfControlCenter.php#L67-L79).

**Pembahasan:** Course hanya disimpan setelah validasi backend. Method/properti PHP menerima state, melakukan pemeriksaan dan mengolah data sesuai kebutuhan modul. Validasi backend tetap diperlukan walaupun UI menyediakan indikator visual.

### 3.4 Editor Course dan Objective

<sub>Implementasi: `ctf-control-center.blade.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/ctf-control-center.blade.php#L1-L13)</sub>

```blade
{{-- Penjelasan: Blade mengambil data agregat sesi, course, dan ringkasan KPI dari PHP. --}}
<x-filament-panels::page>
    @php($data = $this->dashboard())
    <div id="ctf-ui-v31" class="space-y-6" style="--ctf-accent:#10b981">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div>

                <p class="text-sm text-gray-500 dark:text-gray-400">Verified student progress and course oversight.</p>
            </div>
            <span class="rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-3 py-2 text-xs font-semibold text-emerald-600 dark:text-emerald-400">● Live monitoring · 15s</span>
        </header>
        <div wire:poll.15s="refreshDashboard" class="space-y-4">
            <div class="ctf-v31-kpis grid grid-cols-2 gap-3 xl:grid-cols-4">
                @foreach ([['Current Students',$data['summary']['current_students'],'👥'],['Ready',$data['summary']['ready'],'▶'],['In Progress',$data['summary']['in_progress'],'◷'],['Completed',$data['summary']['completed'],'✓']] as $metric)
```

<sub>Kode asli:</sub> [ctf-control-center.blade.php — baris 1–13](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/ctf-control-center.blade.php#L1-L13).

**Pembahasan:** Blade mengambil data agregat sesi, course, dan ringkasan KPI dari PHP. Sintaks `wire:click` / `wire:model` / `wire:submit` mengirim aksi atau nilai input ke Livewire. Blade hanya menangani tampilan, bukan keputusan akses.

### 3.5 Interaksi Detail Inspector

<sub>Implementasi: `ctf-control-center.blade.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/ctf-control-center.blade.php#L22-L34)</sub>

```blade
{{-- Penjelasan: Tombol Current Students/History mengubah state melalui Livewire. --}}
                    <div class="flex gap-2">
                        <button type="button" wire:click="switchView('current')" class="rounded-lg px-4 py-2 text-sm font-semibold {{ $viewMode === 'current' ? 'bg-teal-600 text-white' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-200' }}">Current Students</button>
                        <button type="button" wire:click="switchView('history')" class="rounded-lg px-4 py-2 text-sm font-semibold {{ $viewMode === 'history' ? 'bg-teal-600 text-white' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-200' }}">History · {{ $data['summary']['history'] }}</button>
                    </div>


<div class="flex items-center gap-2">
    <span class="text-xs text-gray-500">
        {{ $data['matched'] }} matching sessions
    </span>
</div>


```

<sub>Kode asli:</sub> [ctf-control-center.blade.php — baris 22–34](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/ctf-control-center.blade.php#L22-L34).

**Pembahasan:** Tombol Current Students/History mengubah state melalui Livewire. Sintaks `wire:click` / `wire:model` / `wire:submit` mengirim aksi atau nilai input ke Livewire. Blade hanya menangani tampilan, bukan keputusan akses.

### 3.6 Tampilan Form Pengelolaan Challenge

<sub>Implementasi: `ctf-control-center.blade.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/ctf-control-center.blade.php#L36-L48)</sub>

```blade
{{-- Penjelasan: Search menggunakan debounce 500 ms agar permintaan tidak terlalu sering. --}}
                <div class="grid gap-2 p-4 md:grid-cols-3">
                    <input type="search" wire:model.live.debounce.500ms="search" placeholder="Search student, email, course…" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800" />
                    <select wire:model.live="statusFilter" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
                        <option value="all">All statuses</option>
                        @foreach (['CREATING','PROVISIONING','CONFIGURING','READY','RUNNING','STOPPED','RESETTING','COMPLETED','FAILED','DELETING','DELETED'] as $status)
                            <option value="{{ $status }}">{{ ucwords(strtolower($status)) }}</option>
                        @endforeach
                    </select>
                    <select wire:model.live="courseFilter" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
                        <option value="all">All courses</option>
                        @foreach ($data['courses'] as $course)
                            <option value="{{ $course->id }}">{{ $course->title }}</option>
                        @endforeach
```

<sub>Kode asli:</sub> [ctf-control-center.blade.php — baris 36–48](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/ctf-control-center.blade.php#L36-L48).

**Pembahasan:** Search menggunakan debounce 500 ms agar permintaan tidak terlalu sering. Sintaks `wire:click` / `wire:model` / `wire:submit` mengirim aksi atau nilai input ke Livewire. Blade hanya menangani tampilan, bukan keputusan akses.

## 4. Nama screenshot dan lokasi penyimpanan

Folder: `jobdesc/Portal-Developer/images/03-admin/08-ctf-management/`

![Gambar 1 — CTF Management](../../images/03-admin/08-ctf-management/01-ctf-management-overview.png)

*Gambar 1. CTF Management — ctf management overview.*

![Gambar 2 — CTF Management](../../images/03-admin/08-ctf-management/02-ctf-current-history.png)

*Gambar 2. CTF Management — ctf current history.*

![Gambar 3 — CTF Management](../../images/03-admin/08-ctf-management/03-ctf-session-inspector.png)

*Gambar 3. CTF Management — ctf session inspector.*

![Gambar 4 — CTF Management](../../images/03-admin/08-ctf-management/04-ctf-course-objective.png)

*Gambar 4. CTF Management — ctf course objective.*

## 5. Pemeriksaan dan pengujian

### Tujuan dan Metode Pengujian

Pengujian bertujuan memverifikasi kesesuaian route, class PHP, antarmuka Blade, dan interaksi/handler yang dapat diperiksa di source modul. Lingkungan pengujian: server **IAAS-MGMT**, proyek `/home/iaas/projects/webportal-iaas`, **23 November 2026**. Metode: skrip PHP CLI Laravel **read-only** tanpa mutasi database atau infrastruktur.

### Tabel Hasil Pengujian

| ID | Skenario pemeriksaan | Kriteria keberhasilan | Hasil aktual dari terminal | Status |
|---|---|---|---|---|
| AD-CTF-01 | Halaman CTF Management | Route dan class tersedia | GET `/admin/ctf-management`, class dan Blade terdeteksi | PASS |
| AD-CTF-02 | Navigasi dan inspector | Handler interaksi tersedia | `switchView()`, `inspect()`, `editCourse()` cocok dengan binding | PASS |
| AD-CTF-03 | Penyimpanan course | Form Blade memanggil method PHP | `wire:submit` → `saveCourse()`; indikator validasi/write source terdeteksi | PASS |
| AD-CTF-04 | Penyimpanan objective | Form Blade memanggil method PHP | `wire:submit` → `saveObjective()`; indikator validasi/write source terdeteksi | PASS |
| AD-CTF-05 | Riwayat | Handler navigasi dan delete tersedia | `deleteHistorySession()`, `previousHistoryPage()`, `nextHistoryPage()` cocok | PASS |

### Bukti dan Analisis

**Rekap Admin V2:** 10/10 modul PASS, 146 pemeriksaan PASS, 0 FAIL, pada 23 November 2026 pukul 05:04:41 menurut output terminal. Angka 146 merupakan total lintas Admin, bukan hanya modul ini.

**Bukti terminal:** [Ringkasan transkrip hasil pengujian IAAS-MGMT](../evidence/2026-11-23-iaas-mgmt-verification.md). Cuplikan bukti berasal dari output yang diserahkan operator dan dikaitkan dengan source modul pada bagian implementasi dokumen ini.

**Analisis:** pada skenario yang diuji, route, class, method dan/atau hubungan binding yang relevan berhasil ditemukan. Status **PASS** pada tabel menyatakan *verifikasi implementasi*, bukan kepastian setiap operasi tombol berhasil dieksekusi secara runtime.

### Batasan Pengujian

Pengujian belum mengklik kontrol browser secara nyata, mengeksekusi aksi infrastruktur, membuka sesi terminal, memodifikasi course/user/settings, atau menguji seluruh kebijakan akses dengan akun berbeda. Hasil operasi tersebut harus dicatat melalui skenario end-to-end tersendiri. Untuk laporan akhir, tambahkan screenshot terminal asli yang telah disensor jika disyaratkan dosen.


## 6. Kesimpulan dan tindak lanjut

Source modul CTF Management telah diaudit dan terdokumentasi menggunakan 6 cuplikan kode dengan tautan ke baris aslinya. Verifikasi source dan hubungan handler di server `iaas-mgmt` telah lulus pengujian implementasi; uji interaksi langsung dan screenshot tetap dibedakan.


---

## Interaksi dan Alur Backend

### Pemetaan tombol, aksi, dan handler

| Kontrol pada halaman | Handler atau state | Penjelasan alur dan hasil |
|---|---|---|
| **Current / History** | `switchView` | Mengubah mode daftar sesi yang disajikan. |
| **Search, Status, Course** | `search / statusFilter / courseFilter` | Properti Livewire memfilter data dari query dashboard. |
| **Inspect** | `inspect` | Membuka inspector sesi terpilih berdasarkan ID yang diproses PHP. |
| **Hapus History** | `deleteHistorySession` | Aksi perubahan data permanen harus mengikuti otorisasi dan konfirmasi; jangan dieksekusi untuk screenshot. |
| **Sebelumnya / Berikutnya** | `previousHistoryPage / nextHistoryPage` | Mengubah pagination pada riwayat. |
| **Edit dan Save Course** | `editCourse / saveCourse` | Memuat metadata course dan menyimpan perubahan setelah pemeriksaan admin/validasi. |
| **Edit dan Save Objective** | `editObjective / saveObjective` | Memuat objective terpilih dan memproses penyimpanannya di backend. |
| **Cancel** | `cancelEdit` | Membatalkan state pengeditan tanpa menyimpan. |


**Cara membaca interaksi:** atribut `wire:click` menjalankan method komponen Livewire melalui request server; `wire:model` mengikat input dan properti; `wire:loading` hanya mencerminkan request masih diproses. Jika terjadi error, status aktual harus mengikuti respons backend, bukan hanya perubahan tampilan.


---

## Audit kelengkapan UI dan sumber kode — 30 November 2026

> Addendum ini melengkapi screenshot dan pemetaan komponen terhadap source GitHub `main`. Dokumen audit 23 November di atas dipertahankan sebagai bukti historis. Screenshot baru adalah **rencana bukti**, bukan bukti yang sudah diunggah. UI produksi dapat berbeda apabila server memiliki patch lokal yang belum dipush.

### Pemetaan fitur dan implementasi

Handler inspect, switchView, selectInspectorTab, editCourse/saveCourse, editObjective/saveObjective, deleteHistorySession serta paginasi menyusun pengelolaan CTF.

**Source terkait:**

- [`app/Filament/Pages/CtfControlCenter.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/CtfControlCenter.php)
- [`resources/views/filament/pages/ctf-control-center.blade.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/ctf-control-center.blade.php)
- [`resources/views/filament/pages/partials/ctf-inspector-v38.blade.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/partials/ctf-inspector-v38.blade.php)

### Checklist screenshot lengkap

Simpan pada `jobdesc/Portal-Developer/images/03-admin/08-ctf-management/`. Nama di bawah sudah dibuat sebagai tautan gambar agar otomatis termuat jika berkas diunggah pada path yang tepat.

**1. Dashboard CTF Management** — `01-ctf-management-overview.png`

![ Dashboard CTF Management ](../../images/03-admin/08-ctf-management/01-ctf-management-overview.png)

**2. Current sessions dan history** — `02-ctf-current-history.png`

![ Current sessions dan history ](../../images/03-admin/08-ctf-management/02-ctf-current-history.png)

**3. Inspector detail lab** — `03-ctf-session-inspector.png`

![ Inspector detail lab ](../../images/03-admin/08-ctf-management/03-ctf-session-inspector.png)

**4. Course dan Objective** — `04-ctf-course-objective.png`

![ Course dan Objective ](../../images/03-admin/08-ctf-management/04-ctf-course-objective.png)

**5. Edit Course** — `05-ctf-edit-course.png`

![ Edit Course ](../../images/03-admin/08-ctf-management/05-ctf-edit-course.png)

**6. Edit Challenge/Objective** — `06-ctf-edit-challenge.png`

![ Edit Challenge/Objective ](../../images/03-admin/08-ctf-management/06-ctf-edit-challenge.png)

**7. Delete history dan konfirmasi bila tersedia** — `07-ctf-history-delete.png`

![ Delete history dan konfirmasi bila tersedia ](../../images/03-admin/08-ctf-management/07-ctf-history-delete.png)

**Batasan:** Screenshot wajib berasal dari UI asli yang sesuai, bukan rekayasa; sensor data sensitif. Ketersediaan handler/source tidak otomatis membuktikan eksekusi end-to-end.


---

## Lampiran teknis: pembacaan kode PHP asli dan hubungan UI (30 November 2026)

Cuplikan berasal dari sumber `main`, menunjukkan awal method dan dipakai untuk menjelaskan variabel serta dependency. **Bukan pengganti file lengkap**: tautan ke source asli ditempatkan setelah setiap cuplikan. Status server yang hanya dipatch lokal belum otomatis ada pada GitHub.

### 1. Inspeksi Sesi CTF Mahasiswa

<sub>Method PHP: `inspect()` · [Buka kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/CtfControlCenter.php)</sub>

`inspect()` memilih satu LabSession untuk diperiksa dan membuka panel inspector; data yang ditampilkan harus mengikuti user/session terpilih.

```php

    public function inspect(int $sessionId): void
    {
        $this->ensureAdmin();
        $this->selectedSession = LabSession::query()->whereKey($sessionId)->value('id');
        $this->inspectorTab = 'overview';
    }

    public function editCourse(int $id): void
    {
        $this->ensureAdmin();
        $course = Course::query()->findOrFail($id);
        $this->editingCourse = $course->id;
```

**[Baca method dalam file kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/CtfControlCenter.php#L50)** — lanjutkan hingga penutupan method untuk seluruh cabang kondisi, error handling dan penulisan data.

### 2. Memuat Course ke Form Edit

<sub>Method PHP: `editCourse()` · [Buka kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/CtfControlCenter.php)</sub>

`editCourse()` mengisi state form dari course yang dipilih, belum menyimpan perubahan.

```php

    public function editCourse(int $id): void
    {
        $this->ensureAdmin();
        $course = Course::query()->findOrFail($id);
        $this->editingCourse = $course->id;
        $this->courseTitle = $course->title;
        $this->courseDifficulty = $course->difficulty;
        $this->courseSummary = (string) $course->summary;
        $this->editingObjective = null;
    }

    public function saveCourse(): void
```

**[Baca method dalam file kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/CtfControlCenter.php#L57)** — lanjutkan hingga penutupan method untuk seluruh cabang kondisi, error handling dan penulisan data.

### 3. Validasi dan Penyimpanan Course

<sub>Method PHP: `saveCourse()` · [Buka kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/CtfControlCenter.php)</sub>

`saveCourse()` melakukan validasi sebelum menyimpan atribut course; keamanan perubahan konten berbeda dari penanganan lifecycle container.

```php

    public function saveCourse(): void
    {
        $this->ensureAdmin();
        $data = $this->validate([
            'courseTitle' => 'required|string|max:128',
            'courseDifficulty' => 'required|string|max:32',
            'courseSummary' => 'nullable|string|max:5000',
        ]);
        abort_if($this->editingCourse === null, 404);
        $course = Course::query()->findOrFail($this->editingCourse);
        $course->update([
            'title' => $data['courseTitle'],
```

**[Baca method dalam file kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/CtfControlCenter.php#L68)** — lanjutkan hingga penutupan method untuk seluruh cabang kondisi, error handling dan penulisan data.

### 4. Memuat Objective ke Form Edit

<sub>Method PHP: `editObjective()` · [Buka kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/CtfControlCenter.php)</sub>

`editObjective()` membuka state challenge/objective terpilih, terpisah dari action save.

```php

    public function editObjective(int $id): void
    {
        $this->ensureAdmin();
        $objective = Objective::query()->findOrFail($id);
        abort_if(LabSession::query()->where('course_id', $objective->course_id)->exists(), 409, 'This course already has session history; editing objectives is locked.');
        $this->editingObjective = $objective->id;
        $this->objectiveTitle = $objective->title;
        $this->objectiveDescription = $objective->description;
        $this->objectiveHint = (string) $objective->hint;
        $this->editingCourse = null;
    }

```

**[Baca method dalam file kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/CtfControlCenter.php#L87)** — lanjutkan hingga penutupan method untuk seluruh cabang kondisi, error handling dan penulisan data.

### 5. Validasi dan Penyimpanan Objective

<sub>Method PHP: `saveObjective()` · [Buka kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/CtfControlCenter.php)</sub>

`saveObjective()` menyimpan objective setelah validasi; nilai sensitif seperti flag tidak layak ditampilkan dalam screenshot.

```php

    public function saveObjective(): void
    {
        $this->ensureAdmin();
        $data = $this->validate([
            'objectiveTitle' => 'required|string|max:128',
            'objectiveDescription' => 'required|string|max:10000',
            'objectiveHint' => 'nullable|string|max:5000',
        ]);
        abort_if($this->editingObjective === null, 404);
        $objective = Objective::query()->findOrFail($this->editingObjective);
        abort_if(LabSession::query()->where('course_id', $objective->course_id)->exists(), 409, 'This course already has session history; editing objectives is locked.');
        $objective->update([
```

**[Baca method dalam file kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/CtfControlCenter.php#L99)** — lanjutkan hingga penutupan method untuk seluruh cabang kondisi, error handling dan penulisan data.

### 6. Penghapusan Sesi Historis secara Terkendali

<sub>Method PHP: `deleteHistorySession()` · [Buka kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/CtfControlCenter.php)</sub>

`deleteHistorySession()` adalah aksi mutasi histori; jangan dijalankan untuk mengambil gambar tanpa data uji dan persetujuan.

```php
    // IMNEHNET_CTF_DELETE_FIX_V361
    public function deleteHistorySession(int $id): void
    {
        $this->ensureAdmin();

        $connection = (new LabSession())->getConnection();

        $connection->transaction(function () use ($id): void {
            $session = LabSession::query()
                ->whereKey($id)
                ->lockForUpdate()
                ->firstOrFail();

```

**[Baca method dalam file kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/CtfControlCenter.php#L164)** — lanjutkan hingga penutupan method untuk seluruh cabang kondisi, error handling dan penulisan data.

### 7. Ringkasan CTF Control Center

<sub>Method PHP: `dashboard()` · [Buka kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/CtfControlCenter.php)</sub>

`dashboard()` menyusun data keseluruhan control center untuk tampilan dan ringkasan.

```php
    /** @return array<string, mixed> */
    public function dashboard(): array
    {
        $this->ensureAdmin();
        $courses = Course::query()->withCount('objectives')->with('objectives')->orderBy('title')->get();
        $courseMap = $courses->keyBy('id');
        $studentIds = User::query()->where('role', \App\Enums\UserRole::Student->value)->pluck('id')->all();
        $users = User::query()->whereIn('id', $studentIds)->get(['id', 'name', 'email'])->keyBy('id');
        $currentStatuses = ['CREATING', 'PROVISIONING', 'CONFIGURING', 'READY', 'RUNNING', 'STOPPED', 'RESETTING'];
        $historyStatuses = ['COMPLETED', 'FAILED', 'DELETING', 'DELETED'];
        $base = LabSession::query()->whereIn('user_id', $studentIds);
        $current = (clone $base)->whereIn('status', $currentStatuses)->get();
        $activeIds = $current->pluck('id')->all();
```

**[Baca method dalam file kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/CtfControlCenter.php#L268)** — lanjutkan hingga penutupan method untuk seluruh cabang kondisi, error handling dan penulisan data.

### Hubungan UI, backend dan verifikasi

1. **PHP Filament** menentukan query, action, validasi dan otorisasi berdasarkan aktor yang masuk.
2. **Table/Form atau Blade** mengikat state, event, dan tampilan, tetapi tidak boleh dipakai sebagai satu-satunya guard keamanan.
3. **Model, service, job dan queue** menyimpan perubahan/menjalankan tugas; status backend dan hasil kerja tidak selalu sinkron dalam satu request.
4. **Pengujian end-to-end** memerlukan data uji, hasil job, serta screenshot yang sesuai. Method yang tersedia tidak otomatis berarti operasi sukses.

### Link kode asli lengkap semua komponen

- **[Kode utama: `webportal/app/Filament/Pages/CtfControlCenter.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/CtfControlCenter.php)**
- **[Buka file asli lengkap: `webportal/resources/views/filament/pages/ctf-control-center.blade.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/ctf-control-center.blade.php)**
- **[Buka file asli lengkap: `webportal/resources/views/filament/pages/partials/ctf-inspector-v38.blade.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/partials/ctf-inspector-v38.blade.php)**
- **[Buka file asli lengkap: `webportal/app/Models/LabSession.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Models/LabSession.php)**

