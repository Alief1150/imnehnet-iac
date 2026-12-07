# 03.08 — Admin CTF Management

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source production:** 7 Desember 2026 · [V41.1 / commit 891d542](https://github.com/Alief1150/imnehnet-iac/commit/891d54256e4e6a687b16a769d81687e14a42a281)  
**Rute:** `/admin/ctf-management`

## 1. Fungsi dan alur

CTF Management mengawasi praktikum Student, progres objective, course dan riwayat sesi. CTF Status adalah pencapaian akademik; Lab Status adalah lifecycle sesi, bukan hasil CTF atau observed runtime Incus. Page Livewire membatasi aksi Admin aktif dan menggunakan polling 15 detik. Pengelolaan history tidak menjalankan provisioning.

## 2. Implementasi per komponen UI

### 2.1 Overview, Current Students dan History

![Ringkasan KPI dan tabel tujuh kolom.](../../images/03-admin/08-ctf-management/01-ctf-management-overview1.png)

*Bukti: `01-ctf-management-overview.png` — Ringkasan KPI dan tabel tujuh kolom..*

![History dengan filter CTF Completed + Lab Deleted; pilihan History/Archived.](../../images/03-admin/08-ctf-management/02-ctf-current-history.png)

*Bukti: `02-ctf-current-history.png` — History dengan filter CTF Completed + Lab Deleted; pilihan History/Archived..*

KPI Current Students menghitung user unik; Ready dan In Progress menghitung sesi current berdasarkan klasifikasi CTF. Completed menghitung seluruh sesi yang menyelesaikan objective, termasuk history yang hanya diarsipkan. History dan Archived memiliki hitungan terpisah. Search debounce 500 ms mencocokkan nama/email/course, filter course dan kedua status dapat dikombinasikan. Filter CTF menghitung ID yang cocok dari progres sebelum query pagination; ukuran 10, 30, 50, 100, default 30. Perubahan filter mereset halaman dan inspector.

**Cuplikan source** — [CtfControlCenter.php · 191–202](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/CtfControlCenter.php#L191-L202)

```php
    public function switchView(string $mode): void
    {
        $this->ensureAdmin();
        abort_unless(in_array($mode, ['current', 'history'], true), 422);
        $this->viewMode = $mode;
        $this->historyPage = 1;
        $this->statusFilter = 'all';
        $this->ctfStatusFilter = 'all';
        $this->historyVisibility = 'visible';
        $this->pendingHistoryId = null;
        $this->selectedSession = null;
    }
```

**Cuplikan source** — [ctf-control-center.blade.php · 48–68](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/ctf-control-center.blade.php#L48-L68)

```blade
                    <select wire:model.live="ctfStatusFilter" aria-label="CTF Status" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
    <option value="all">All CTF statuses</option>
    @foreach (\App\Services\GuidedCtf\HistoryVisibility::CTF_STATUSES as $ctfStatus)
        <option value="{{ $ctfStatus }}">{{ ucwords(strtolower($ctfStatus)) }}</option>
    @endforeach
</select>
<select wire:model.live="statusFilter" aria-label="Lab Status" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
                        <option value="all">All lab statuses</option>
                        {{-- IMNEHNET_CTF_FILTER_V403 --}}
                        @foreach (
                            ($viewMode === 'history'
                                ? ['COMPLETED','FAILED','DELETING','DELETED']
                                : ['CREATING','PROVISIONING','CONFIGURING','READY','RUNNING','STOPPED','RESETTING'])
                            as $status
                        )
                            <option value="{{ $status }}">
                                {{ $status === 'COMPLETED'
                                    ? 'Session Finished'
                                    : ucwords(strtolower($status)) }}
                            </option>
                        @endforeach
```

Lab Status Current: Creating, Provisioning, Configuring, Ready, Running, Stopped, Resetting. History: Session Finished (nilai database COMPLETED), Failed, Deleting, Deleted. Tidak mengubah enum atau state database.

**Cuplikan source** — [CtfControlCenter.php · 493–522](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/CtfControlCenter.php#L493-L522)

```php
        if (in_array($this->ctfStatusFilter, \App\Services\GuidedCtf\HistoryVisibility::CTF_STATUSES, true)) {
            $matchingIds = $allSessions->filter(function (LabSession $session) use ($courseMap, $counts): bool {
                return \App\Support\CtfCompletion::status(
                    (int) ($counts->get($session->id) ?? 0),
                    (int) ($courseMap->get($session->course_id)?->objectives_count ?? 0),
                    $session->status?->value ?? 'UNKNOWN'
                ) === $this->ctfStatusFilter;
            })->pluck('id')->all();

            $query->whereIntegerInRaw('id', $matchingIds);
        }

        $matched = (clone $query)->count();

        
        $perPage = in_array(
            $this->historyPerPage,
            [10, 30, 50, 100],
            true
        ) ? $this->historyPerPage : 30;

        $pageCount = max(1, (int) ceil($matched / $perPage));
        $currentPage = min(max(1, $this->historyPage), $pageCount);

        $sessions = $query
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->skip(($currentPage - 1) * $perPage)
            ->take($perPage)
            ->get();
```

**Source pendukung:** [CtfControlCenter.php · 409–482](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/CtfControlCenter.php#L409-L482) · [CtfControlCenter.php · 384–406](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/CtfControlCenter.php#L384-L406) · [ctf-control-center.blade.php · 11–45](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/ctf-control-center.blade.php#L11-L45).

### 2.2 Klasifikasi progres dan Student Inspector

![Inspector sesi: overview, assessment, diagnostics.](../../images/03-admin/08-ctf-management/03-ctf-session-inspector.png)

*Bukti: `03-ctf-session-inspector.png` — Inspector sesi: overview, assessment, diagnostics..*

Helper bersama CtfCompletion menghitung status dari jumlah objective terverifikasi dan jumlah objective course. Completed didahulukan sebelum Deleted; Deleted yang belum selesai menjadi Incomplete; Failed/Error yang belum selesai menjadi Needs Attention; progres parsial lain In Progress. Progres nol lainnya Not Started. Inspector memilih sesi dan tab yang diizinkan; assessment mengambil objective progress dan waktu penyelesaian. Inspector tidak mengubah challenge.

**Cuplikan source** — [CtfCompletion.php · 7–32](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Support/CtfCompletion.php#L7-L32)

```php
    public static function status(
        int $verified,
        int $total,
        string $lifecycle
    ): string {
        $lifecycle = strtoupper($lifecycle);

        // Completion must take precedence over DELETED.
        if ($total > 0 && $verified >= $total) {
            return 'COMPLETED';
        }

        if ($lifecycle === 'DELETED') {
            return 'INCOMPLETE';
        }

        if (in_array($lifecycle, ['FAILED', 'ERROR'], true)) {
            return 'NEEDS ATTENTION';
        }

        if ($verified > 0) {
            return 'IN PROGRESS';
        }

        return 'NOT STARTED';
    }
```

**Cuplikan source** — [CtfControlCenter.php · 64–69](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/CtfControlCenter.php#L64-L69)

```php
    public function inspect(int $sessionId): void
    {
        $this->ensureAdmin();
        $this->selectedSession = LabSession::query()->whereKey($sessionId)->value('id');
        $this->inspectorTab = 'overview';
    }
```

**Source pendukung:** [CtfControlCenter.php · 204–219](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/CtfControlCenter.php#L204-L219) · [CtfControlCenter.php · 528–578](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/CtfControlCenter.php#L528-L578) · [ctf-inspector-v38.blade.php](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/partials/ctf-inspector-v38.blade.php).

### 2.3 Course Management dan Challenge Management (Locked)

![Course dan daftar objective.](../../images/03-admin/08-ctf-management/04-ctf-course-objective.png)

*Bukti: `04-ctf-course-objective.png` — Course dan daftar objective..*

![Form Edit Course: Title, Difficulty, Summary.](../../images/03-admin/08-ctf-management/05-ctf-edit-course.png)

*Bukti: `05-ctf-edit-course.png` — Form Edit Course: Title, Difficulty, Summary..*

![Enam objective Locked pada course yang memiliki session history.](../../images/03-admin/08-ctf-management/06-ctf-challenge-locked.png)

*Bukti: `06-ctf-challenge-locked.png` — Enam objective Locked pada course yang memiliki session history..*

Edit Course hanya memperbarui metadata Title, Difficulty, Summary. Objective terkunci selama course mempunyai setidaknya satu LabSession; backend menolak edit/save dengan HTTP 409. Tidak mengubah flag, validator atau konfigurasi container.

**Cuplikan source** — [CtfControlCenter.php · 82–99](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/CtfControlCenter.php#L82-L99)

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

**Cuplikan source** — [CtfControlCenter.php · 101–105](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/CtfControlCenter.php#L101-L105)

```php
    public function editObjective(int $id): void
    {
        $this->ensureAdmin();
        $objective = Objective::query()->findOrFail($id);
        abort_if(LabSession::query()->where('course_id', $objective->course_id)->exists(), 409, 'This course already has session history; editing objectives is locked.');
```

**Source pendukung:** [CtfControlCenter.php · 113–130](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/CtfControlCenter.php#L113-L130) · [ctf-control-center.blade.php · 222–253](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/ctf-control-center.blade.php#L222-L253).

### 2.4 Delete, Archived, Restore dan Permanent Delete

![Popup Permanent Delete dari Archived; ambil sebelum konfirmasi dan Cancel.](../../images/03-admin/08-ctf-management/07-ctf-history-delete.png)

*Bukti: `07-ctf-history-delete.png` — Popup Permanent Delete dari Archived; ambil sebelum konfirmasi dan Cancel..*

Delete biasa hanya mengubah admin_history_hidden_at melalui shared service; Student History, objective progress, lifecycle dan updated_at tidak berubah. Restore mengosongkan penanda Admin. Penanda Student independen. Kedua operasi hanya untuk DELETED/FAILED tanpa victim/attacker environment. HistoryVisibility memeriksa role/status, target dan ownership Student, menjalankan transaction dengan lockForUpdate dan mencatat audit setelah transaksi; kegagalan audit database tidak membatalkan perubahan visibility.

**Cuplikan source** — [HistoryVisibility.php · 13–16](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Services/GuidedCtf/HistoryVisibility.php#L13-L16)

```php
    public const CTF_STATUSES = ['NOT STARTED', 'IN PROGRESS', 'COMPLETED', 'INCOMPLETE', 'NEEDS ATTENTION'];
    public const ARCHIVABLE = ['DELETED', 'FAILED'];
    public const ADMIN_COLUMN = 'admin_history_hidden_at';
    public const STUDENT_COLUMN = 'student_history_hidden_at';
```

**Cuplikan source** — [HistoryVisibility.php · 34–39](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Services/GuidedCtf/HistoryVisibility.php#L34-L39)

```php
    public static function eligible(LabSession $session): bool
    {
        return in_array($session->status?->value, self::ARCHIVABLE, true)
            && $session->victim_environment_id === null
            && $session->attacker_environment_id === null;
    }
```

**Cuplikan source** — [HistoryVisibility.php · 88–99](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Services/GuidedCtf/HistoryVisibility.php#L88-L99)

```php
    public function change(User $actor, int $id, bool $archive): void
    {
        $column = $this->actorColumn($actor);
        $session = (new LabSession)->getConnection()->transaction(function () use ($actor, $id, $archive, $column) {
            $session = $this->target($actor, $id, true);
            if (($session->getAttribute($column) !== null) === $archive) {
                return null;
            }
            // Visibility only. Never change lifecycle, evidence, progress or updated_at.
            LabSession::query()->whereKey($id)->toBase()->update([$column => $archive ? now() : null]);
            return $session;
        });
```

Permanent Delete tersedia hanya pada Archived yang eligible. Popup native dialog yang sama membedakan Delete biasa, Restore dan Permanent Delete, tanpa password tambahan. ID target dan flag konfirmasi dilindungi Locked. Confirm memeriksa ulang Admin aktif dan mode Archived; transaksi mengunci record, memeriksa penanda Admin, status/relasi environment dan role Student sebelum delete. Permanent Delete benar-benar menghapus sesi dan progres yang terkait melalui cascade; history Student ikut hilang dan statistik dapat berubah. Tidak menghapus container. Audit dicoba sesudah transaksi, bukan jaminan atomic audit lintas database.

**Cuplikan source** — [CtfControlCenter.php · 245–259](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/CtfControlCenter.php#L245-L259)

```php
    public function requestPermanentDelete(int $id): void
    {
        $this->ensureAdmin();

        abort_unless(
            $this->viewMode === 'history'
            && $this->historyVisibility === 'archived',
            409
        );

        $this->requestHistoryChange($id, false);

        $this->pendingHistoryPermanent =
            $this->pendingHistoryId === $id;
    }
```

**Cuplikan source** — [CtfControlCenter.php · 273–300](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/CtfControlCenter.php#L273-L300)

```php
        $session = (new LabSession)->getConnection()->transaction(
            function () use ($id) {
                $session = LabSession::query()
                    ->whereKey($id)
                    ->whereNotNull('admin_history_hidden_at')
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_unless(
                    \App\Services\GuidedCtf\HistoryVisibility::eligible($session),
                    409
                );

                abort_unless(
                    User::query()
                        ->whereKey($session->user_id)
                        ->where('role', \App\Enums\UserRole::Student->value)
                        ->exists(),
                    403
                );

                if ($session->delete() !== true) {
                    throw new \RuntimeException('Deletion failed');
                }

                return $session;
            }
        );
```

**Cuplikan source** — [CtfControlCenter.php · 355–381](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/CtfControlCenter.php#L355-L381)

```php
    public function confirmHistoryChange(): void
    {
        $this->ensureAdmin();
        abort_unless($this->viewMode === 'history', 409);
        if ($this->pendingHistoryId === null) {
            return;
        }
        $id = $this->pendingHistoryId;
        $archive = $this->pendingHistoryArchive;
        try {
            if ($this->pendingHistoryPermanent) {
                $this->permanentlyDeleteArchivedHistory($id);
                return;
            }

            app(\App\Services\GuidedCtf\HistoryVisibility::class)->change(auth()->user(), $id, $archive);
            \Filament\Notifications\Notification::make()->title($archive ? 'History removed from Admin list' : 'History restored')->success()->send();
            $this->historyPage = 1;
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException | \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $error) {
            \Filament\Notifications\Notification::make()->title('History changed; refresh and try again')->warning()->send();
        } catch (\Throwable $error) {
            report($error);
            $this->notifyHistoryDeleteFailure();
        } finally {
            $this->pendingHistoryId = null;
            $this->pendingHistoryPermanent = false;
        }
```

**Source pendukung:** [CtfControlCenter.php · 30–38](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/CtfControlCenter.php#L30-L38) · [CtfControlCenter.php · 302–324](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/CtfControlCenter.php#L302-L324) · [ctf-control-center.blade.php · 136–154](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/ctf-control-center.blade.php#L136-L154) · [ctf-control-center.blade.php · 255–282](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/ctf-control-center.blade.php#L255-L282) · [HistoryVisibility.php · 57–80](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Services/GuidedCtf/HistoryVisibility.php#L57-L80) · [2026_12_07_160000_add_independent_history_visibility.php · 9–24](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/database/migrations/2026_12_07_160000_add_independent_history_visibility.php#L9-L24).

## Hasil Pengujian

**Penggunaan CTF Management terbaru: dikonfirmasi berfungsi oleh operator pada 7 Desember.** Pengujian read-only V40.1 dan deployment V40.3/V41 Lite tercatat; penghapusan permanen aktual dan audit hasilnya belum dibuktikan dengan output terpisah.

| ID | Skenario | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|
| ADM-CTF-01 | Akses halaman | Page dapat dirender | Operator mengonfirmasi CTF Management sudah benar setelah hotfix permission | PASS — UI |
| ADM-CTF-02 | Current/History | Sesi sesuai tab | Backend 16 current, 48 history saat V40.1 | PASS — runtime |
| ADM-CTF-03 | Student Inspector | Detail dan tab inspector tersedia | Source dan partial existing dipertahankan | PASS — implementasi |
| ADM-CTF-04 | Edit Course | Metadata dapat diedit | Handler dan binding terverifikasi | PASS — implementasi |
| ADM-CTF-05 | Challenge Locked | Objective course dengan history tidak dapat diedit | Enam objective Locked pada screenshot operator; guard backend tersedia | PASS — UI dan implementasi |
| ADM-CTF-06 | Completed + Deleted | Status akademik dan lifecycle terpisah | 17 sesi pada pengujian V40.1 | PASS — runtime |
| ADM-CTF-07 | Incomplete + Deleted | Sesi terhapus belum selesai | 29 sesi pada pengujian V40.1 | PASS — runtime |
| ADM-CTF-08 | Completed + Ready | Lab Ready dapat memiliki CTF Completed | 1 sesi pada pengujian V40.1 | PASS — runtime |
| ADM-CTF-09 | Pagination | Ukuran 10/30/50/100 valid | Semua ukuran lulus backend V40.1 | PASS — runtime |
| ADM-CTF-10 | Delete biasa | History Admin disembunyikan | Screenshot menunjukkan 45 History dan 3 Archived; Completed tetap 21 | PASS — UI |
| ADM-CTF-11 | Restore | Kembali ke History tanpa mengubah progres | Handler dan modal tersedia | PASS — implementasi |
| ADM-CTF-12 | Permanent Delete | Konfirmasi biasa, khusus Archived eligible | V41 Lite deployed, operator mengonfirmasi tampilan benar | PASS — UI dan implementasi |
| ADM-CTF-13 | Penghapusan permanen aktual | Record dan progres cascade terhapus; audit dicoba | Belum ada bukti eksekusi penghapusan disposable terpisah | Belum diuji |
| ADM-CTF-14 | Permission Blade | PHP-FPM dapat membaca compiled view | V40.2 memperbaiki ACL; kompilasi berikutnya sebagai www-data, /up HTTP 200 | PASS — runtime |

[Checkpoint deployment dan sinkronisasi production](../../../../docs/chat-archive/2026-12-07-ctf-history-production-handoff.md).
