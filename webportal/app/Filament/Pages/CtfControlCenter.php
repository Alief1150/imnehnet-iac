<?php

namespace App\Filament\Pages;

use App\Enums\ObjectiveStatus;
use App\Models\Course;
use App\Models\LabSession;
use App\Models\Objective;
use App\Models\ObjectiveProgress;
use App\Models\User;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final class CtfControlCenter extends Page
{
    protected static ?string $navigationLabel = 'CTF Management';
    protected static ?string $title = 'CTF Management';
    protected static ?string $slug = 'ctf-management';
    protected static ?int $navigationSort = 1;
    protected static string|\UnitEnum|null $navigationGroup = 'GUIDED CTF';
    protected string $view = 'filament.pages.ctf-control-center';

    public string $search = '';
    public string $statusFilter = 'all';
    // IMNEHNET_HISTORY_V40
    public string $ctfStatusFilter = 'all';
    public string $historyVisibility = 'visible';

    #[\Livewire\Attributes\Locked]
    public ?int $pendingHistoryId = null;

    #[\Livewire\Attributes\Locked]
    public bool $pendingHistoryArchive = true;

    // IMNEHNET_V41_LITE
    #[\Livewire\Attributes\Locked]
    public bool $pendingHistoryPermanent = false;
    public string $courseFilter = 'all';
    public ?int $selectedSession = null;
    public string $viewMode = 'current';
    public int $historyPage = 1;
    public int $historyPerPage = 30;
    public string $inspectorTab = 'overview';
    public ?int $editingCourse = null;
    public string $courseTitle = '';
    public string $courseDifficulty = '';
    public string $courseSummary = '';
    public ?int $editingObjective = null;
    public string $objectiveTitle = '';
    public string $objectiveDescription = '';
    public string $objectiveHint = '';

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() === true;
    }

    // Memeriksa otorisasi Admin sebelum tindakan pengelolaan.
    private function ensureAdmin(): void
    {
        abort_unless(auth()->user()?->isAdmin() === true && auth()->user()?->isActive() === true, 403);
    }

    // Membuka detail sesi CTF yang dipilih.
    public function inspect(int $sessionId): void
    {
        $this->ensureAdmin();
        $this->selectedSession = LabSession::query()->whereKey($sessionId)->value('id');
        $this->inspectorTab = 'overview';
    }

    // Memilih course untuk diedit.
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

    // Memproses penyimpanan perubahan course.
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

    // Memilih objective untuk diedit.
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

    // Memproses penyimpanan perubahan objective.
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
    }

    // Membatalkan mode edit.
    public function cancelEdit(): void
    {
        $this->editingCourse = null;
        $this->editingObjective = null;
        $this->resetValidation();
    }

    // IMNEHNET_CTF_V3 — Read-only student monitoring; editing actions above remain unchanged.

    private function resetHistoryFiltersPage(): void
    {
        $this->ensureAdmin();
        $this->historyPage = 1;
        $this->selectedSession = null;
        $this->pendingHistoryId = null;
    }

    public function updatedCtfStatusFilter(): void
    {
        $this->resetHistoryFiltersPage();
        if (! in_array($this->ctfStatusFilter, \App\Services\GuidedCtf\HistoryVisibility::CTF_STATUSES, true)) {
            $this->ctfStatusFilter = 'all';
        }
    }

    public function updatedHistoryVisibility(): void
    {
        $this->resetHistoryFiltersPage();
        if (! in_array($this->historyVisibility, ['visible', 'archived'], true)) {
            $this->historyVisibility = 'visible';
        }
    }

    // Menghapus filter daftar sesi.
    public function clearSessionFilters(): void
    {
        $this->resetHistoryFiltersPage();
        $this->search = '';
        $this->statusFilter = 'all';
        $this->ctfStatusFilter = 'all';
        $this->courseFilter = 'all';
        $this->historyVisibility = 'visible';
    }

    public function updatedSearch(): void
    {
        $this->resetHistoryFiltersPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetHistoryFiltersPage();
    }

    public function updatedCourseFilter(): void
    {
        $this->resetHistoryFiltersPage();
    }

    // Mengubah mode tampilan CTF Management.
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

    // Memilih tab detail sesi.
    public function selectInspectorTab(string $tab): void
    {
        $this->ensureAdmin();
        abort_unless(in_array($tab, ['overview', 'assessment', 'diagnostics'], true), 422);
        $this->inspectorTab = $tab;
    }

    // Menutup panel detail sesi.
    public function closeInspector(): void
    {
        $this->selectedSession = null;
    }

    // Memperbarui data tampilan CTF Management.
    public function refreshDashboard(): void
    {
        $this->ensureAdmin();
        // Livewire polling requests a fresh render; data is read in dashboard().
    }


    // IMNEHNET_CTF_HISTORY_V35
    private function historyStatuses(): array
    {
        return ['COMPLETED', 'FAILED', 'DELETING', 'DELETED'];
    }


    // IMNEHNET_CTF_DELETE_FIX_V361
    public function deleteHistorySession(int $id): void
    {
        // Compatibility for an old browser tab: this can only open a modal.
        $this->requestHistoryChange($id, true);
    }

    private function notifyHistoryDeleteFailure(): void
    {
        \Filament\Notifications\Notification::make()
            ->title('History operation failed')
            ->danger()
            ->send();
    }

    // Memulai permintaan penghapusan permanen riwayat.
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

        try {
            \Illuminate\Support\Facades\Log::notice(
                'PERMANENT_DELETE_CTF_HISTORY',
                ['session_id' => $id, 'admin_id' => $actor->id]
            );

            app(\App\Services\ActivityLogService::class)->record(
                $actor,
                'PERMANENT_DELETE_CTF_HISTORY',
                $session,
                'success',
                'Permanently deleted archived CTF history.'
            );
        } catch (\Throwable $error) {
            report($error);
        }

        $this->historyPage = 1;

        \Filament\Notifications\Notification::make()
            ->title('History permanently deleted')
            ->success()
            ->send();
    }

    // Memulai permintaan pemulihan riwayat.
    public function requestHistoryRestore(int $id): void
    {
        $this->requestHistoryChange($id, false);
    }

    private function requestHistoryChange(int $id, bool $archive): void
    {
        $this->ensureAdmin();
        abort_unless($this->viewMode === 'history', 409);
        $this->pendingHistoryId = null;
        $this->pendingHistoryPermanent = false;
        try {
            app(\App\Services\GuidedCtf\HistoryVisibility::class)->preview(auth()->user(), $id);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException | \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $error) {
            \Filament\Notifications\Notification::make()->title('History is unavailable or still linked to a lab')->warning()->send();
            return;
        }
        $this->selectedSession = null;
        $this->pendingHistoryArchive = $archive;
        $this->pendingHistoryId = $id;
    }

    // Membatalkan perubahan riwayat.
    public function cancelHistoryChange(): void
    {
        $this->ensureAdmin();
        $this->pendingHistoryId = null;
    }

    // Memproses konfirmasi perubahan riwayat.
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

    public function updatedHistoryPerPage($value): void
    {
        $this->ensureAdmin();

        $value = (int) $value;
        $this->historyPerPage = in_array(
            $value, [10, 30, 50, 100], true
        ) ? $value : 30;

        $this->historyPage = 1;
    }

    // Berpindah ke halaman riwayat berikutnya.
    public function nextHistoryPage(): void
    {
        $this->ensureAdmin();
        $this->historyPage = min(1000000, $this->historyPage + 1);
    }

    // Berpindah ke halaman riwayat sebelumnya.
    public function previousHistoryPage(): void
    {
        $this->ensureAdmin();
        $this->historyPage = max(1, $this->historyPage - 1);
    }

    /** @return array<string, mixed> */
    // Menyiapkan data sesi, course, objective dan progres untuk tampilan Admin.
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
        $ready = 0;
        $working = 0;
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
        $progressCounts = ObjectiveProgress::query()
            ->whereIn('lab_session_id', $sessions->pluck('id')->all())
            ->where('status', ObjectiveStatus::Completed->value)
            ->selectRaw('lab_session_id, COUNT(*) AS qty')
            ->groupBy('lab_session_id')->pluck('qty', 'lab_session_id');
        $rows = $sessions->map(function ($session) use ($users, $courseMap, $progressCounts) {
            $total = (int) ($courseMap->get($session->course_id)?->objectives_count ?? 0);
            $done = (int) ($progressCounts->get($session->id) ?? 0);
            $status = $session->status?->value ?? 'UNKNOWN';
            $displayStatus = \App\Support\CtfCompletion::status(
                $done,
                $total,
                $status
            );
            return [
                'id' => $session->id,
                'history_can_archive' => \App\Services\GuidedCtf\HistoryVisibility::eligible($session),
                'student' => $users->get($session->user_id)?->name ?? 'Student unavailable',
                'email' => $users->get($session->user_id)?->email ?? '—',
                'course' => $courseMap->get($session->course_id)?->title ?? 'Course unavailable',
                'done' => $done,
                'total' => $total,
                'percent' => $total ? min(100, (int) round($done * 100 / $total)) : 0,
                'status' => $status,
                'display_status' => $displayStatus,
                'duration' => $session->durationSeconds(),
                'updated' => $session->updated_at?->diffForHumans() ?? '—',
            ];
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
}
