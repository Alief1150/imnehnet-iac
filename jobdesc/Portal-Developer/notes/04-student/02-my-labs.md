# 04.02 — Student My Labs

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot e6f327d](https://github.com/Alief1150/imnehnet-iac/commit/e6f327d9926a576282cdadd3ac0b51d0cdd7b011)  
**Rute:** `/student/my-labs`

## 1. Fungsi dan alur

My Labs menangani request provisioning, antrean, progress, workspace attacker/victim dan kontrol lifecycle akun Student. Page menyelesaikan sesi aktif milik user lalu mendelegasikan pekerjaan panjang ke queue dan lifecycle service. OpenTofu mengatur resource/power; Ansible guest; Incus runtime. UI bukan executor perintah arbitrary.

## 2. Implementasi per komponen UI

Cuplikan kode merujuk pada source aplikasi; screenshot mengikuti urutan komponen yang dibahas.

### 2.1 Overview, course dan Create Lab

![Tampilan My Labs.](../../images/04-student/02-my-labs/01-my-labs-overview.png)

*Bukti: `01-my-labs-overview.png` — Tampilan My Labs.*

![Kartu course dan status sesi.](../../images/04-student/02-my-labs/02-my-labs-main.png)

*Bukti: `02-my-labs-main.png` — Kartu course dan status sesi.*

![Tombol Start Lab sebelum request.](../../images/04-student/02-my-labs/05-create-lab-start.png)

*Bukti: `05-create-lab-start.png` — Tombol Start Lab sebelum request.*

MyLabs::startLab memeriksa user, course dan existing currentSession; jika lab sudah ada, tidak membuat pair kedua. Lock enqueue 90 detik dengan block 45 detik membatasi tahap pembuatan record dan dispatch agar urutan terjaga; lock tidak ditahan selama provisioning. LabSessionManager membuat sesi, queue memproses ProvisionLabSession jika record baru. Jika dispatch gagal, handler mencoba markFailed, bukan membiarkan Creating tanpa job. Notifikasi queued berbeda dari sukses provision.

**Cuplikan source** — [MyLabs.php · 108–128](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/MyLabs.php#L108-L128)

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

    if ($this->currentSession()) {
        Notification::make()
            ->title('Lab limit reached')
            ->body('You already have a lab. Complete or delete it before creating another.')
            ->warning()
            ->send();
        return;
    }
```

**Source pendukung:** [MyLabs.php · 128-180](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/MyLabs.php#L128-L180) · [my-labs.blade.php · 169-211](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/my-labs.blade.php#L169-L211) · [LabSessionManager.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/GuidedCtf/LabSessionManager.php) · [ProvisionLabSession.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Jobs/ProvisionLabSession.php).

### 2.2 Queue dan provisioning progress

![Waiting room saat request Creating/queued.](../../images/04-student/02-my-labs/06-provisioning-queue.png)

*Bukti: `06-provisioning-queue.png` — Waiting room saat request Creating/queued.*

![Progress provisioning/configuration/failure dari lab uji.](../../images/04-student/02-my-labs/07-lab-provisioning-progress.png)

*Bukti: `07-lab-provisioning-progress.png` — Progress provisioning/configuration/failure dari lab uji.*

Blade poll 5 detik memilih partial sesuai state. Creating menampilkan waiting room; Provisioning/Configuring/Failed menampilkan progress; Ready/Running/Stopped/Completed menampilkan active workspace. Progress harus mengikuti record/timeline dan hasil job; jangan menampilkan Ready ketika hanya enqueue sukses.

**Cuplikan source** — [my-labs.blade.php · 158–167](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/my-labs.blade.php#L158-L167)

```blade
<main class="im-v4-content im-v5-content" id="im-v4-main" wire:poll.5s>
    {{-- IMNEHNET CREATE LAB V1.1 --}}
    {{-- IMNEHNET_QUEUE_WAITING_ROOM_SERIAL_V1 --}}
    @if ($session && $session->status === \App\Enums\LabSessionStatus::Creating)
        @include('filament.pages.partials.imnehnet-queue-waiting-room')
    @elseif ($session && in_array($session->status, [\App\Enums\LabSessionStatus::Provisioning, \App\Enums\LabSessionStatus::Configuring, \App\Enums\LabSessionStatus::Failed], true))
        @include('filament.pages.partials.create-lab-progress')
    @elseif ($session && in_array($session->status, [\App\Enums\LabSessionStatus::Ready, \App\Enums\LabSessionStatus::Running, \App\Enums\LabSessionStatus::Stopped, \App\Enums\LabSessionStatus::Completed], true))
        @include('filament.pages.partials.my-labs-active')
    @else
```

**Source pendukung:** [imnehnet-queue-waiting-room.blade.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/partials/imnehnet-queue-waiting-room.blade.php) · [create-lab-progress.blade.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/partials/create-lab-progress.blade.php) · [ProvisioningTimeline.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/GuidedCtf/ProvisioningTimeline.php).

### 2.3 Workspace dan pair Ready

![Kontrol Pentest dan interaksi workspace.](../../images/04-student/02-my-labs/03-my-labs-interaction.png)

*Bukti: `03-my-labs-interaction.png` — Kontrol Pentest dan interaksi workspace.*

![Container Information dan identitas resource.](../../images/04-student/02-my-labs/04-my-labs-detail.png)

*Bukti: `04-my-labs-detail.png` — Container Information dan identitas resource.*

![Attacker/Victim ketika sesi Ready.](../../images/04-student/02-my-labs/08-student-pair-ready.png)

*Bukti: `08-student-pair-ready.png` — Attacker/Victim ketika sesi Ready.*

Workspace membaca pair pada sesi milik user. openWorkspace memeriksa status allowsTerminal dan mengarahkan ke GuidedCtf. Ready berarti sesi bisa dipakai sesuai state, bukan jaminan kedua runtime selalu sehat. Container Information harus mengikuti observed runtime; bila satu anggota unavailable, tampilkan kondisi tersebut, bukan mengarang status.

**Cuplikan source** — [MyLabs.php · 457–466](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/MyLabs.php#L457-L466)

```php
public function openWorkspace(): void
{
    $session = $this->currentSession();

    if (! $session || ! $session->status->allowsTerminal()) {
        return;
    }

    $this->redirect(GuidedCtf::getUrl(panel: 'student'));
}
```

**Source pendukung:** [my-labs-active.blade.php · 173-190](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/partials/my-labs-active.blade.php#L173-L190) · [my-labs-active.blade.php · 316-423](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/partials/my-labs-active.blade.php#L316-L423) · [MyLabs.php · 90-107](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/MyLabs.php#L90-L107).

### 2.4 Stop, Resume, Reset, Delete dan notifikasi

![Kontrol Stop/Resume sesuai status.](../../images/04-student/02-my-labs/09-stop-resume-controls.png)

*Bukti: `09-stop-resume-controls.png` — Kontrol Stop/Resume sesuai status.*

![Notifikasi reset Admin yang benar-benar diterima akun uji.](../../images/04-student/02-my-labs/10-admin-reset-notification.png)

*Bukti: `10-admin-reset-notification.png` — Notifikasi reset Admin yang benar-benar diterima akun uji.*

![Dialog Reset/Delete sebelum confirm.](../../images/04-student/02-my-labs/12-reset-delete-confirmation.png)

*Bukti: `12-reset-delete-confirmation.png` — Dialog Reset/Delete sebelum confirm.*

stopLab dan resumeLab mendelegasikan queuePower dengan false/true. queueOwnedLabPower memakai sesi yang dimiliki user; UI menginformasikan bahwa status berubah setelah kedua container terverifikasi. Reset/Delete memiliki request, cancel, confirm terpisah. Reset dapat rebuild resource; Delete berpotensi menghapus data. Notifikasi dari Admin harus berasal dari operasi sah, bukan simulasi. Screenshot cukup modal; jangan confirm pada lab aktif atau hasil praktikum.

**Cuplikan source** — [MyLabs.php · 295–320](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/MyLabs.php#L295-L320)

```php
public function stopLab(): void
{
    $this->showStopConfirmation = false;
    $this->queuePower(false);
}

public function resumeLab(): void
{
    $this->queuePower(true);
}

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
        Notification::make()->title('Operasi belum dijalankan')->body($message)->danger()->send();
    }
}
```

**Source pendukung:** [MyLabs.php · 182-277](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/MyLabs.php#L182-L277) · [MyLabs.php · 322-407](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/MyLabs.php#L322-L407) · [my-labs.blade.php · 274-339](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/my-labs.blade.php#L274-L339) · [StudentPairRuntimeManager.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/GuidedCtf/StudentPairRuntimeManager.php) · [web.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/routes/web.php).

### 2.5 Dual terminal

![Terminal Attacker dan Victim yang benar-benar terhubung.](../../images/04-student/02-my-labs/11-dual-terminal.png)

*Bukti: `11-dual-terminal.png` — Terminal Attacker dan Victim yang benar-benar terhubung.*

connectLabTerminals memeriksa user aktif, sesi milik akun, allowsTerminal dan terminal-hold. Loop memeriksa owner tiap environment, lalu service membuka sesi purpose sandbox. Embed memakai ticket/cookie berumur terbatas (HttpOnly, SameSite Lax, Secure mengikuti request HTTPS). Error masing-masing role ditangani sendiri; satu berhasil tidak berarti keduanya Connected. Credential, token dan URL tiket tidak ditampilkan di dokumentasi. Halaman Terminal Student terdaftar tetapi navigasi standalone dibatasi ke Admin; workspace My Labs dan Guided CTF adalah jalur bukti Student.

**Cuplikan source** — [MyLabs.php · 408–420](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/MyLabs.php#L408-L420)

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
    }
```

