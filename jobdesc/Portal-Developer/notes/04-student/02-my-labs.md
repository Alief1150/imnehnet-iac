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

Komentar penjelas berada di luar cuplikan agar baris kode tetap persis sama dengan source yang di-commit.

### 3.1 Memulai Lab dan Mengantrikan Provisioning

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

### 3.2 Konfirmasi dan Alur Delete Lab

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

### 3.3 Menghubungkan Dua Terminal Attacker dan Victim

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

### 3.4 Halaman My Labs: Queue, Progress dan Workspace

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


## 5. Screenshot

Folder: [`images/04-student/02-my-labs/`](../../images/04-student/02-my-labs/)

**Gambar 1 — Tampilan keseluruhan halaman.**

![Tampilan keseluruhan halaman](../../images/04-student/02-my-labs/01-my-labs-overview.png)

**Gambar 2 — Komponen KPI/daftar utama.**

![Komponen KPI/daftar utama](../../images/04-student/02-my-labs/02-my-labs-main.png)

**Gambar 3 — Kontrol dan status alur.**

![Kontrol dan status alur](../../images/04-student/02-my-labs/03-my-labs-interaction.png)

**Gambar 4 — Detail atau hasil pada data uji.**

![Detail atau hasil pada data uji](../../images/04-student/02-my-labs/04-my-labs-detail.png)

## 6. Kesimpulan

Dokumen mengacu langsung ke implementasi pada commit final, dengan pemisahan tanggung jawab page PHP dan Blade. Pengujian implementasi dari IAAS-MGMT telah PASS. Uji interaksi browser, role lintas akun, dan screenshot tetap dipisahkan sesuai bukti yang tersedia.

## Referensi Source

- [PHP — app/Filament/Pages/MyLabs.php](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php)
- [Blade — resources/views/filament/pages/my-labs.blade.php](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/my-labs.blade.php)

## 7. Pembaruan fitur — 30 November 2026

### 7.1 Antrean provisioning Student

Pada source terbaru, Student memilih **Start Lab**, lalu permintaan disimpan sebagai `LabSession` status `CREATING`. Proses enqueue memiliki lock singkat untuk menjaga urutan permintaan; job `ProvisionLabSession` menangani provisioning sesudahnya. Pada status `CREATING`, My Labs menampilkan **Provisioning Queue / You are in the queue**.

Antarmuka waiting room menampilkan **Queue Position**, jumlah **Labs Provisioning**, jumlah **Requests Ahead of You**, dan nomor `LabSession`. Posisi dihitung dari jumlah sesi `CREATING` dengan ID lebih kecil ditambah satu; ini indikator urutan database, **bukan prediksi waktu tunggu**. Halaman My Labs menggunakan `wire:poll.5s` untuk memperbarui tampilan, dan permintaan tidak hilang hanya karena halaman ditutup.

Ketika worker mulai memproses, status beralih melalui tahap provisioning/configuring. Mahasiswa dapat mengakses lab ketika kedua environment siap dan sesi mencapai `READY`.

Referensi: [MyLabs.php](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php), [Waiting Room Blade](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/partials/imnehnet-queue-waiting-room.blade.php), [my-labs.blade.php](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/my-labs.blade.php).

### 7.2 Pemberian lab oleh Admin

Administrator dapat membuat lab untuk Student dari **Admin → Environments → Create Lab → For Student**. Service `AdminStudentLabProvisioner` memverifikasi Admin aktif, Student aktif dan belum memiliki lab, lalu menggunakan mekanisme alokasi sesi dan queue yang sama. Lab tetap menjadi milik Student terpilih, bukan otomatis menjadi milik Admin.

### 7.3 Sinkronisasi Start/Stop dan Reset

Power control Student dan Admin merupakan dua jalur job yang berkoordinasi melalui lifecycle lock. Source lokal IAAS-MGMT pada 29 November telah dipatch untuk memperbarui status environment saat Student Stop/Resume dan status session saat Admin Start/Stop; reload worker teramati berhasil. **Patch lokal tersebut belum termasuk commit GitHub main**, sehingga addendum ini membedakan implementasi repository dari bukti runtime server.

Reset Student Pair memulihkan scenario dan objective, bukan factory reset filesystem Attacker/Victim. Pengujian operator pada Session #125 mencapai `READY`, `0/6` objective, kedua container `RUNNING`. Notifikasi “Lab Sedang Direset oleh Admin” sudah terpasang di Blade lokal dan kompilasi berhasil, tetapi kemunculan banner saat proses reset berlangsung belum diverifikasi melalui screenshot.

