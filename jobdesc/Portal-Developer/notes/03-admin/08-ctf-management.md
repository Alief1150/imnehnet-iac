# 03.08 — Admin CTF Management

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot e6f327d](https://github.com/Alief1150/imnehnet-iac/commit/e6f327d9926a576282cdadd3ac0b51d0cdd7b011)  
**Rute:** `/admin/ctf-management`

## 1. Fungsi dan alur

CTF Management mengawasi sesi Student, course, objective dan history. Page CtfControlCenter mengambil data model dan menyediakan editor/inspector; setiap aksi mutasi memeriksa Admin. Editor course berbeda dari operasi provisioning dan validator objective.

## 2. Implementasi per komponen UI

Cuplikan kode merujuk pada source aplikasi; screenshot mengikuti urutan komponen yang dibahas.

### 2.1 Overview dan Current/History

![Ringkasan CTF Management.](../../images/03-admin/08-ctf-management/01-ctf-management-overview.png)

*Bukti: `01-ctf-management-overview.png` — Ringkasan CTF Management.*

![Tab Current dan History beserta filter.](../../images/03-admin/08-ctf-management/02-ctf-current-history.png)

*Bukti: `02-ctf-current-history.png` — Tab Current dan History beserta filter.*

switchView memvalidasi mode, mereset historyPage/statusFilter/selectedSession. Search debounce 500 ms dan polling 15 detik memanggil refreshDashboard. Data sesi berasal dari LabSession, bukan jumlah container aktif.

**Cuplikan source** — [CtfControlCenter.php · 127–135](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/CtfControlCenter.php#L127-L135)

```php
public function switchView(string $mode): void
{
    $this->ensureAdmin();
    abort_unless(in_array($mode, ['current', 'history'], true), 422);
    $this->viewMode = $mode;
    $this->historyPage = 1;
    $this->statusFilter = 'all';
    $this->selectedSession = null;
}
```

**Cuplikan source** — [ctf-control-center.blade.php · 11](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/ctf-control-center.blade.php#L11)

```blade
<div wire:poll.15s="refreshDashboard" class="space-y-4">
```

**Source pendukung:** [ctf-control-center.blade.php · 23-44](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/ctf-control-center.blade.php#L23-L44) · [CtfControlCenter.php · 268](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/CtfControlCenter.php#L268).

### 2.2 Student Inspector

![Inspector sesi: overview, assessment dan diagnostics.](../../images/03-admin/08-ctf-management/03-ctf-session-inspector.png)

*Bukti: `03-ctf-session-inspector.png` — Inspector sesi: overview, assessment dan diagnostics.*

inspect() menerima ID, memeriksa admin, memilih session yang ditemukan. Tab dibatasi allowlist. Inspector menyajikan status dan assessment, tidak menjalankan challenge.

**Cuplikan source** — [CtfControlCenter.php · 50–55](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/CtfControlCenter.php#L50-L55)

```php
public function inspect(int $sessionId): void
{
    $this->ensureAdmin();
    $this->selectedSession = LabSession::query()->whereKey($sessionId)->value('id');
    $this->inspectorTab = 'overview';
}
```

**Cuplikan source** — [CtfControlCenter.php · 137–142](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/CtfControlCenter.php#L137-L142)

```php
public function selectInspectorTab(string $tab): void
{
    $this->ensureAdmin();
    abort_unless(in_array($tab, ['overview', 'assessment', 'diagnostics'], true), 422);
    $this->inspectorTab = $tab;
}
```

**Source pendukung:** [ctf-inspector-v38.blade.php · 99-297](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/partials/ctf-inspector-v38.blade.php#L99-L297).

### 2.3 Course Management dan Challenge Management (Locked)

![Course dan daftar objective.](../../images/03-admin/08-ctf-management/04-ctf-course-objective.png)

*Bukti: `04-ctf-course-objective.png` — Course dan daftar objective.*

![Form Edit Course.](../../images/03-admin/08-ctf-management/05-ctf-edit-course.png)

*Bukti: `05-ctf-edit-course.png` — Form Edit Course.*

![Daftar enam objective dengan status Locked karena course memiliki session history.](../../images/03-admin/08-ctf-management/06-ctf-challenge-locked.png)

*Bukti: `06-ctf-challenge-locked.png` — Daftar enam objective dengan status Locked karena course memiliki session history.*

Edit Course hanya mengubah metadata Title, Difficulty dan Summary. saveCourse memvalidasi ketiga field tersebut dan memperbarui record Course; tidak mengubah sistem challenge, konfigurasi container, flag atau validator. Pada tampilan aktual, course IMNEHNET Web Server Breach memiliki enam objective dan session history. Blade menampilkan label Locked, bukan tombol Edit, untuk setiap objective. Backend editObjective dan saveObjective juga menolak perubahan ketika session history ada (HTTP 409). Pembatasan ini menjaga konsistensi progres peserta.

**Cuplikan source** — [CtfControlCenter.php · 68–85](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/CtfControlCenter.php#L68-L85)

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
        'difficulty' => $data['courseDifficulty'],
        'summary' => $data['courseSummary'],
    ]);
    $this->editingCourse = null;
    \Filament\Notifications\Notification::make()->title('Course updated')->success()->send();
}
```

**Cuplikan source** — [CtfControlCenter.php · 91](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/CtfControlCenter.php#L91)

```php
abort_if(LabSession::query()->where('course_id', $objective->course_id)->exists(), 409, 'This course already has session history; editing objectives is locked.');
```

**Cuplikan source UI** — [ctf-control-center.blade.php · 183–187](https://github.com/Alief1150/imnehnet-iac/blob/fbac27896810004b269454cca21903eb5674444d/webportal/resources/views/filament/pages/ctf-control-center.blade.php#L183-L187)

```blade
@php($locked = \App\Models\LabSession::query()->where('course_id', $course->id)->exists())
@foreach ($course->objectives as $objective)
    <div class="flex items-center justify-between gap-2 py-1 text-xs"><span>{{ $objective->sequence }}. {{ $objective->title }}</span>
    @if (!$locked)<button wire:click="editObjective({{ $objective->id }})" class="font-semibold text-teal-600">Edit</button>@else<span class="text-gray-400">Locked</span>@endif</div>
@endforeach
```

**Source pendukung:** [CtfControlCenter.php · 87-117](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/CtfControlCenter.php#L87-L117) · [ctf-control-center.blade.php · 170-197](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/ctf-control-center.blade.php#L170-L197).

### 2.4 History delete

![Kontrol penghapusan history yang tersedia; jangan confirm.](../../images/03-admin/08-ctf-management/07-ctf-history-delete.png)

*Bukti: `07-ctf-history-delete.png` — Kontrol penghapusan history yang tersedia; jangan confirm.*

deleteHistorySession adalah handler backend yang memeriksa Admin dan kondisi sesi. UI konfirmasi tidak membuktikan cleanup berhasil. Pengujian delete hanya pada history disposable dan tidak boleh menghapus progres peserta.


**Cuplikan source** — [CtfControlCenter.php · 164–173](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/CtfControlCenter.php#L164-L173)

```php
public function deleteHistorySession(int $id): void
{
    $this->ensureAdmin();

    $connection = (new LabSession())->getConnection();

    $connection->transaction(function () use ($id): void {
        $session = LabSession::query()
            ->whereKey($id)
            ->lockForUpdate()
```

**Source pendukung:** [ctf-control-center.blade.php · 95-109](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/ctf-control-center.blade.php#L95-L109) · [CtfControlCenter.php · 164-254](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/CtfControlCenter.php#L164-L254).

## Hasil Pengujian

**Pengujian fungsional bersama tim: PASS.** Modul pengelolaan Guided CTF dapat digunakan.

### Rincian pemeriksaan per fitur

| ID | Skenario | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|
| ADM-CTF-01 | Akses CTF Management | Route tersedia. | GET terverifikasi. | PASS — implementasi |
| ADM-CTF-02 | Current/History | Mode sesi dan filter tersedia. | Handler switchView dan binding tersedia. | PASS — implementasi |
| ADM-CTF-03 | Session Inspector | Inspector memilih sesi berdasarkan ID dengan guard. | Handler inspect terverifikasi pada source. | PASS — implementasi |
| ADM-CTF-04 | Edit Course | Form terhubung ke saveCourse(). | Binding saveCourse lolos audit. | PASS — implementasi |
| ADM-CTF-05 | Challenge Management — proteksi objective | Objective course dengan session history ditampilkan Locked dan tidak menyediakan tombol Edit. | Tampilan web 7 Desember menunjukkan keenam objective Locked; guard backend tersedia. | PASS — UI dan implementasi |
| ADM-CTF-06 | History Delete | Handler penghapusan riwayat tersedia. | Source handler dan guard Admin tersedia. | PASS — implementasi |

PASS — implementasi: pemeriksaan route, binding, handler atau source. PASS — runtime: hasil eksekusi yang tercatat. [Rekap pengujian tim dan bukti teknis](../evidence/2026-12-07-portal-source-audit.md).
