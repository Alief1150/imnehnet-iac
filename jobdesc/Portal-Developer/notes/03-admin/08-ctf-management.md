# 03.08 — Admin CTF Management

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot source 891d542](https://github.com/Alief1150/imnehnet-iac/commit/891d54256e4e6a687b16a769d81687e14a42a281) · uraian per gambar terbaru  
**Rute:** `/admin/ctf-management`

## 1. Fungsi dan alur

CTF Management mengawasi praktikum Student, progres objective, course dan riwayat sesi. CTF Status adalah pencapaian akademik; Lab Status adalah lifecycle sesi, bukan hasil CTF atau observed runtime Incus. Page Livewire membatasi aksi Admin aktif dan menggunakan polling 15 detik. Pengelolaan history tidak menjalankan provisioning.

## 2. Implementasi per gambar dan action

Cuplikan di bawah diambil langsung dari source production V41.1 yang telah disinkronkan; setiap gambar memiliki pembahasan fungsi, alur, validasi dan dampak tersendiri.

### 2.1 Overview dan KPI

![Ringkasan KPI dan tabel tujuh kolom.](../../images/03-admin/08-ctf-management/01-ctf-management-overview.png)

*Bukti: `01-ctf-management-overview.png` — Ringkasan KPI dan tabel tujuh kolom.*

**Fungsi dan mekanisme implementasi**

Dashboard mengumpulkan LabSession milik Student, course beserta jumlah objective, dan ObjectiveProgress berstatus Completed. Current Students menghitung user unik, Ready/In Progress menghitung sesi sesuai klasifikasi, Completed menghitung seluruh sesi yang memenuhi jumlah objective termasuk yang hanya diarsipkan. History dan Archived dihitung terpisah dengan scope Admin. Polling 15 detik memicu pembacaan ulang, tidak memulai atau menghentikan container.

**Cuplikan source — [CtfControlCenter.php · 409–425](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/CtfControlCenter.php#L409-L425)**

```php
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
        $allSessions = (clone $base)->get(['id', 'course_id', 'status']);
        $counts = ObjectiveProgress::query()
            ->whereIn('lab_session_id', $allSessions->pluck('id')->all())
            ->where('status', ObjectiveStatus::Completed->value)
            ->selectRaw('lab_session_id, COUNT(*) AS qty')
            ->groupBy('lab_session_id')->pluck('qty', 'lab_session_id');
```

**Cuplikan source — [CtfControlCenter.php · 428–475](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/CtfControlCenter.php#L428-L475)**

```php
        foreach ($current as $session) {
            $done = (int) ($counts->get($session->id) ?? 0);
            $total = (int) ($courseMap->get($session->course_id)?->objectives_count ?? 0);

            $ctfStatus = \App\Support\CtfCompletion::status(
                $done,
                $total,
                $session->status?->value ?? 'UNKNOWN'
            );

            if ($ctfStatus === 'IN PROGRESS') {
                $working++;
            } elseif (
                $ctfStatus === 'NOT STARTED'
                && in_array($session->status?->value, ['READY', 'RUNNING', 'STOPPED'], true)
            ) {
                $ready++;
            }
        }
        $completed = $allSessions->filter(
            function (LabSession $session) use ($courseMap, $counts): bool {
                $done = (int) ($counts->get($session->id) ?? 0);
                $total = (int) ($courseMap->get($session->course_id)?->objectives_count ?? 0);

                return \App\Support\CtfCompletion::status(
                    $done,
                    $total,
                    $session->status?->value ?? 'UNKNOWN'
                ) === 'COMPLETED';
            }
        )->count();

        $summary = [
            'current_students' => $current->pluck('user_id')->unique()->count(),
            'ready' => $ready,
            'in_progress' => $working,
            'completed' => $completed,
            'courses' => $courses->count(),
            'history' => (clone $base)->whereIn('status', $historyStatuses)->count(),
        ];

        $allowed = array_merge($currentStatuses, $historyStatuses);
        $visibleHistory = (clone $base)->whereIn('status', $historyStatuses);
        \App\Services\GuidedCtf\HistoryVisibility::scope($visibleHistory, \App\Services\GuidedCtf\HistoryVisibility::ADMIN_COLUMN, false);
        $summary['history'] = $visibleHistory->count();
        $archivedHistory = (clone $base)->whereIn('status', $historyStatuses);
        \App\Services\GuidedCtf\HistoryVisibility::scope($archivedHistory, \App\Services\GuidedCtf\HistoryVisibility::ADMIN_COLUMN, true);
        $summary['archived_history'] = $archivedHistory->count();
```

**Cuplikan source — [ctf-control-center.blade.php · 11–11](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/ctf-control-center.blade.php#L11-L11)**

```blade
        <div wire:poll.15s="refreshDashboard" class="space-y-4">
```

### 2.2 Current/History dan filter independen

![History dengan filter CTF Completed + Lab Deleted; pilihan History/Archived.](../../images/03-admin/08-ctf-management/02-ctf-current-history.png)

*Bukti: `02-ctf-current-history.png` — History dengan filter CTF Completed + Lab Deleted; pilihan History/Archived.*

**Fungsi dan mekanisme implementasi**

switchView mereset halaman, kedua filter status, visibility dan inspector. Blade membedakan pilihan lifecycle Current dan History; COMPLETED lifecycle dilabeli Session Finished tanpa mengubah enum. Search debounce 500 ms mencocokkan Student/email/course. CTF Status dihitung dari objective lalu menghasilkan daftar ID yang cocok, sedangkan Lab Status memfilter status database. Filter dikombinasikan sebelum pagination 10/30/50/100, default 30. Completed + Deleted valid karena pencapaian akademik tidak bergantung pada keberadaan lab.

**Cuplikan source — [CtfControlCenter.php · 191–202](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/CtfControlCenter.php#L191-L202)**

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

**Cuplikan source — [ctf-control-center.blade.php · 48–68](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/ctf-control-center.blade.php#L48-L68)**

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

**Cuplikan source — [CtfControlCenter.php · 477–522](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/CtfControlCenter.php#L477-L522)**

```php
        $query = (clone $base)->whereIn('status', $this->viewMode === 'history' ? $historyStatuses : $currentStatuses);
        if ($this->viewMode === 'history') {
            \App\Services\GuidedCtf\HistoryVisibility::scope($query, \App\Services\GuidedCtf\HistoryVisibility::ADMIN_COLUMN, $this->historyVisibility === 'archived');
        }
        if ($this->statusFilter !== 'all' && in_array($this->statusFilter, $allowed, true)) {
            $query->where('status', $this->statusFilter);
        }
        if ($this->courseFilter !== 'all' && ctype_digit($this->courseFilter)) {
            $query->where('course_id', (int) $this->courseFilter);
        }
        $search = trim($this->search);
        if ($search !== '') {
            $matchedUsers = $users->filter(fn ($u) => Str::contains(Str::lower($u->name.' '.$u->email), Str::lower($search)))->keys()->all();
            $matchedCourses = $courses->filter(fn ($c) => Str::contains(Str::lower($c->title), Str::lower($search)))->pluck('id')->all();
            $query->where(fn ($q) => $q->whereIn('user_id', $matchedUsers)->orWhereIn('course_id', $matchedCourses));
        }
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

### 2.3 Student Inspector

![Inspector sesi: overview, assessment, diagnostics.](../../images/03-admin/08-ctf-management/03-ctf-session-inspector.png)

*Bukti: `03-ctf-session-inspector.png` — Inspector sesi: overview, assessment, diagnostics.*

**Fungsi dan mekanisme implementasi**

Inspect memeriksa Admin aktif, memilih sesi dari ID, lalu mengatur tab overview. selectInspectorTab membatasi tab overview, assessment, diagnostics. dashboard() mengambil sesi milik Student dan memetakan progress berdasarkan objective_id; status kosong diberi LOCKED dan waktu completed_at menjadi event. Inspector bersifat pembacaan, tidak menjalankan validator challenge atau memodifikasi progress.

**Cuplikan source — [CtfControlCenter.php · 64–69](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/CtfControlCenter.php#L64-L69)**

```php
    public function inspect(int $sessionId): void
    {
        $this->ensureAdmin();
        $this->selectedSession = LabSession::query()->whereKey($sessionId)->value('id');
        $this->inspectorTab = 'overview';
    }
```

**Cuplikan source — [CtfControlCenter.php · 204–209](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/CtfControlCenter.php#L204-L209)**

```php
    public function selectInspectorTab(string $tab): void
    {
        $this->ensureAdmin();
        abort_unless(in_array($tab, ['overview', 'assessment', 'diagnostics'], true), 422);
        $this->inspectorTab = $tab;
    }
```

**Cuplikan source — [CtfControlCenter.php · 551–578](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/CtfControlCenter.php#L551-L578)**

```php
        });

        $rows = $rows->map(function (array $row): array {
            $row['ctf_filter_status'] = \App\Services\GuidedCtf\HistoryVisibility::fromRow($row);
            return $row;
        });
        $selected = $this->selectedSession ? (clone $base)->whereKey($this->selectedSession)->first() : null;
        $selectedUser = $selected ? $users->get($selected->user_id) : null;
        $selectedCourse = $selected ? $courseMap->get($selected->course_id) : null;
        $steps = collect();
        $events = collect();
        if ($selected && $selectedCourse) {
            $progress = ObjectiveProgress::query()->where('lab_session_id', $selected->id)->get()->keyBy('objective_id');
            $steps = $selectedCourse->objectives->map(function ($objective) use ($progress) {
                $record = $progress->get($objective->id);
                return [
                    'sequence' => $objective->sequence,
                    'title' => $objective->title,
                    'description' => $objective->description,
                    'hint' => $objective->hint,
                    'status' => $record?->status?->value ?? 'LOCKED',
                    'completed_at' => $record?->completed_at?->format('d M Y H:i') ?? null,
                ];
            });
            $events = $steps->filter(fn ($step) => $step['completed_at'] !== null)->values();
        }
        return compact('summary', 'courses', 'rows', 'matched', 'selected', 'selectedUser', 'selectedCourse', 'steps', 'events', 'currentPage', 'pageCount');
    }
```

**Cuplikan source — [ctf-inspector-v38.blade.php · 99–120](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/partials/ctf-inspector-v38.blade.php#L99-L120)**

```blade
                            <h2>Student Inspector</h2>
                            <p>
                                {{ $data['selectedUser']?->name ?? 'Student unavailable' }}
                                · {{ $data['selectedUser']?->email ?? '—' }}
                                · Session #{{ $session->id }}
                            </p>
                        </div>
                    </div>

                    <div class="ctf38-header-actions">
                        <span class="ctf38-status">{{ $status }}</span>

                        <button
                            type="button"
                            wire:click="closeInspector"
                            class="ctf38-close"
                        >
                            × Close
                        </button>
                    </div>
                </header>

```

### 2.4 Course dan Challenge Management

![Course dan daftar objective.](../../images/03-admin/08-ctf-management/04-ctf-course-objective.png)

*Bukti: `04-ctf-course-objective.png` — Course dan daftar objective.*

**Fungsi dan mekanisme implementasi**

Query Course memuat objectives_count sekaligus daftar objectives. Blade menggunakan data tersebut untuk merender kartu course, metadata, dan daftar challenge. Course editor dan objective editor merupakan aksi terpisah; keberadaan sesi pada course menjadi penentu status Locked pada objective. Tidak ada provisioning dari tampilan ini.

**Cuplikan source — [CtfControlCenter.php · 412–415](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/CtfControlCenter.php#L412-L415)**

```php
        $courses = Course::query()->withCount('objectives')->with('objectives')->orderBy('title')->get();
        $courseMap = $courses->keyBy('id');
        $studentIds = User::query()->where('role', \App\Enums\UserRole::Student->value)->pluck('id')->all();
        $users = User::query()->whereIn('id', $studentIds)->get(['id', 'name', 'email'])->keyBy('id');
```

**Cuplikan source — [ctf-control-center.blade.php · 222–253](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/ctf-control-center.blade.php#L222-L253)**

```blade
                    <form wire:submit="saveCourse" class="mt-3 space-y-3 rounded-lg border border-teal-500/30 p-3">
                        <h4 class="font-semibold">Edit Course</h4>
                        <label class="block text-xs">Title<input wire:model="courseTitle" required class="mt-1 w-full rounded-lg border p-2 dark:bg-gray-800" /></label>@error('courseTitle')<p class="text-xs text-red-500">{{ $message }}</p>@enderror
                        <label class="block text-xs">Difficulty<input wire:model="courseDifficulty" required class="mt-1 w-full rounded-lg border p-2 dark:bg-gray-800" /></label>@error('courseDifficulty')<p class="text-xs text-red-500">{{ $message }}</p>@enderror
                        <label class="block text-xs">Summary<textarea wire:model="courseSummary" rows="3" class="mt-1 w-full rounded-lg border p-2 dark:bg-gray-800"></textarea></label>@error('courseSummary')<p class="text-xs text-red-500">{{ $message }}</p>@enderror
                        <div class="flex gap-2"><button type="submit" class="rounded-lg bg-teal-600 px-4 py-2 text-xs text-white">Save Course</button><button type="button" wire:click="cancelEdit" class="rounded-lg border px-4 py-2 text-xs">Cancel</button></div>
                    </form>
                @endif
            </section>
            <section class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                <h3 class="font-bold"><span class="ctf32-heading-icon"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/></svg></span>Challenge Management</h3><p class="mb-3 text-xs text-gray-500">Objective editing remains locked for courses with session history.</p>
                @foreach ($data['courses'] as $course)
                    <div class="mb-2 rounded-lg border border-gray-200 p-3 dark:border-gray-700"><div class="mb-2 text-sm font-semibold">{{ $course->title }}</div>
                        @php($locked = \App\Models\LabSession::query()->where('course_id', $course->id)->exists())
                        @foreach ($course->objectives as $objective)
                            <div class="flex items-center justify-between gap-2 py-1 text-xs"><span>{{ $objective->sequence }}. {{ $objective->title }}</span>
                            @if (!$locked)<button wire:click="editObjective({{ $objective->id }})" class="font-semibold text-teal-600">Edit</button>@else<span class="text-gray-400">Locked</span>@endif</div>
                        @endforeach
                    </div>
                @endforeach
                @if ($editingObjective !== null)
                    <form wire:submit="saveObjective" class="space-y-3 rounded-lg border border-teal-500/30 p-3"><h4 class="font-semibold">Edit Challenge</h4>
                        <label class="block text-xs">Title<input wire:model="objectiveTitle" required class="mt-1 w-full rounded-lg border p-2 dark:bg-gray-800" /></label>@error('objectiveTitle')<p class="text-xs text-red-500">{{ $message }}</p>@enderror
                        <label class="block text-xs">Description<textarea wire:model="objectiveDescription" required rows="4" class="mt-1 w-full rounded-lg border p-2 dark:bg-gray-800"></textarea></label>@error('objectiveDescription')<p class="text-xs text-red-500">{{ $message }}</p>@enderror
                        <label class="block text-xs">Hint<textarea wire:model="objectiveHint" rows="2" class="mt-1 w-full rounded-lg border p-2 dark:bg-gray-800"></textarea></label>@error('objectiveHint')<p class="text-xs text-red-500">{{ $message }}</p>@enderror
                        <div class="flex gap-2"><button type="submit" class="rounded-lg bg-teal-600 px-4 py-2 text-xs text-white">Save Challenge</button><button type="button" wire:click="cancelEdit" class="rounded-lg border px-4 py-2 text-xs">Cancel</button></div>
                    </form>
                @endif
            </section>
        </div>

        {{-- IMNEHNET_INSPECTOR_V38 --}}
```

### 2.5 Edit Course

![Form Edit Course: Title, Difficulty, Summary.](../../images/03-admin/08-ctf-management/05-ctf-edit-course.png)

*Bukti: `05-ctf-edit-course.png` — Form Edit Course: Title, Difficulty, Summary.*

**Fungsi dan mekanisme implementasi**

editCourse mengambil record course berdasarkan ID setelah ensureAdmin dan mengisi field draft. saveCourse memvalidasi title, difficulty dan summary, mengecek ID edit, melakukan update tiga atribut, mengosongkan editingCourse dan mengirim notifikasi. Tidak mengubah konfigurasi lab, objective, flag ataupun validator. Screenshot form sebelum Save bukan bukti perubahan data.

**Cuplikan source — [CtfControlCenter.php · 71–99](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/CtfControlCenter.php#L71-L99)**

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

### 2.6 Challenge Locked

![Enam objective Locked pada course yang memiliki session history.](../../images/03-admin/08-ctf-management/06-ctf-challenge-locked.png)

*Bukti: `06-ctf-challenge-locked.png` — Enam objective Locked pada course yang memiliki session history.*

**Fungsi dan mekanisme implementasi**

Blade mengecek apakah terdapat LabSession pada course sebelum menampilkan tombol Edit objective atau label Locked. Backend editObjective dan saveObjective mengulangi pemeriksaan exists() sehingga manipulasi UI tidak membuka editor. HTTP 409 menolak perubahan ketika history masih ada, melindungi konsistensi objective dengan progress peserta. Jika seluruh history benar-benar dihapus, kondisi exists() dapat berubah.

**Cuplikan source — [ctf-control-center.blade.php · 235–241](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/ctf-control-center.blade.php#L235-L241)**

```blade
                        @php($locked = \App\Models\LabSession::query()->where('course_id', $course->id)->exists())
                        @foreach ($course->objectives as $objective)
                            <div class="flex items-center justify-between gap-2 py-1 text-xs"><span>{{ $objective->sequence }}. {{ $objective->title }}</span>
                            @if (!$locked)<button wire:click="editObjective({{ $objective->id }})" class="font-semibold text-teal-600">Edit</button>@else<span class="text-gray-400">Locked</span>@endif</div>
                        @endforeach
                    </div>
                @endforeach
```

**Cuplikan source — [CtfControlCenter.php · 101–111](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/CtfControlCenter.php#L101-L111)**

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

**Cuplikan source — [CtfControlCenter.php · 113–130](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/CtfControlCenter.php#L113-L130)**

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
            'title' => $data['objectiveTitle'],
            'description' => $data['objectiveDescription'],
            'hint' => $data['objectiveHint'],
        ]);
        $this->editingObjective = null;
        \Filament\Notifications\Notification::make()->title('Challenge updated')->success()->send();
```

### 2.7 Delete, Archive, Restore dan Permanent Delete

![Popup Permanent Delete dari Archived; ambil sebelum konfirmasi dan Cancel.](../../images/03-admin/08-ctf-management/07-ctf-history-delete.png)

*Bukti: `07-ctf-history-delete.png` — Popup Permanent Delete dari Archived; ambil sebelum konfirmasi dan Cancel.*

**Fungsi dan mekanisme implementasi**

Delete biasa membuka dialog kemudian HistoryVisibility::change mengubah hanya admin_history_hidden_at; Student memakai student_history_hidden_at. Eligibility hanya DELETED/FAILED dengan kedua environment null. Restore mengosongkan timestamp. Permanent Delete hanya tersedia pada Archived, membuka dialog yang sama tanpa password; locked ID dan flag konfirmasi membatasi manipulasi state. Confirm memeriksa Admin aktif, mode, timestamp archive dan eligibility kembali dalam transaksi row lock sebelum delete. Sesi dan progress terkait melalui cascade hilang dari kedua panel; audit dicoba setelah transaksi dan tidak bersifat atomic lintas database. Cancel tidak menghapus record. Jangan confirm hanya untuk screenshot.

**Cuplikan source — [HistoryVisibility.php · 13–16](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Services/GuidedCtf/HistoryVisibility.php#L13-L16)**

```php
    public const CTF_STATUSES = ['NOT STARTED', 'IN PROGRESS', 'COMPLETED', 'INCOMPLETE', 'NEEDS ATTENTION'];
    public const ARCHIVABLE = ['DELETED', 'FAILED'];
    public const ADMIN_COLUMN = 'admin_history_hidden_at';
    public const STUDENT_COLUMN = 'student_history_hidden_at';
```

**Cuplikan source — [HistoryVisibility.php · 34–39](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Services/GuidedCtf/HistoryVisibility.php#L34-L39)**

```php
    public static function eligible(LabSession $session): bool
    {
        return in_array($session->status?->value, self::ARCHIVABLE, true)
            && $session->victim_environment_id === null
            && $session->attacker_environment_id === null;
    }
```

**Cuplikan source — [HistoryVisibility.php · 88–113](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Services/GuidedCtf/HistoryVisibility.php#L88-L113)**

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
        if ($session === null) {
            return;
        }
        $action = $archive ? 'ARCHIVE_CTF_HISTORY' : 'RESTORE_CTF_HISTORY';
        $description = ($archive ? 'Archived' : 'Restored').' history in '.($column === self::ADMIN_COLUMN ? 'Admin' : 'Student').' view only.';
        // The portal audit DB is separate from the infrastructure DB. A logging
        // failure must not be reported as an unsuccessful visibility update.
        Log::notice($action, ['session_id' => $id, 'actor_id' => $actor->getKey(), 'scope' => $column]);
        try {
            app(ActivityLogService::class)->record($actor, $action, $session, 'success', $description);
        } catch (\Throwable $error) {
            Log::warning('CTF history activity log write failed', ['session_id' => $id, 'action' => $action, 'exception' => $error::class]);
        }
    }
```

**Cuplikan source — [ctf-control-center.blade.php · 136–154](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/ctf-control-center.blade.php#L136-L154)**

```blade
@if (
    $viewMode === 'history' &&
    in_array($row['status'], ['DELETED', 'FAILED'], true)
)
    @if ($row['history_can_archive'])
        @if ($historyVisibility === 'archived')
            <button type="button" wire:click="requestHistoryRestore({{ $row['id'] }})" wire:loading.attr="disabled" class="ctf40-btn">Restore</button>
            <button type="button"
                wire:click="requestPermanentDelete({{ $row['id'] }})"
                wire:loading.attr="disabled"
                class="ctf40-btn ctf40-danger">
                Permanent Delete
            </button>
        @else
            <button type="button" wire:click="deleteHistorySession({{ $row['id'] }})" wire:loading.attr="disabled" class="ctf40-btn ctf40-danger" title="Remove from Admin list only">Delete</button>
        @endif
    @endif
@endif

```

**Cuplikan source — [ctf-control-center.blade.php · 255–282](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/ctf-control-center.blade.php#L255-L282)**

```blade
    {{-- IMNEHNET_HISTORY_V40 --}}
    @if ($pendingHistoryId !== null)
        @teleport('body')
            <dialog wire:key="ctf40-dialog-{{ $pendingHistoryId }}-{{ (int) $pendingHistoryArchive }}"
                class="ctf40-dialog" x-data x-init="$el.showModal()"
                x-on:cancel.prevent="$wire.cancelHistoryChange()"
                aria-labelledby="ctf40-dialog-title" aria-describedby="ctf40-dialog-desc">
                <h3 id="ctf40-dialog-title">{{ $pendingHistoryPermanent ? 'Permanently delete history?' : ($pendingHistoryArchive ? 'Remove CTF history?' : 'Restore CTF history?') }}</h3>
                <p class="ctf40-muted">Session #{{ $pendingHistoryId }}</p>
                <p id="ctf40-dialog-desc">
    @if ($pendingHistoryPermanent)
        This will permanently delete the session, including Student history and objective progress.
    @else
                    {{ $pendingHistoryArchive ? 'This removes the record from the Admin history list only. The student history, objective progress and lab records are preserved.' : 'The record will appear in Admin History again. Student visibility will not change.' }}
    @endif
                </p>
                <p class="ctf40-note">{{ $pendingHistoryPermanent ? 'Warning: This action cannot be undone.' : ($pendingHistoryArchive ? 'You can restore this record from Archived.' : 'Only the Admin archive flag will change.') }}</p>
                <div class="ctf40-dialog-actions">
                    <button autofocus type="button" wire:click="cancelHistoryChange" wire:loading.attr="disabled" wire:target="confirmHistoryChange" class="ctf40-btn">Cancel</button>
                    <button type="button" wire:click="confirmHistoryChange" wire:loading.attr="disabled" wire:target="confirmHistoryChange" class="ctf40-btn {{ ($pendingHistoryPermanent || $pendingHistoryArchive) ? 'ctf40-solid-danger' : 'ctf40-solid' }}">
                        <span wire:loading.remove wire:target="confirmHistoryChange">{{ $pendingHistoryPermanent ? 'Delete permanently' : ($pendingHistoryArchive ? 'Remove from Admin' : 'Restore history') }}</span>
                        <span wire:loading wire:target="confirmHistoryChange">Processing...</span>
                    </button>
                </div>
            </dialog>
        @endteleport
    @endif

```

**Cuplikan source — [CtfControlCenter.php · 245–300](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/CtfControlCenter.php#L245-L300)**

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

    private function permanentlyDeleteArchivedHistory(int $id): void
    {
        $this->ensureAdmin();

        abort_unless(
            $this->viewMode === 'history'
            && $this->historyVisibility === 'archived',
            409
        );

        $actor = auth()->user();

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

**Cuplikan source — [CtfControlCenter.php · 355–382](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/CtfControlCenter.php#L355-L382)**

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
    }
```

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