### 7.4 Screenshot tambahan Student

Unggah ke `images/04-student/02-my-labs/` menggunakan nama berikut, di samping empat screenshot lama:

- `05-create-lab-start.png` — Start Lab dan state awal permintaan
- `06-provisioning-queue.png` — posisi antrean dan jumlah request di depan
- `07-lab-provisioning-progress.png` — status provisioning/configuring
- `08-student-pair-ready.png` — Attacker/Victim siap digunakan
- `09-stop-resume-controls.png` — kontrol Stop dan Resume
- `10-admin-reset-notification.png` — banner reset dari Admin **hanya jika sempat terlihat saat pengujian**

Jangan melakukan Reset hanya untuk menghasilkan screenshot jika lab sedang dipakai mahasiswa.


---

## Audit kelengkapan UI & katalog screenshot — 30 November 2026

> Addendum ini melengkapi audit sebelumnya dengan pembacaan source GitHub `main`. Nama PNG adalah target unggahan, bukan klaim file sudah ada. Patch server yang belum di-commit tidak diperlakukan sebagai source repository.

### Komponen halaman, data dan handler

Start Lab membuat LabSession CREATING, enqueue diserialisasi memakai Cache lock dan ProvisionLabSession masuk queue; waiting room menampilkan queue position, requests ahead, jumlah provisioning. My Labs poll setiap 5 detik. Setelah READY, Student dapat membuka workspace, Stop/Resume, Reset/Delete, dan terminal ganda sesuai guard. Patch banner 'Lab Sedang Direset oleh Admin' hanya ada di server saat inspeksi, belum tercommit ke GitHub main; jangan klaim screenshot tersebut tersedia.

**Rujukan implementasi:**

- [`app/Filament/Pages/MyLabs.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php)
- [`resources/views/filament/pages/my-labs.blade.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/my-labs.blade.php)
- [`resources/views/filament/pages/partials/imnehnet-queue-waiting-room.blade.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/partials/imnehnet-queue-waiting-room.blade.php)
- [`resources/views/filament/pages/partials/my-labs-active.blade.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/partials/my-labs-active.blade.php)
- [`app/Services/GuidedCtf/LabSessionManager.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/GuidedCtf/LabSessionManager.php)
- [`app/Services/GuidedCtf/AdminStudentLabProvisioner.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/GuidedCtf/AdminStudentLabProvisioner.php)

### Screenshot lengkap dan path unggah

Unggah ke `jobdesc/Portal-Developer/images/04-student/02-my-labs/`:

**1. Tampilan My Labs** — `01-my-labs-overview.png`

![Tampilan My Labs](../../images/04-student/02-my-labs/01-my-labs-overview.png)

**2. Daftar course dan kuota** — `02-my-labs-main.png`

![Daftar course dan kuota](../../images/04-student/02-my-labs/02-my-labs-main.png)

**3. Kontrol interaksi** — `03-my-labs-interaction.png`

![Kontrol interaksi](../../images/04-student/02-my-labs/03-my-labs-interaction.png)

**4. Detail lab** — `04-my-labs-detail.png`

![Detail lab](../../images/04-student/02-my-labs/04-my-labs-detail.png)

**5. Start Lab** — `05-create-lab-start.png`

![Start Lab](../../images/04-student/02-my-labs/05-create-lab-start.png)

**6. Waiting room, posisi antrean** — `06-provisioning-queue.png`

![Waiting room, posisi antrean](../../images/04-student/02-my-labs/06-provisioning-queue.png)

**7. Progress provisioning/configuring** — `07-lab-provisioning-progress.png`

![Progress provisioning/configuring](../../images/04-student/02-my-labs/07-lab-provisioning-progress.png)

**8. Attacker/Victim READY** — `08-student-pair-ready.png`

![Attacker/Victim READY](../../images/04-student/02-my-labs/08-student-pair-ready.png)

**9. Stop/Resume** — `09-stop-resume-controls.png`

![Stop/Resume](../../images/04-student/02-my-labs/09-stop-resume-controls.png)

**10. Banner reset dari Admin hanya jika tampil nyata** — `10-admin-reset-notification.png`

![Banner reset dari Admin hanya jika tampil nyata](../../images/04-student/02-my-labs/10-admin-reset-notification.png)

**11. Terminal Attacker/Victim** — `11-dual-terminal.png`

![Terminal Attacker/Victim](../../images/04-student/02-my-labs/11-dual-terminal.png)

**12. Konfirmasi Reset/Delete** — `12-reset-delete-confirmation.png`

