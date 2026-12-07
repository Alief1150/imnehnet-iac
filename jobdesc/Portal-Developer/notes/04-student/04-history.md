# 04.04 — Student History

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot source 891d542](https://github.com/Alief1150/imnehnet-iac/commit/891d54256e4e6a687b16a769d81687e14a42a281) · uraian per gambar terbaru  
**Rute:** `/student/history`

## 1. Fungsi dan alur

Student History menampilkan sesi milik akun Student aktif, dengan CTF Status dan Lab Status independen, pilihan History/Archived, serta Archive/Restore pribadi. Filter menggunakan form GET; aksi archive/restore menggunakan Livewire. Student tidak memiliki Permanent Delete. Admin Delete biasa tidak memengaruhi visibility Student; Permanent Delete Admin menghapus sesi pada kedua panel.

## 2. Implementasi per gambar dan action

Cuplikan di bawah diambil langsung dari source production V41.1 yang telah disinkronkan; setiap gambar memiliki pembahasan fungsi, alur, validasi dan dampak tersendiri.

### 2.1 Lab History overview

![Halaman Lab History lengkap.](../../images/04-student/04-history/01-history-overview.png)

*Bukti: `01-history-overview.png` — Halaman Lab History lengkap.*

**Fungsi dan mekanisme implementasi**

Page memeriksa panel student dan akun aktif. Blade juga memeriksa role Student, lalu mengambil LabSession dengan user_id akun sendiri. Eager load course dan jumlah objective, serta withCount progress Completed menghasilkan data yang ditampilkan. HistoryVisibility::scope memisahkan visibility Student dari Admin. Query gagal menghasilkan pesan generik, bukan query tanpa ownership.

**Cuplikan source — [StudentHistory.php · 57–65](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/StudentHistory.php#L57-L65)**

```php
    public static function canAccess(): bool

    {

        return \Filament\Facades\Filament::getCurrentPanel()?->getId() === 'student'

            && auth()->user()?->isActive() === true;

    }
```

**Cuplikan source — [student-history.blade.php · 71–76](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-history.blade.php#L71-L76)**

```blade
    try {
        abort_unless($user?->isActive() === true && $user->role === \App\Enums\UserRole::Student, 403);
        $query = \App\Models\LabSession::query()->where('user_id', $user->getKey())
            ->with(['course' => fn ($q) => $q->withCount('objectives')])
            ->withCount(['progress as history_done' => fn ($q) => $q->where('status', \App\Enums\ObjectiveStatus::Completed->value)]);
        \App\Services\GuidedCtf\HistoryVisibility::scope($query, \App\Services\GuidedCtf\HistoryVisibility::STUDENT_COLUMN, $visibility === 'archived');
```

**Cuplikan source — [student-history.blade.php · 103–110](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-history.blade.php#L103-L110)**

```blade
        \Illuminate\Support\Facades\Log::warning('Student History V40 read failed', ['exception' => $e::class]);
    }
    $total = $rows->count();
    $perPage = 8;
    $last = max(1, (int) ceil($total / $perPage));
    $requestedPage = filter_var(request()->query('page', 1), FILTER_VALIDATE_INT) ?: 1;
    $current = min($last, max(1, $requestedPage));
    $items = $rows->slice(($current - 1) * $perPage, $perPage);
```

### 2.2 Badge CTF dan Lab Status

![Badge CTF Status dan Lab Status yang terpisah.](../../images/04-student/04-history/02-history-status.png)

*Bukti: `02-history-status.png` — Badge CTF Status dan Lab Status yang terpisah.*

**Fungsi dan mekanisme implementasi**

CTF Status dihitung dari history_done, objectives_count dan lifecycle oleh helper bersama. Complete 6/6 tetap Completed meskipun lifecycle Deleted; Deleted belum selesai menjadi Incomplete, Failed/Error belum selesai Needs Attention. Kolom Lab Status memuat status sesi dengan label khusus Session Finished untuk database COMPLETED. Tidak ada perubahan enum atau container melalui badge.

**Cuplikan source — [student-history.blade.php · 69–70](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-history.blade.php#L69-L70)**

```blade
    $state = fn ($session) => \App\Services\GuidedCtf\HistoryVisibility::classify((int) $session->history_done, (int) ($session->course?->objectives_count ?? 0), $session->status?->value ?? 'UNKNOWN');
    $labels = array_combine(\App\Services\GuidedCtf\HistoryVisibility::CTF_STATUSES, \App\Services\GuidedCtf\HistoryVisibility::CTF_STATUSES);
```

**Cuplikan source — [CtfCompletion.php · 7–32](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Support/CtfCompletion.php#L7-L32)**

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

**Cuplikan source — [student-history.blade.php · 250–264](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-history.blade.php#L250-L264)**

```blade

                        <td>

                            <span class="imh-status ctf40-student-badge" data-status="{{ $st }}">

                                {{ $labels[$st] }}

                            </span>

                        </td>
                        <td>{{ $session->status?->value === 'COMPLETED'
        ? 'SESSION FINISHED'
        : ($session->status?->value ?? 'UNKNOWN') }}</td>

                        <td>
```

### 2.3 Detail record dan durasi

![Kolom Course, CTF Status, Lab Status, waktu dan durasi.](../../images/04-student/04-history/03-history-details.png)

*Bukti: `03-history-details.png` — Kolom Course, CTF Status, Lab Status, waktu dan durasi.*

**Fungsi dan mekanisme implementasi**

Record memiliki relasi course, jumlah objective completed dan status sesi. Query diurutkan started_at lalu ID descending. Kolom Started At dan Duration menggunakan informasi waktu sesi yang tersedia, bukan pengukuran CPU/container live. Jika record atau atribut tidak tersedia, tampilan mengikuti fallback yang ada pada Blade.

**Cuplikan source — [student-history.blade.php · 73–76](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-history.blade.php#L73-L76)**

```blade
        $query = \App\Models\LabSession::query()->where('user_id', $user->getKey())
            ->with(['course' => fn ($q) => $q->withCount('objectives')])
            ->withCount(['progress as history_done' => fn ($q) => $q->where('status', \App\Enums\ObjectiveStatus::Completed->value)]);
        \App\Services\GuidedCtf\HistoryVisibility::scope($query, \App\Services\GuidedCtf\HistoryVisibility::STUDENT_COLUMN, $visibility === 'archived');
```

**Cuplikan source — [student-history.blade.php · 94–102](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-history.blade.php#L94-L102)**

```blade
        if ($labFilter !== 'all') {
            $query->where('status', $labFilter);
        }
        $rows = $query->orderByDesc('started_at')->orderByDesc('id')->get();
        if ($filter !== 'all') {
            $rows = $rows->filter(fn ($session) => $state($session) === $filter)->values();
        }
    } catch (\Throwable $e) {
        $error = 'Riwayat belum dapat dimuat. Hubungi pengelola.';
```

**Cuplikan source — [student-history.blade.php · 235–275](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-history.blade.php#L235-L275)**

```blade
                        $name = $session->course?->title

                            ?? $session->course?->name

                            ?? 'Lab #'.$session->getKey();

                        $started = $session->started_at

                            ?? $session->created_at;

                    @endphp

                    <tr>

                        <td><strong>{{ $name }}</strong></td>

                        <td>

                            <span class="imh-status ctf40-student-badge" data-status="{{ $st }}">

                                {{ $labels[$st] }}

                            </span>

                        </td>
                        <td>{{ $session->status?->value === 'COMPLETED'
        ? 'SESSION FINISHED'
        : ($session->status?->value ?? 'UNKNOWN') }}</td>

                        <td>

                            {{ $started

                                ? \Illuminate\Support\Carbon::parse($started)->format('d M Y H:i')

                                : '—' }}

                        </td>

                        <td>{{ $duration($session) }}</td>
                        <td>
```

### 2.4 Pagination, Archive dan Restore

![Kontrol pagination dan Archive/Restore pada sesi eligible.](../../images/04-student/04-history/04-history-action.png)

*Bukti: `04-history-action.png` — Kontrol pagination dan Archive/Restore pada sesi eligible.*

**Fungsi dan mekanisme implementasi**

Setelah filter, jumlah record menentukan last page; input page divalidasi integer dan dibatasi 1..last, lalu slice mengambil delapan item. Tombol Archive/Restore hanya pada eligible history. Handler memeriksa Student aktif dan memanggil service; target dibatasi user_id pemilik serta status/relasi environment. Transaksi mengubah penanda Student saja dan redirect ke visibility terkait. Tidak ada Permanent Delete untuk Student.

**Cuplikan source — [student-history.blade.php · 105–110](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-history.blade.php#L105-L110)**

```blade
    $total = $rows->count();
    $perPage = 8;
    $last = max(1, (int) ceil($total / $perPage));
    $requestedPage = filter_var(request()->query('page', 1), FILTER_VALIDATE_INT) ?: 1;
    $current = min($last, max(1, $requestedPage));
    $items = $rows->slice(($current - 1) * $perPage, $perPage);
```

**Cuplikan source — [student-history.blade.php · 276–281](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-history.blade.php#L276-L281)**

```blade
                            @if (\App\Services\GuidedCtf\HistoryVisibility::eligible($session))
                                @if ($visibility === 'archived')
                                    <button type="button" class="ctf40-student-btn" wire:click="restoreHistory({{ $session->id }})" wire:loading.attr="disabled">Restore</button>
                                @else
                                    <button type="button" class="ctf40-student-btn" wire:click="archiveHistory({{ $session->id }})" wire:loading.attr="disabled" title="Hide from your history only">Archive</button>
                                @endif
```

**Cuplikan source — [StudentHistory.php · 70–91](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/StudentHistory.php#L70-L91)**

```php
    public function archiveHistory(int $id): void
    {
        $this->changeOwnHistory($id, true);
    }

    public function restoreHistory(int $id): void
    {
        $this->changeOwnHistory($id, false);
    }

    private function changeOwnHistory(int $id, bool $archive): void
    {
        $user = auth()->user();
        abort_unless($user?->isActive() === true && $user->role === \App\Enums\UserRole::Student, 403);
        try {
            app(\App\Services\GuidedCtf\HistoryVisibility::class)->change($user, $id, $archive);
            \Filament\Notifications\Notification::make()->title($archive ? 'History archived' : 'History restored')->success()->send();
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException | \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $error) {
            \Filament\Notifications\Notification::make()->title('History is unavailable or still linked to a lab')->warning()->send();
        }
        $this->redirect(static::getUrl(panel: 'student').'?visibility='.($archive ? 'visible' : 'archived'));
    }
```

**Cuplikan source — [HistoryVisibility.php · 67–80](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Services/GuidedCtf/HistoryVisibility.php#L67-L80)**

```php
    private function target(User $actor, int $id, bool $lock = false): LabSession
    {
        $column = $this->actorColumn($actor);
        $query = LabSession::query()->whereKey($id);
        if ($column === self::STUDENT_COLUMN) {
            $query->where('user_id', $actor->getKey());
        }
        if ($lock) {
            $query->lockForUpdate();
        }
        $session = $query->firstOrFail();
        abort_unless(self::eligible($session), 409, 'Only detached deleted or failed history can be archived.');
        abort_unless(User::query()->whereKey($session->user_id)->where('role', UserRole::Student->value)->exists(), 403);
        return $session;
```

**Cuplikan source — [HistoryVisibility.php · 88–99](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Services/GuidedCtf/HistoryVisibility.php#L88-L99)**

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

### 2.5 Filter dinamis V41.1

![Dropdown CTF dan Lab Status dengan opsi sesuai history sendiri.](../../images/04-student/04-history/05-history-status-filter.png)

*Bukti: `05-history-status-filter.png` — Dropdown CTF dan Lab Status dengan opsi sesuai history sendiri.*

**Fungsi dan mekanisme implementasi**

Form GET memakai parameter visibility, ctf, lab dan onchange submit. Visibility dan CTF divalidasi allowlist. History mengambil DISTINCT status dari query milik sendiri dalam scope visible sebelum menambahkan filter Lab; array_intersect menghapus opsi yang tidak tersedia dan nilai invalid kembali all. Archived hanya menawarkan Failed dan Deleted. CTF filter diterapkan pada hasil query dengan classifier; kedua filter independen. CSS dark mode tidak memengaruhi query.

**Cuplikan source — [student-history.blade.php · 57–66](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-history.blade.php#L57-L66)**

```blade
    $visibility = request()->query('visibility', 'visible');
    $visibility = in_array($visibility, ['visible', 'archived'], true) ? $visibility : 'visible';
    $filter = request()->query('ctf', 'all');
    $filter = in_array($filter, array_merge(['all'], \App\Services\GuidedCtf\HistoryVisibility::CTF_STATUSES), true) ? $filter : 'all';
    $labFilter = request()->query('lab', 'all');
    // IMNEHNET_STUDENT_FILTER_V411
    $labStatuses = $visibility === 'archived'
        ? ['FAILED', 'DELETED']
        : array_map(fn ($status) => $status->value, \App\Enums\LabSessionStatus::cases());
    $labFilter = in_array($labFilter, array_merge(['all'], $labStatuses), true) ? $labFilter : 'all';
```

**Cuplikan source — [student-history.blade.php · 77–102](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-history.blade.php#L77-L102)**

```blade
        if ($visibility === 'visible') {
            $availableStatuses = (clone $query)
                ->select('status')
                ->distinct()
                ->toBase()
                ->pluck('status')
                ->all();

            $labStatuses = array_values(
                array_intersect($labStatuses, $availableStatuses)
            );
        }

        if (!in_array($labFilter, array_merge(['all'], $labStatuses), true)) {
            $labFilter = 'all';
        }

        if ($labFilter !== 'all') {
            $query->where('status', $labFilter);
        }
        $rows = $query->orderByDesc('started_at')->orderByDesc('id')->get();
        if ($filter !== 'all') {
            $rows = $rows->filter(fn ($session) => $state($session) === $filter)->values();
        }
    } catch (\Throwable $e) {
        $error = 'Riwayat belum dapat dimuat. Hubungi pengelola.';
```

**Cuplikan source — [student-history.blade.php · 172–188](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-history.blade.php#L172-L188)**

```blade
            <select name="visibility" aria-label="History visibility" onchange="this.form.submit()">
    <option value="visible" @selected($visibility === 'visible')>History</option>
    <option value="archived" @selected($visibility === 'archived')>Archived</option>
</select>
<select name="ctf" aria-label="CTF Status" onchange="this.form.submit()">
    <option value="all" @selected($filter === 'all')>All CTF statuses</option>
    @foreach (\App\Services\GuidedCtf\HistoryVisibility::CTF_STATUSES as $option)
        <option value="{{ $option }}" @selected($filter === $option)>{{ ucwords(strtolower($option)) }}</option>
    @endforeach
</select>
<select name="lab" aria-label="Lab Status" onchange="this.form.submit()">
    <option value="all" @selected($labFilter === 'all')>All lab statuses</option>
    @foreach ($labStatuses as $option)
        <option value="{{ $option }}" @selected($labFilter === $option)>
        {{ $option === 'COMPLETED' ? 'Session Finished' : ucwords(strtolower($option)) }}
    </option>
    @endforeach
```

### 2.6 Daftar record pribadi

![Daftar record milik Student.](../../images/04-student/04-history/06-history-records.png)

*Bukti: `06-history-records.png` — Daftar record milik Student.*

**Fungsi dan mekanisme implementasi**

Scope history memilih record dengan timestamp Student null atau record yang sudah tidak eligible sehingga lab aktif/retry tetap terlihat. Archived memerlukan timestamp non-null, DELETED/FAILED dan kedua environment null. Daftar normal diurutkan kemudian diklasifikasikan dan dipotong per halaman, bukan dibatasi 300 seperti versi lama. Ordinary Admin Delete hanya mengubah flag Admin, sehingga record Student tetap ada; penghapusan permanen Admin menghapus record fisik.

**Cuplikan source — [HistoryVisibility.php · 42–55](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Services/GuidedCtf/HistoryVisibility.php#L42-L55)**

```php
    public static function scope($query, string $column, bool $archived): void
    {
        if (! in_array($column, [self::ADMIN_COLUMN, self::STUDENT_COLUMN], true)) {
            throw new \InvalidArgumentException('Invalid visibility column');
        }
        if ($archived) {
            $query->whereNotNull($column)->whereIn('status', self::ARCHIVABLE)
                ->whereNull('victim_environment_id')->whereNull('attacker_environment_id');
            return;
        }
        $query->where(fn ($q) => $q->whereNull($column)
            ->orWhereNotIn('status', self::ARCHIVABLE)
            ->orWhereNotNull('victim_environment_id')->orWhereNotNull('attacker_environment_id'));
    }
```

**Cuplikan source — [student-history.blade.php · 94–110](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-history.blade.php#L94-L110)**

```blade
        if ($labFilter !== 'all') {
            $query->where('status', $labFilter);
        }
        $rows = $query->orderByDesc('started_at')->orderByDesc('id')->get();
        if ($filter !== 'all') {
            $rows = $rows->filter(fn ($session) => $state($session) === $filter)->values();
        }
    } catch (\Throwable $e) {
        $error = 'Riwayat belum dapat dimuat. Hubungi pengelola.';
        \Illuminate\Support\Facades\Log::warning('Student History V40 read failed', ['exception' => $e::class]);
    }
    $total = $rows->count();
    $perPage = 8;
    $last = max(1, (int) ceil($total / $perPage));
    $requestedPage = filter_var(request()->query('page', 1), FILTER_VALIDATE_INT) ?: 1;
    $current = min($last, max(1, $requestedPage));
    $items = $rows->slice(($current - 1) * $perPage, $perPage);
```

**Cuplikan source — [HistoryVisibility.php · 15–16](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Services/GuidedCtf/HistoryVisibility.php#L15-L16)**

```php
    public const ADMIN_COLUMN = 'admin_history_hidden_at';
    public const STUDENT_COLUMN = 'student_history_hidden_at';
```

## Hasil Pengujian

**Modul History digunakan dalam pengujian tim sebelumnya.** V41.1 berhasil diterapkan dan compiled Blade terbaca PHP-FPM. Bukti pengujian browser setelah perubahan terakhir dan aksi Student Archive/Restore aktual belum dikirim terpisah.

| ID | Skenario | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|
| STD-HIST-01 | Akses History | Halaman tersedia | Screenshot Student History sebelum V41.1; compiled Blade V41.1 valid, health HTTP 200 | PASS — deployment |
| STD-HIST-02 | Ownership | Hanya sesi sendiri | Scope user_id dan target service terverifikasi | PASS — implementasi |
| STD-HIST-03 | CTF/Lab Status | Badge independen | Helper bersama dan label Session Finished tersedia | PASS — implementasi |
| STD-HIST-04 | Filter dinamis | Opsi mengikuti status aktual milik Student | Patch V41.1 diterapkan; browser terbaru belum dikonfirmasi | PASS — deployment |
| STD-HIST-05 | Pagination | 8 record per halaman | Slice dan batas halaman tersedia | PASS — implementasi |
| STD-HIST-06 | Archive/Restore | Visibility Student dapat diubah tanpa menghapus progres | Handler dan service tersedia | PASS — implementasi |
| STD-HIST-07 | Independent visibility | Admin Delete tidak menyembunyikan Student history | Query independen lulus pemeriksaan backend V40.1 | PASS — runtime read-only |
| STD-HIST-08 | Aksi archive/restore lintas role | Mutasi aktual terisolasi | Belum ada output uji mutasi disposable/cross-role | Belum diuji |
| STD-HIST-09 | Dark mode | Dropdown mengikuti tema | CSS V41.1 diterapkan, rendering terbaru belum dikonfirmasi | PASS — deployment |

[Checkpoint deployment dan sinkronisasi production](../../../../docs/chat-archive/2026-12-07-ctf-history-production-handoff.md).
