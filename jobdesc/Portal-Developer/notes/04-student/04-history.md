# 04.04 — Student History

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source production:** 7 Desember 2026 · [V41.1 / commit 891d542](https://github.com/Alief1150/imnehnet-iac/commit/891d54256e4e6a687b16a769d81687e14a42a281)  
**Rute:** `/student/history`

## 1. Fungsi dan alur

Student History menampilkan sesi milik akun Student aktif, dengan CTF Status dan Lab Status independen, pilihan History/Archived, serta Archive/Restore pribadi. Filter menggunakan form GET; aksi archive/restore menggunakan Livewire. Student tidak memiliki Permanent Delete. Admin Delete biasa tidak memengaruhi visibility Student; Permanent Delete Admin menghapus sesi pada kedua panel.

## 2. Implementasi per komponen UI

### 2.1 Overview dan riwayat record

![Halaman Lab History lengkap.](../../images/04-student/04-history/01-history-overview.png)

*Bukti: `01-history-overview.png` — Halaman Lab History lengkap..*

![Kolom Course, CTF Status, Lab Status, waktu dan durasi.](../../images/04-student/04-history/03-history-details.png)

*Bukti: `03-history-details.png` — Kolom Course, CTF Status, Lab Status, waktu dan durasi..*

![Daftar record milik Student.](../../images/04-student/04-history/06-history-records.png)

*Bukti: `06-history-records.png` — Daftar record milik Student..*

Page memeriksa panel student dan akun aktif. Blade memeriksa role Student, membatasi query user_id, eager load course beserta jumlah objective dan menghitung objective completed sebagai history_done. Scope visibility memakai student_history_hidden_at. Jika gagal, pesan error generik ditampilkan dan exception class dicatat.

**Cuplikan source** — [student-history.blade.php · 71–76](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-history.blade.php#L71-L76)

```php
    try {
        abort_unless($user?->isActive() === true && $user->role === \App\Enums\UserRole::Student, 403);
        $query = \App\Models\LabSession::query()->where('user_id', $user->getKey())
            ->with(['course' => fn ($q) => $q->withCount('objectives')])
            ->withCount(['progress as history_done' => fn ($q) => $q->where('status', \App\Enums\ObjectiveStatus::Completed->value)]);
        \App\Services\GuidedCtf\HistoryVisibility::scope($query, \App\Services\GuidedCtf\HistoryVisibility::STUDENT_COLUMN, $visibility === 'archived');
```

**Source pendukung:** [StudentHistory.php · 57–65](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/StudentHistory.php#L57-L65) · [student-history.blade.php · 53–110](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-history.blade.php#L53-L110).

### 2.2 Status dan filter dinamis

![Badge CTF Status dan Lab Status yang terpisah.](../../images/04-student/04-history/02-history-status.png)

*Bukti: `02-history-status.png` — Badge CTF Status dan Lab Status yang terpisah..*

![Dropdown CTF dan Lab Status dengan opsi sesuai history sendiri.](../../images/04-student/04-history/05-history-status-filter.png)

*Bukti: `05-history-status-filter.png` — Dropdown CTF dan Lab Status dengan opsi sesuai history sendiri..*

Query parameter ctf, lab dan visibility divalidasi. History normal mengambil DISTINCT status milik Student pada scope visible sebelum filter Lab; pilihan yang tidak tersedia dikembalikan ke all. Archived membatasi opsi Failed dan Deleted. Nilai database COMPLETED ditampilkan Session Finished. CTF Status memakai CtfCompletion yang sama dengan Admin sehingga Deleted dengan 6/6 tetap Completed; Deleted yang belum selesai menjadi Incomplete. Dropdown dark mode memiliki styling tersendiri.

**Cuplikan source** — [student-history.blade.php · 57–70](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-history.blade.php#L57-L70)

```php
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
    $rows = collect();
    $error = null;
    $state = fn ($session) => \App\Services\GuidedCtf\HistoryVisibility::classify((int) $session->history_done, (int) ($session->course?->objectives_count ?? 0), $session->status?->value ?? 'UNKNOWN');
    $labels = array_combine(\App\Services\GuidedCtf\HistoryVisibility::CTF_STATUSES, \App\Services\GuidedCtf\HistoryVisibility::CTF_STATUSES);
```

**Cuplikan source** — [student-history.blade.php · 77–102](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-history.blade.php#L77-L102)

```php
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

**Cuplikan source** — [CtfCompletion.php · 14–31](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Support/CtfCompletion.php#L14-L31)

```php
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
```

**Source pendukung:** [student-history.blade.php · 172–188](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-history.blade.php#L172-L188) · [student-history.blade.php · 250–264](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-history.blade.php#L250-L264) · [HistoryVisibility.php · 18–21](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Services/GuidedCtf/HistoryVisibility.php#L18-L21).

### 2.3 Pagination, Archive dan Restore

![Kontrol pagination dan Archive/Restore pada sesi eligible.](../../images/04-student/04-history/04-history-action.png)

*Bukti: `04-history-action.png` — Kontrol pagination dan Archive/Restore pada sesi eligible..*

Query diurutkan started_at dan id descending; filter CTF dijalankan pada collection, kemudian pagination 8 per halaman. Tidak ada lagi limit 300 dari versi lama; semua hasil yang cocok dimuat sehingga volume data besar perlu dipantau. Archive dan Restore memanggil shared service yang membatasi Student aktif, user_id pemilik dan detached DELETED/FAILED. Perubahan timestamp visibility tidak menghapus data akademik dan tidak mengubah lifecycle atau updated_at. Redirect mengembalikan ke History atau Archived. Tidak ada operasi container.

**Cuplikan source** — [student-history.blade.php · 105–110](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-history.blade.php#L105-L110)

```php
    $total = $rows->count();
    $perPage = 8;
    $last = max(1, (int) ceil($total / $perPage));
    $requestedPage = filter_var(request()->query('page', 1), FILTER_VALIDATE_INT) ?: 1;
    $current = min($last, max(1, $requestedPage));
    $items = $rows->slice(($current - 1) * $perPage, $perPage);
```

**Cuplikan source** — [StudentHistory.php · 70–91](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/StudentHistory.php#L70-L91)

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

**Cuplikan source** — [HistoryVisibility.php · 67–80](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Services/GuidedCtf/HistoryVisibility.php#L67-L80)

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

**Source pendukung:** [HistoryVisibility.php · 42–55](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Services/GuidedCtf/HistoryVisibility.php#L42-L55) · [HistoryVisibility.php · 88–113](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Services/GuidedCtf/HistoryVisibility.php#L88-L113) · [student-history.blade.php · 276–281](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/student-history.blade.php#L276-L281) · [2026_12_07_160000_add_independent_history_visibility.php · 9–24](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/database/migrations/2026_12_07_160000_add_independent_history_visibility.php#L9-L24).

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
