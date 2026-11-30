# 04.02 — My Labs Webportal IMNEHNET

**Proyek:** IMNEHNET · **PIC:** Malik · **Panel:** Student · **Acuan:** commit [`b3370b5`](https://github.com/Alief1150/imnehnet-iac/commit/b3370b58f5cda76e6b982cc788a1cf42ef75ecdf), 23 November 2026.

**Status:** Source final tersedia dan telah diaudit. Pengujian individual dicatat sesuai bukti, bukan diasumsikan PASS otomatis.

## 1. Tujuan dan Cakupan

My Labs mengatur sesi lab mahasiswa dengan state Livewire dan antrian pekerjaan; Start Lab, Stop/Resume, Reset, Delete serta terminal ganda memiliki validasi/konfirmasi dan tidak sekadar mengubah tampilan.

## 2. Arsitektur dan Alur

1. Student mengakses halaman di panel Filament yang sesuai; pemeriksaan role dilakukan oleh class PHP/panel.
2. Page PHP menyediakan query, lifecycle, dan aksi Livewire sesuai sumber data.
3. Blade mengikat state dan interaksi pengguna; komponen yang memerlukan update ditampilkan ulang sesuai mekanisme Livewire.
4. Service/queue melaksanakan operasi backend yang memerlukan pemrosesan asinkron (bila digunakan oleh handler).

## 3. Pembahasan Fitur dan Implementasi Backend/Frontend

**Bukti tampilan — my labs overview**

![Tampilan keseluruhan halaman](../../images/04-student/02-my-labs/01-my-labs-overview.png)

<sub>File: `01-my-labs-overview.png` · gambaran umum halaman; gambar ditampilkan jika sudah diunggah.</sub>


Komentar penjelas berada di luar cuplikan agar baris kode tetap persis sama dengan source yang di-commit.

### 3.1 Memulai Lab dan Mengantrikan Provisioning

**Bukti tampilan — my labs main**

![Komponen KPI/daftar utama](../../images/04-student/02-my-labs/02-my-labs-main.png)

<sub>File: `02-my-labs-main.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>

**Bukti tampilan — create lab start**

![05-create-lab-start.png](../../images/04-student/02-my-labs/05-create-lab-start.png)

<sub>File: `05-create-lab-start.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>

**Bukti tampilan — provisioning queue**

![06-provisioning-queue.png](../../images/04-student/02-my-labs/06-provisioning-queue.png)

<sub>File: `06-provisioning-queue.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>

**Bukti tampilan — lab provisioning progress**

![07-lab-provisioning-progress.png](../../images/04-student/02-my-labs/07-lab-provisioning-progress.png)

<sub>File: `07-lab-provisioning-progress.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>


<sub>Implementasi: `MyLabs.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php#L106-L124)</sub>

Method `startLab()` perlu dibaca bersama validasi, state, dan pemanggilan service setelah cuplikan; perhatikan parameter, guard, serta pemutakhiran state.

```php
// PENJELASAN DOKUMENTASI (bukan bagian source): Memulai lifecycle sesi lab lewat backend; kondisi/kuota diperiksa sebelum membuat sesi.
    public function startLab(): void
    {
        $user = auth()->user();
        $course = $this->course();

        if (! $user || ! $course) {
            Notification::make()
                ->title('Course tidak tersedia')
                ->danger()
                ->send();

            return;
        }

        // Reopen an existing session. Never enqueue a duplicate job.
        if ($this->currentSession()) {
            Notification::make()
```

**[Buka kode asli: `app/Filament/Pages/MyLabs.php` baris 106–124](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php#L106-L124)**

- **Memilih Sesi Lab Aktif Mahasiswa** — `currentSession()` membaca lab aktif milik user dari course; kuota 1/1 dan tombol berasal dari status LabSession tersebut. <sub>[Source lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php)</sub>
- **Create Lab dan Antrean Provisioning** — `startLab()` memeriksa autentikasi/course, mencegah request duplikat, memakai lock untuk serialisasi enqueue, mencatat timeline, dan mendorong ProvisionLabSession ke database queue. Status CREATING berarti menunggu, bukan container sudah terbuat. <sub>[Source lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php)</sub>

Pada source terbaru, Student memilih **Start Lab**, lalu permintaan disimpan sebagai `LabSession` status `CREATING`. Proses enqueue memiliki lock singkat untuk menjaga urutan permintaan; job `ProvisionLabSession` menangani provisioning sesudahnya. Pada status `CREATING`, My Labs menampilkan **Provisioning Queue / You are in the queue**.

Antarmuka waiting room menampilkan **Queue Position**, jumlah **Labs Provisioning**, jumlah **Requests Ahead of You**, dan nomor `LabSession`. Posisi dihitung dari jumlah sesi `CREATING` dengan ID lebih kecil ditambah satu; ini indikator urutan database, **bukan prediksi waktu tunggu**. Halaman My Labs menggunakan `wire:poll.5s` untuk memperbarui tampilan, dan permintaan tidak hilang hanya karena halaman ditutup.

Ketika worker mulai memproses, status beralih melalui tahap provisioning/configuring. Mahasiswa dapat mengakses lab ketika kedua environment siap dan sesi mencapai `READY`.

Referensi: [MyLabs.php](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php), [Waiting Room Blade](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/partials/imnehnet-queue-waiting-room.blade.php), [my-labs.blade.php](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/my-labs.blade.php).

Administrator dapat membuat lab untuk Student dari **Admin → Environments → Create Lab → For Student**. Service `AdminStudentLabProvisioner` memverifikasi Admin aktif, Student aktif dan belum memiliki lab, lalu menggunakan mekanisme alokasi sesi dan queue yang sama. Lab tetap menjadi milik Student terpilih, bukan otomatis menjadi milik Admin.

### 3.2 Konfirmasi dan Alur Delete Lab

**Bukti tampilan — stop resume controls**

![09-stop-resume-controls.png](../../images/04-student/02-my-labs/09-stop-resume-controls.png)

<sub>File: `09-stop-resume-controls.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>

**Bukti tampilan — admin reset notification**

![10-admin-reset-notification.png](../../images/04-student/02-my-labs/10-admin-reset-notification.png)

<sub>File: `10-admin-reset-notification.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>

**Bukti tampilan — reset delete confirmation**

![12-reset-delete-confirmation.png](../../images/04-student/02-my-labs/12-reset-delete-confirmation.png)

<sub>File: `12-reset-delete-confirmation.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>


<sub>Implementasi: `MyLabs.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php#L170-L188)</sub>

Method `requestDelete()` perlu dibaca bersama validasi, state, dan pemanggilan service setelah cuplikan; perhatikan parameter, guard, serta pemutakhiran state.

```php
// PENJELASAN DOKUMENTASI (bukan bagian source): Menampilkan/menyiapkan konfirmasi penghapusan tanpa langsung menghapus lab.
    public function requestDelete(): void
    {
        if ($this->currentSession() === null) {
            return;
        }

        $this->showDeleteConfirmation = true;
    }

    public function cancelDelete(): void
    {
        $this->showDeleteConfirmation = false;
    }

    public function confirmDelete(): void
    {
        $this->showDeleteConfirmation = false;
```

**[Buka kode asli: `app/Filament/Pages/MyLabs.php` baris 170–188](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php#L170-L188)**

- **Dialog Konfirmasi Stop Lab** — `requestStop()` mengatur state konfirmasi hanya saat status yang diizinkan; event dialog tidak langsung mematikan Incus. <sub>[Source lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php)</sub>
- **Penjadwalan Start/Stop Pair** — `queuePower()` mengirim Stop/Resume melalui TerminalService; backend memverifikasi kedua container sebelum perubahan status final. <sub>[Source lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php)</sub>
- **Reset Evidence, Skenario dan Progress CTF** — `confirmReset()` memperoleh lifecycle lock, memeriksa state, menutup terminal, menandai Resetting, lalu enqueue ResetLabSession. Reset memulihkan scenario/evidence dan progres, bukan full rebuild. <sub>[Source lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php)</sub>
- **Penghapusan Lab dan Pengembalian Kuota** — `confirmDelete()` memakai lock dan status Deleting untuk mencegah penghapusan ganda; kuota tidak bebas sebelum teardown berhasil. <sub>[Source lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php)</sub>

Power control Student dan Admin merupakan dua jalur job yang berkoordinasi melalui lifecycle lock. Source lokal IAAS-MGMT pada 29 November telah dipatch untuk memperbarui status environment saat Student Stop/Resume dan status session saat Admin Start/Stop; reload worker teramati berhasil. **Patch lokal tersebut belum termasuk commit GitHub main**, sehingga addendum ini membedakan implementasi repository dari bukti runtime server.

Reset Student Pair memulihkan scenario dan objective, bukan factory reset filesystem Attacker/Victim. Pengujian operator pada Session #125 mencapai `READY`, `0/6` objective, kedua container `RUNNING`. Notifikasi “Lab Sedang Direset oleh Admin” sudah terpasang di Blade lokal dan kompilasi berhasil, tetapi kemunculan banner saat proses reset berlangsung belum diverifikasi melalui screenshot.

### 3.3 Menghubungkan Dua Terminal Attacker dan Victim

**Bukti tampilan — dual terminal**

![11-dual-terminal.png](../../images/04-student/02-my-labs/11-dual-terminal.png)

<sub>File: `11-dual-terminal.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>


<sub>Implementasi: `MyLabs.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php#L396-L414)</sub>

Method `connectLabTerminals()` perlu dibaca bersama validasi, state, dan pemanggilan service setelah cuplikan; perhatikan parameter, guard, serta pemutakhiran state.

```php
// PENJELASAN DOKUMENTASI (bukan bagian source): Menghubungkan terminal sesi lab berdasarkan status lingkungan dan izin pengguna.
    public array $dualTerminalErrors = [];

    public function connectLabTerminals(): void
    {
        $lab = $this->currentSession();
        $user = auth()->user();
        if (! $user || ! $user->isActive() || ! $lab
            || (int) $lab->user_id !== (int) $user->getKey()
            || ! $lab->status->allowsTerminal()
            || Cache::has('imnehnet:terminal-hold:'.$lab->id)) {
            $this->dualTerminal = [];
            $this->dualTerminalErrors = ['general' => 'Lab belum siap untuk terminal.'];

            return;
        }

        $service = app(TerminalService::class);
        $this->dualTerminalErrors = [];
        foreach (['attacker' => $lab->attackerEnvironment, 'victim' => $lab->victimEnvironment] as $role => $environment) {
```

**[Buka kode asli: `app/Filament/Pages/MyLabs.php` baris 396–414](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php#L396-L414)**

- **Dua Terminal Attacker dan Victim** — `connectLabTerminals()` memverifikasi pemilik sesi dan status terminal; setiap environment Attacker/Victim memperoleh embed ticket sendiri atau pesan kegagalan. <sub>[Source lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php)</sub>

### 3.4 Halaman My Labs: Queue, Progress dan Workspace

**Bukti tampilan — my labs interaction**

![Kontrol dan status alur](../../images/04-student/02-my-labs/03-my-labs-interaction.png)

<sub>File: `03-my-labs-interaction.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>

**Bukti tampilan — my labs detail**

![Detail atau hasil pada data uji](../../images/04-student/02-my-labs/04-my-labs-detail.png)

<sub>File: `04-my-labs-detail.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>

**Bukti tampilan — student pair ready**

![08-student-pair-ready.png](../../images/04-student/02-my-labs/08-student-pair-ready.png)

<sub>File: `08-student-pair-ready.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>


<sub>Implementasi: `my-labs.blade.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/my-labs.blade.php#L153-L172)</sub>

Blade menggunakan ekspresi PHP/komponen dan atribut Livewire untuk merender data. Elemen markup hanya tampilan; operasi sesungguhnya berada di method PHP yang dipanggil.

```blade
{{-- PENJELASAN DOKUMENTASI (bukan bagian source): Blade adalah lapisan presentasi: tampilkan state, lakukan binding event, jangan menaruh otorisasi hanya di markup. --}}
<div id="im-v4" class="im-v4" data-theme="dark" data-im-v4-root wire:ignore.self>
    <div class="im-v4-ambient" aria-hidden="true"></div>
    @include('filament.pages.partials.student-shell-sidebar')
    <div class="im-v4-workspace">
        @include('filament.pages.partials.student-shell-header')
        <main class="im-v4-content im-v5-content" id="im-v4-main" wire:poll.5s>
            {{-- IMNEHNET CREATE LAB V1.1 --}}
            @if ($session && in_array($session->status, [\App\Enums\LabSessionStatus::Creating, \App\Enums\LabSessionStatus::Provisioning, \App\Enums\LabSessionStatus::Configuring, \App\Enums\LabSessionStatus::Failed], true))
                @include('filament.pages.partials.create-lab-progress')
            @elseif ($session && in_array($session->status, [\App\Enums\LabSessionStatus::Ready, \App\Enums\LabSessionStatus::Running, \App\Enums\LabSessionStatus::Stopped, \App\Enums\LabSessionStatus::Completed], true))
                @include('filament.pages.partials.my-labs-active')
            @else
            <section class="im-v6-heading">
                <div class="im-v6-heading-title"><span class="im-v6-heading-icon">{!! $svg('server') !!}</span><div><h1>My Labs</h1><p>Pilih course untuk membuat lab environment baru.</p></div></div>
                <div class="im-v6-quota">{{ $used }} / 1</div>
            </section>
            @if ($session?->last_error)
                <div class="im-v6-error" role="alert"><strong>Operasi lab membutuhkan perhatian</strong><p>{{ $session->last_error }}</p></div>
            @endif
            <section class="im-v6-courses" aria-label="Course selection">
```

**[Buka kode asli: `resources/views/filament/pages/my-labs.blade.php` baris 153–172](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/my-labs.blade.php#L153-L172)**

- **Navigasi ke Workspace Pentest** — `openWorkspace()` memeriksa status yang mengizinkan terminal sebelum redirect ke Pentest/GuidedCtf. <sub>[Source lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php)</sub>

## Interaksi dan Alur Backend

### Pemetaan tombol, aksi, dan handler

| Kontrol | Handler / state | Proses, validasi, dan hasil |
|---|---|---|
| **Start Lab** | `startLab` | Memeriksa autentikasi dan course, mencegah duplikasi sesi, kemudian memulai jalur provisioning sesuai layanan dan queue. |
| **Open Workspace** | `openWorkspace` | Mengarahkan student ke workspace lab sesuai sesi yang tersedia dan aturan akses. |
| **Stop** | `requestStop → stopLab` | Konfirmasi dilakukan sebelum lifecycle berhenti; aksi perubahan runtime ditangani backend. |
| **Resume** | `resumeLab` | Meminta start ulang runtime sesi sesuai status dan batasannya. |
| **Reset** | `requestReset → confirmReset` | Menampilkan konfirmasi dan meminta reset; efek pada state latihan harus diinformasikan kepada student. |
| **Delete** | `requestDelete → confirmDelete` | Meminta konfirmasi lalu menghapus sesi/lab menurut alur backend; jangan dipakai hanya untuk screenshot. |
| **Cancel dialog** | `cancelDelete / cancelStop / cancelReset` | Menutup dialog konfirmasi tanpa memicu operasi destruktif. |
| **Dual Terminal** | `connectLabTerminals` | Menghubungkan terminal untuk lab yang siap, menyimpan state/kegagalan akses menurut handler. |


**Penjelasan:** Blade menyajikan form, tombol, dan indikator loading; method PHP/Livewire menjalankan otorisasi, query, notifikasi, validasi, serta memanggil service atau queue ketika diperlukan. **Pengujian UI dan runtime dipisahkan** agar status keberhasilan tidak dilebihkan tanpa bukti kasus uji.

## 4. Perilaku yang Perlu Diverifikasi

### Tujuan dan Metode Pengujian

Pengujian bertujuan memverifikasi kesesuaian route, class PHP, antarmuka Blade, dan interaksi/handler yang dapat diperiksa di source modul. Lingkungan pengujian: server **IAAS-MGMT**, proyek `/home/iaas/projects/webportal-iaas`, **23 November 2026**. Metode: skrip PHP CLI Laravel **read-only** tanpa mutasi database atau infrastruktur.

### Tabel Hasil Pengujian

| ID | Skenario pemeriksaan | Kriteria keberhasilan | Hasil aktual dari terminal | Status |
|---|---|---|---|---|
| ST-LAB-01 | Route dan UI My Labs | Halaman, class dan Blade tersedia | GET `/student/my-labs`, class dan view terdeteksi | PASS |
| ST-LAB-02 | Start dan Workspace | Tombol cocok dengan method PHP | `startLab()` dan `openWorkspace()` terhubung lewat `wire:click` | PASS |
| ST-LAB-03 | Stop dan Resume | Handler dan binding cocok | `requestStop()`, `stopLab()`, `resumeLab()` terdeteksi | PASS |
| ST-LAB-04 | Reset dan konfirmasi | Handler reset tersedia dan terhubung | `requestReset()`, `cancelReset()`, `confirmReset()` ditemukan | PASS |
| ST-LAB-05 | Delete dan konfirmasi | Handler delete tersedia dan terhubung | `requestDelete()`, `cancelDelete()`, `confirmDelete()` ditemukan | PASS |

### Bukti dan Analisis

**Rekap Student:** 82 pemeriksaan PASS pada skrip awal; 1 FAIL disebabkan asumsi URL Pentest yang salah dan telah diperbaiki dengan pemeriksaan ulang route `/student/guided-ctf` (PASS). Keenam modul lolos verifikasi implementasi.

**Bukti terminal:** [Ringkasan transkrip hasil pengujian IAAS-MGMT](../evidence/2026-11-23-iaas-mgmt-verification.md). Cuplikan bukti berasal dari output yang diserahkan operator dan dikaitkan dengan source modul pada bagian implementasi dokumen ini.

**Analisis:** pada skenario yang diuji, route, class, method dan/atau hubungan binding yang relevan berhasil ditemukan. Status **PASS** pada tabel menyatakan *verifikasi implementasi*, bukan kepastian setiap operasi tombol berhasil dieksekusi secara runtime.

### Batasan Pengujian

Pengujian belum mengeksekusi klik browser, pembuatan/penghentian lab, Submit Flag, penyimpanan profil maupun perubahan password, dan belum membuktikan pembatasan akses lintas akun melalui sesi nyata. Hasil operasi tersebut harus dicatat melalui skenario end-to-end tersendiri. Untuk laporan akhir, tambahkan screenshot terminal asli yang telah disensor jika disyaratkan dosen.

## Referensi Source

- [PHP — app/Filament/Pages/MyLabs.php](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php)
- [Blade — resources/views/filament/pages/my-labs.blade.php](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/my-labs.blade.php)

## 6. Kesimpulan

Dokumen mengacu langsung ke implementasi pada commit final, dengan pemisahan tanggung jawab page PHP dan Blade. Pengujian implementasi dari IAAS-MGMT telah PASS. Uji interaksi browser, role lintas akun, dan screenshot tetap dipisahkan sesuai bukti yang tersedia.