**Source pendukung:** [MyLabs.php · 421-455](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/MyLabs.php#L421-L455) · [my-labs-active.blade.php · 423-500](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/partials/my-labs-active.blade.php#L423-L500) · [TerminalService.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/TerminalService.php) · [Terminal.php · 885-897](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/Terminal.php#L885-L897).

## Hasil Pengujian

**Pengujian fungsional bersama tim: PASS.** Pengelolaan lab praktikum dapat digunakan.

### Rincian pemeriksaan per fitur

| ID | Skenario | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|
| STD-LAB-01 | Akses My Labs | Route /student/my-labs tersedia. | Route lolos audit. | PASS — implementasi |
| STD-LAB-02 | Start Lab | Kontrol terhubung ke startLab(). | Binding dan handler lolos pemeriksaan. | PASS — implementasi |
| STD-LAB-03 | Antrean provisioning | UI membedakan Creating dan Provisioning. | Partial waiting room dan progress tersedia. | PASS — implementasi |
| STD-LAB-04 | Workspace Ready | Lab siap memiliki pasangan resource. | Riwayat proyek mencatat Guided CTF berhasil dijalankan dengan environment praktikum. | PASS — runtime |
| STD-LAB-05 | Stop/Resume | Kontrol terhubung ke handler lifecycle. | Binding stopLab dan resumeLab lolos audit. | PASS — implementasi |
| STD-LAB-06 | Reset/Delete | Konfirmasi terhubung ke handler sesuai aksi. | Binding confirmReset dan confirmDelete lolos audit. | PASS — implementasi |
| STD-LAB-07 | Open Workspace | Kontrol membuka workspace sesi. | Binding openWorkspace lolos pemeriksaan. | PASS — implementasi |
| STD-LAB-08 | Dual Terminal | Service memeriksa ownership dan status sesi sebelum membuka terminal. | Handler connectLabTerminals dan validasi owner tersedia. | PASS — implementasi |

PASS — implementasi: pemeriksaan route, binding, handler atau source. PASS — runtime: hasil eksekusi yang tercatat. [Rekap pengujian tim dan bukti teknis](../evidence/2026-12-07-portal-source-audit.md).