![Konfirmasi Reset/Delete](../../images/04-student/02-my-labs/12-reset-delete-confirmation.png)

**Batasan:** semua screenshot harus sesuai halaman aktual dan menyensor token, IP privat, email pribadi, flag CTF, data akun, serta kredensial. Kehadiran method PHP tidak sama dengan lolos pengujian end-to-end.


---

## Lampiran teknis: penelusuran kode asli lengkap (30 November 2026)

**Cakupan:** code walkthrough ini berdasarkan file aktual pada GitHub `main`. Cuplikan adalah potongan autentik dari source, bukan contoh rekaan atau keseluruhan file. Setiap potongan langsung diikuti tautan **kode asli lengkap** beserta line awal. Untuk perubahan terbaru yang baru dipasang lokal di server IAAS-MGMT, cek kesesuaian source sebelum mengklaim deploy/commit.

### 1. Memilih Sesi Lab Aktif Mahasiswa

<sub>Method: `currentSession()` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php)</sub>

`currentSession()` membaca lab aktif milik user dari course; kuota 1/1 dan tombol berasal dari status LabSession tersebut.

**Cuplikan kode asli:**

```php

    public function currentSession(): ?LabSession
    {
        $user = auth()->user();
        $course = $this->course();

        if (! $user || ! $course) {
            return null;
        }

        return app(LabSessionManager::class)
            ->activeSessionFor($user, $course);
    }
```

**[Buka file kode asli lengkap pada baris terkait](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php#L95)**. Untuk validasi dan alur yang berlanjut, baca kode di bawah baris tersebut sampai selesai.

### 2. Create Lab dan Antrean Provisioning

<sub>Method: `startLab()` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php)</sub>

`startLab()` memeriksa autentikasi/course, mencegah request duplikat, memakai lock untuk serialisasi enqueue, mencatat timeline, dan mendorong ProvisionLabSession ke database queue. Status CREATING berarti menunggu, bukan container sudah terbuat.

**Cuplikan kode asli:**

```php

    public function startLab(): void
    {
        $user = auth()->user();
        $course = $this->course();

        if (! $user || ! $course) {
            Notification::make()
                ->title('Course unavailable')
                ->danger()
                ->send();
            return;
        }
```

**[Buka file kode asli lengkap pada baris terkait](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php#L108)**. Untuk validasi dan alur yang berlanjut, baca kode di bawah baris tersebut sampai selesai.

### 3. Dialog Konfirmasi Stop Lab

<sub>Method: `requestStop()` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php)</sub>

`requestStop()` mengatur state konfirmasi hanya saat status yang diizinkan; event dialog tidak langsung mematikan Incus.

**Cuplikan kode asli:**

```php

    public function requestStop(): void
    {
        $session = $this->currentSession();

        if ($session && in_array($session->status, [
            LabSessionStatus::Ready,
            LabSessionStatus::Running,
        ], true)) {
            $this->showStopConfirmation = true;
        }
    }

```

**[Buka file kode asli lengkap pada baris terkait](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php#L278)**. Untuk validasi dan alur yang berlanjut, baca kode di bawah baris tersebut sampai selesai.

### 4. Penjadwalan Start/Stop Pair

<sub>Method: `queuePower()` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php)</sub>

`queuePower()` mengirim Stop/Resume melalui TerminalService; backend memverifikasi kedua container sebelum perubahan status final.

**Cuplikan kode asli:**

```php

    private function queuePower(bool $start): void
    {
        $lab = $this->currentSession();
        if (! $lab) {
            return;
        }
        try {
            app(TerminalService::class)->queueOwnedLabPower($lab, $start);
            Notification::make()->title(($start ? 'Resume' : 'Stop').' dijadwalkan')
                ->body('Status berubah setelah kedua container diverifikasi.')->info()->send();
        } catch (Throwable $error) {
            $message = LifecycleFailure::record((int) $lab->id, $start ? 'Resume Lab' : 'Stop Lab', $error);
```

**[Buka file kode asli lengkap pada baris terkait](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php#L306)**. Untuk validasi dan alur yang berlanjut, baca kode di bawah baris tersebut sampai selesai.

### 5. Reset Evidence, Skenario dan Progress CTF

<sub>Method: `confirmReset()` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php)</sub>

`confirmReset()` memperoleh lifecycle lock, memeriksa state, menutup terminal, menandai Resetting, lalu enqueue ResetLabSession. Reset memulihkan scenario/evidence dan progres, bukan full rebuild.

**Cuplikan kode asli:**

```php

    public function confirmReset(): void
    {
        $this->showResetConfirmation = false;

        $user = auth()->user();
        $session = $this->currentSession();

        if (! $user || ! $session) {
            return;
        }

        try {
```

**[Buka file kode asli lengkap pada baris terkait](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php#L340)**. Untuk validasi dan alur yang berlanjut, baca kode di bawah baris tersebut sampai selesai.

### 6. Penghapusan Lab dan Pengembalian Kuota

<sub>Method: `confirmDelete()` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php)</sub>

`confirmDelete()` memakai lock dan status Deleting untuk mencegah penghapusan ganda; kuota tidak bebas sebelum teardown berhasil.

**Cuplikan kode asli:**

```php

    public function confirmDelete(): void
    {
        $this->showDeleteConfirmation = false;

        $user = auth()->user();

        if ($user === null) {
            return;
        }

        try {
            $sessionId = Cache::lock(
```

**[Buka file kode asli lengkap pada baris terkait](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php#L196)**. Untuk validasi dan alur yang berlanjut, baca kode di bawah baris tersebut sampai selesai.

### 7. Dua Terminal Attacker dan Victim

<sub>Method: `connectLabTerminals()` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php)</sub>

`connectLabTerminals()` memverifikasi pemilik sesi dan status terminal; setiap environment Attacker/Victim memperoleh embed ticket sendiri atau pesan kegagalan.

**Cuplikan kode asli:**

```php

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
```

**[Buka file kode asli lengkap pada baris terkait](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php#L408)**. Untuk validasi dan alur yang berlanjut, baca kode di bawah baris tersebut sampai selesai.

### 8. Navigasi ke Workspace Pentest

<sub>Method: `openWorkspace()` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php)</sub>

`openWorkspace()` memeriksa status yang mengizinkan terminal sebelum redirect ke Pentest/GuidedCtf.

**Cuplikan kode asli:**

```php

    public function openWorkspace(): void
    {
        $session = $this->currentSession();

        if (! $session || ! $session->status->allowsTerminal()) {
            return;
        }

        $this->redirect(GuidedCtf::getUrl(panel: 'student'));
    }
}

```

**[Buka file kode asli lengkap pada baris terkait](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php#L457)**. Untuk validasi dan alur yang berlanjut, baca kode di bawah baris tersebut sampai selesai.

### Peta data, state dan efek tindakan

- **Identitas:** data yang diambil atau diubah harus terikat pada user/sesi yang telah diautentikasi; UI tidak boleh mengandalkan ID dari browser tanpa validasi.
- **State UI:** tombol, filter, modal, badge, tab, dan spinner berasal dari kombinasi state Livewire/Blade dan status model. Status di UI tidak selalu identik dengan hasil akhir job asinkron.
- **Backend:** perubahan nyata terjadi pada service, model, job/queue atau provider setelah pemeriksaan izin dan precondition. Jangan menyimpulkan PASS tanpa hasil operasi nyata.
- **Error handling:** catatan kegagalan, terminal yang tidak siap, data kosong serta state stale wajib dijelaskan apa adanya, tidak disamarkan sebagai sukses.

### Seluruh kode asli — buka file lengkap di GitHub

- **[File utama: `webportal/app/Filament/Pages/MyLabs.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/MyLabs.php)**
- **[Buka kode asli lengkap: `webportal/resources/views/filament/pages/my-labs.blade.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/my-labs.blade.php)**
- **[Buka kode asli lengkap: `webportal/resources/views/filament/pages/partials/imnehnet-queue-waiting-room.blade.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/partials/imnehnet-queue-waiting-room.blade.php)**
- **[Buka kode asli lengkap: `webportal/resources/views/filament/pages/partials/my-labs-active.blade.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/partials/my-labs-active.blade.php)**
- **[Buka kode asli lengkap: `webportal/app/Services/GuidedCtf/LabSessionManager.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/GuidedCtf/LabSessionManager.php)**
- **[Buka kode asli lengkap: `webportal/app/Services/TerminalService.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/TerminalService.php)**
- **[Buka kode asli lengkap: `webportal/app/Jobs/ProvisionLabSession.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Jobs/ProvisionLabSession.php)**
- **[Buka kode asli lengkap: `webportal/app/Jobs/ResetLabSession.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Jobs/ResetLabSession.php)**
- **[Buka kode asli lengkap: `webportal/app/Jobs/DeleteLabSession.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Jobs/DeleteLabSession.php)**
- **[Buka kode asli lengkap: `webportal/app/Jobs/ChangePairedLabPower.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Jobs/ChangePairedLabPower.php)**

