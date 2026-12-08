# 04.01 — Student Dashboard

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot source 891d542](https://github.com/Alief1150/imnehnet-iac/commit/891d54256e4e6a687b16a769d81687e14a42a281) · uraian per gambar terbaru  
**Rute:** `/student`

## 1. Fungsi dan alur

Dashboard Student menyajikan ringkasan lab, progress CTF, akumulasi waktu dan aktivitas milik akun yang sedang login. StudentDashboard::dashboardData mengambil data LabSession dan TerminalSession, Blade merender kartu, chart dan tiga riwayat terbaru. Tidak menggunakan inventory global Admin untuk statistik pribadi.

## 2. Implementasi per gambar dan action

Cuplikan source asli ditautkan ke snapshot GitHub. Setiap gambar memiliki pembahasan fungsi, alur, validasi dan dampak tersendiri.

### 2.1 Dashboard overview

![Halaman Dashboard Student.](../../images/04-student/01-dashboard/01-dashboard-overview.png)

*Bukti: `01-dashboard-overview.png` — Halaman Dashboard Student.*

**Fungsi dan mekanisme implementasi**

dashboardData menentukan user dari auth()->id; jika tidak ada user, data kosong yang terstruktur dikembalikan. Query LabSession dibatasi pemilik, lalu course, progress, durasi, chart dan history disusun untuk Blade. Statistik Student tidak memakai inventory global Admin. Halaman ini bersifat observasi.

**Cuplikan source — [StudentDashboard.php · 51–70](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/StudentDashboard.php#L51-L70)**

```php
    public function dashboardData(): array
    {
        $uid = auth()->id();
        $days = collect(range(6, 0))->map(fn ($i) => now()->startOfDay()->subDays($i));
        $empty = [
            'total' => 0, 'active' => 0, 'completed' => 0, 'objectives' => 0,
            'hours' => 0, 'activity' => array_fill(0, 7, 0),
            'usage' => array_fill(0, 7, 0), 'history' => collect(),
            'days' => $days->map(fn ($day) => $day->format('D'))->all(),
            'course_name' => 'Web Server Breach',
        ];
        if (! $uid) {
            return $empty;
        }

        $sessions = LabSession::query()->where('user_id', $uid)
            ->with('course')->orderByDesc('id')->get();
        $active = $sessions->filter(fn ($s) => in_array(
            $s->status?->value ?? $s->status, ['READY', 'RUNNING'], true
        ))->count();
```

**Cuplikan source — [student-dashboard.blade.php · 52–64](https://github.com/Alief1150/imnehnet-iac/blob/aeee724d1eeee9ff41fc9b84807e3a83a629caed/webportal/resources/views/filament/pages/student-dashboard.blade.php#L52-L64)**

```blade
            <section class="im-v4-welcome"><span class="im-v4-welcome-icon">{!! $svg('sun') !!}</span><div><h1>Welcome back, {{ $user?->name ?? 'Student' }}!</h1><p>Continue your cybersecurity learning journey.</p></div></section>
            <section class="im-v4-stats" aria-label="Your lab statistics">
                <article class="card im-v4-stat"><span class="im-v4-stat-icon teal">{!! $svg('server') !!}</span><p>Total Labs</p><strong>{{ $d['total'] }}</strong><small>Aktif &amp; sudah dihapus</small></article>
                <article class="card im-v4-stat"><span class="im-v4-stat-icon blue">{!! $svg('activity') !!}</span><p>Active Lab</p><strong>{{ $d['active'] }}</strong><small>{{ $d['active'] > 0 ? 'Running / Ready' : 'No active labs' }}</small></article>
                <article class="card im-v4-stat"><span class="im-v4-stat-icon violet">{!! $svg('circle-check') !!}</span><p>CTF Progress</p><strong>{{ $completed }} / {{ $objectives }}</strong><small>{{ $d['course_name'] }} · latest attempt</small></article>
                <article class="card im-v4-stat"><span class="im-v4-stat-icon amber">{!! $svg('clock') !!}</span><p>Total Lab Time</p><strong id="imnehnet-lab-time-v3" data-seconds="{{ (int) ($d['lab_time_seconds'] ?? 0) }}" data-live="{{ (int) ($d['lab_time_active_count'] ?? 0) }}">{{ intdiv(max(0, (int) ($d['lab_time_seconds'] ?? 0)), 60) }}</strong><small>Akumulasi waktu lab</small></article>
            </section>
            <div class="im-v4-section-head"><h2>Usage Statistics</h2><span class="im-v4-period badge">Last 7 Days</span></div>
            <section class="im-v4-charts" aria-label="Usage charts">
                <article class="card im-v4-chart"><h3>Lab Session Activity (Daily)</h3><div class="im-v4-chart-area" id="im-v4-activity" aria-label="Activity in the last 7 days"></div></article>
                <article class="card im-v4-chart"><h3>Pentest Objective Progress</h3><div class="im-v4-chart-area" id="im-v4-completion" aria-label="Completed objectives"></div><p class="im-v4-chart-caption">{{ $completed }} / {{ $objectives }} objectives</p></article>
                <article class="card im-v4-chart"><h3>Pentest Terminal Usage (Hours)</h3><div class="im-v4-chart-area" id="im-v4-usage" aria-label="Usage hours in the last 7 days"></div></article>
            </section>
```

### 2.2 Kartu statistik pribadi

![Total Labs, Active Lab, CTF Progress dan Total Lab Time.](../../images/04-student/01-dashboard/02-dashboard-main.png)

*Bukti: `02-dashboard-main.png` — Total Labs, Active Lab, CTF Progress dan Total Lab Time.*

**Fungsi dan mekanisme implementasi**

Total Labs menghitung sesi milik akun; Active Lab menghitung READY/RUNNING, bukan pemeriksaan fisik Incus. CTF Progress menghitung objective Completed dari attempt terbaru dibanding total course; Total Lab Time mengakumulasi interval sesi, menggunakan now untuk sesi aktif bila sesuai. Blade menampilkan hasil agregasi, bukan nilai input browser.

**Cuplikan source — [StudentDashboard.php · 66–85](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/StudentDashboard.php#L66-L85)**

```php
        $sessions = LabSession::query()->where('user_id', $uid)
            ->with('course')->orderByDesc('id')->get();
        $active = $sessions->filter(fn ($s) => in_array(
            $s->status?->value ?? $s->status, ['READY', 'RUNNING'], true
        ))->count();

        // The course is identified by its persisted slug, not by session count.
        // Prefer the student's most recent course, otherwise use the MVP course.
        $course = $sessions->first()?->course
            ?? \App\Models\Course::webServerBreach();
        $courseSessions = $course
            ? $sessions->where('course_id', $course->id)
            : collect();
        $latestAttempt = $courseSessions->first();
        $objectives = $course?->objectives()->count() ?? 0;
        $completed = $latestAttempt
            ? min($objectives, $latestAttempt->progress()
                ->where('status', \App\Enums\ObjectiveStatus::Completed->value)
                ->count())
            : 0;
```

**Cuplikan source — [StudentDashboard.php · 132–154](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/StudentDashboard.php#L132-L154)**

```php
                    if ($until->greaterThan($from)) {
                        $usageSeconds[$i] += $from->diffInSeconds($until);
                    }
                }
            }
        }

                // IMNEHNET_LAB_TIME_V3: authoritative aggregate for dashboard display.
        // CLOSED sessions without completed_at are excluded (no reliable end time).
        $labTimeSeconds = 0;
        $labTimeActiveCount = 0;
        foreach ($sessions as $timeSession) {
            if (! $timeSession->started_at) {
                continue;
            }
            $timeStatus = $timeSession->status?->value ?? (string) $timeSession->status;
            if ($timeSession->completed_at) {
                $labTimeSeconds += max(0, (int) $timeSession->started_at->diffInSeconds($timeSession->completed_at));
            } elseif (in_array($timeStatus, ['READY', 'RUNNING'], true)) {
                $labTimeSeconds += max(0, (int) $timeSession->started_at->diffInSeconds(now()));
                $labTimeActiveCount++;
            }
        }
```

**Cuplikan source — [student-dashboard.blade.php · 52–58](https://github.com/Alief1150/imnehnet-iac/blob/aeee724d1eeee9ff41fc9b84807e3a83a629caed/webportal/resources/views/filament/pages/student-dashboard.blade.php#L52-L58)**

```blade
            <section class="im-v4-welcome"><span class="im-v4-welcome-icon">{!! $svg('sun') !!}</span><div><h1>Welcome back, {{ $user?->name ?? 'Student' }}!</h1><p>Continue your cybersecurity learning journey.</p></div></section>
            <section class="im-v4-stats" aria-label="Your lab statistics">
                <article class="card im-v4-stat"><span class="im-v4-stat-icon teal">{!! $svg('server') !!}</span><p>Total Labs</p><strong>{{ $d['total'] }}</strong><small>Aktif &amp; sudah dihapus</small></article>
                <article class="card im-v4-stat"><span class="im-v4-stat-icon blue">{!! $svg('activity') !!}</span><p>Active Lab</p><strong>{{ $d['active'] }}</strong><small>{{ $d['active'] > 0 ? 'Running / Ready' : 'No active labs' }}</small></article>
                <article class="card im-v4-stat"><span class="im-v4-stat-icon violet">{!! $svg('circle-check') !!}</span><p>CTF Progress</p><strong>{{ $completed }} / {{ $objectives }}</strong><small>{{ $d['course_name'] }} · latest attempt</small></article>
                <article class="card im-v4-stat"><span class="im-v4-stat-icon amber">{!! $svg('clock') !!}</span><p>Total Lab Time</p><strong id="imnehnet-lab-time-v3" data-seconds="{{ (int) ($d['lab_time_seconds'] ?? 0) }}" data-live="{{ (int) ($d['lab_time_active_count'] ?? 0) }}">{{ intdiv(max(0, (int) ($d['lab_time_seconds'] ?? 0)), 60) }}</strong><small>Akumulasi waktu lab</small></article>
            </section>
```

### 2.3 Interaksi Lihat Semua

![Lihat Semua atau navigasi aktivitas.](../../images/04-student/01-dashboard/03-dashboard-interaction.png)

*Bukti: `03-dashboard-interaction.png` — Lihat Semua atau navigasi aktivitas.*

**Fungsi dan mekanisme implementasi**

Pada patch V42 (8 Desember 2026), tautan Lihat Semua di bagian History diarahkan ke `/student/history`, bukan lagi `/student/my-labs`. Blade menggunakan helper `url()` untuk membentuk alamat tujuan pada atribut `href`; klik menjalankan navigasi HTTP GET menuju route `filament.student.pages.history` (StudentHistory). Ini bukan handler Livewire dan tidak mengubah status sesi, database, maupun runtime container. Student History memiliki guard dan scope akun sendiri serta filter CTF/Lab Status dan History/Archived. Perubahan terbatas pada satu URL di baris 65; route, lint compiled Blade sebagai www-data, dan health HTTP 200 telah diverifikasi operator. Pengujian klik pada browser terautentikasi masih menunggu konfirmasi.

**Cuplikan source — [student-dashboard.blade.php · 65–76](https://github.com/Alief1150/imnehnet-iac/blob/aeee724d1eeee9ff41fc9b84807e3a83a629caed/webportal/resources/views/filament/pages/student-dashboard.blade.php#L65-L76)**

```blade
            <section class="im-v4-history" id="im-v4-history"><div class="im-v4-section-head"><div><h2>History</h2><p class="im-v4-history-sub">Tiga sesi lab terbaru</p></div><a href="{{ url('/student/history') }}" class="im-v4-see-all">Lihat Semua {!! $svg('arrow-right') !!}</a></div>
                <div class="im-v4-table-wrap"><table class="table im-v4-table"><thead><tr><th>Course</th><th>Status</th><th>Started At</th><th>Duration</th></tr></thead><tbody>
                    @forelse($d['history']->take(3) as $session)
                        @php $status = $session->status?->value ?? (string) $session->status; $seconds = $session->durationSeconds(); $duration = $seconds === null ? '—' : sprintf('%02d:%02d:%02d', intdiv((int)$seconds,3600), intdiv((int)$seconds%3600,60), (int)$seconds%60); @endphp
                        <tr><td>{{ $session->course?->title ?? 'Lab Session #' . $session->id }}</td><td><span class="badge im-v4-status" data-status="{{ $status }}">{{ ucwords(strtolower(str_replace('_', ' ', $status))) }}</span></td><td>{{ $session->started_at?->format('d M Y H:i') ?? 'Not started' }}</td><td>{{ $duration }}</td></tr>
                    @empty<tr><td colspan="4">Belum ada riwayat sesi lab.</td></tr>@endforelse
                </tbody></table></div>
                <div class="im-v4-history-cards">
                    @forelse($d['history']->take(3) as $session)
                        @php $status = $session->status?->value ?? (string) $session->status; $seconds = $session->durationSeconds(); @endphp
                        <article class="card im-v4-history-card"><div><strong>{{ $session->course?->title ?? 'Lab Session #' . $session->id }}</strong><span class="badge im-v4-status" data-status="{{ $status }}">{{ ucwords(strtolower(str_replace('_',' ',$status))) }}</span></div><p>{{ $seconds === null ? '—' : sprintf('%02d:%02d:%02d', intdiv((int)$seconds,3600), intdiv((int)$seconds%3600,60), (int)$seconds%60) }}</p><small>Started at · {{ $session->started_at?->format('d M Y H:i') ?? 'Not started' }}</small></article>
                    @empty<p class="im-v4-empty">Belum ada riwayat sesi lab.</p>@endforelse
```

### 2.4 Detail riwayat sesi

![Detail tabel/riwayat sesi di Dashboard.](../../images/04-student/01-dashboard/04-dashboard-detail.png)

*Bukti: `04-dashboard-detail.png` — Detail tabel/riwayat sesi di Dashboard.*

**Fungsi dan mekanisme implementasi**

Backend membentuk history dari sesi akun dan memetakan course, status, waktu mulai serta durasi. Blade menampilkan tiga record pertama; nilai durasi yang tidak tersedia diberi fallback. Status tersebut adalah status record sesi, bukan observed runtime terkini. Tidak ada Delete dari kartu ini.

**Cuplikan source — [StudentDashboard.php · 155–168](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/StudentDashboard.php#L155-L168)**

```php

return [
            'total' => $sessions->count(),
            'lab_time_seconds' => $labTimeSeconds,
            'lab_time_active_count' => $labTimeActiveCount, 'active' => $active,
            'completed' => $completed, 'objectives' => $objectives,
            'hours' => round($totalSeconds / 3600, 1),
            'activity' => $activity,
            'usage' => array_map(fn ($seconds) => round($seconds / 3600, 2), $usageSeconds),
            'history' => $sessions->take(10),
            'days' => $empty['days'],
            'course_name' => $course?->title ?? 'Web Server Breach',
        ];
    }
```

**Cuplikan source — [student-dashboard.blade.php · 65–76](https://github.com/Alief1150/imnehnet-iac/blob/aeee724d1eeee9ff41fc9b84807e3a83a629caed/webportal/resources/views/filament/pages/student-dashboard.blade.php#L65-L76)**

```blade
            <section class="im-v4-history" id="im-v4-history"><div class="im-v4-section-head"><div><h2>History</h2><p class="im-v4-history-sub">Tiga sesi lab terbaru</p></div><a href="{{ url('/student/history') }}" class="im-v4-see-all">Lihat Semua {!! $svg('arrow-right') !!}</a></div>
                <div class="im-v4-table-wrap"><table class="table im-v4-table"><thead><tr><th>Course</th><th>Status</th><th>Started At</th><th>Duration</th></tr></thead><tbody>
                    @forelse($d['history']->take(3) as $session)
                        @php $status = $session->status?->value ?? (string) $session->status; $seconds = $session->durationSeconds(); $duration = $seconds === null ? '—' : sprintf('%02d:%02d:%02d', intdiv((int)$seconds,3600), intdiv((int)$seconds%3600,60), (int)$seconds%60); @endphp
                        <tr><td>{{ $session->course?->title ?? 'Lab Session #' . $session->id }}</td><td><span class="badge im-v4-status" data-status="{{ $status }}">{{ ucwords(strtolower(str_replace('_', ' ', $status))) }}</span></td><td>{{ $session->started_at?->format('d M Y H:i') ?? 'Not started' }}</td><td>{{ $duration }}</td></tr>
                    @empty<tr><td colspan="4">Belum ada riwayat sesi lab.</td></tr>@endforelse
                </tbody></table></div>
                <div class="im-v4-history-cards">
                    @forelse($d['history']->take(3) as $session)
                        @php $status = $session->status?->value ?? (string) $session->status; $seconds = $session->durationSeconds(); @endphp
                        <article class="card im-v4-history-card"><div><strong>{{ $session->course?->title ?? 'Lab Session #' . $session->id }}</strong><span class="badge im-v4-status" data-status="{{ $status }}">{{ ucwords(strtolower(str_replace('_',' ',$status))) }}</span></div><p>{{ $seconds === null ? '—' : sprintf('%02d:%02d:%02d', intdiv((int)$seconds,3600), intdiv((int)$seconds%3600,60), (int)$seconds%60) }}</p><small>Started at · {{ $session->started_at?->format('d M Y H:i') ?? 'Not started' }}</small></article>
                    @empty<p class="im-v4-empty">Belum ada riwayat sesi lab.</p>@endforelse
```

### 2.5 Usage Statistics

![Seluruh kelompok chart tujuh hari.](../../images/04-student/01-dashboard/05-usage-statistics.png)

*Bukti: `05-usage-statistics.png` — Seluruh kelompok chart tujuh hari.*

**Fungsi dan mekanisme implementasi**

Backend menyusun tujuh tanggal termasuk hari ini dan enam hari sebelumnya. Setiap dataset menggunakan sumber yang sesuai: sesi dimulai, objective attempt terbaru, dan interval terminal. Blade menampilkan chart pada satu kelompok; grafik harian berbeda dari agregasi total kartu. Angka nol bermakna tidak ada record yang masuk hitungan, bukan otomatis error.

**Cuplikan source — [StudentDashboard.php · 88–111](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/StudentDashboard.php#L88-L111)**

```php
        $activity = array_fill(0, 7, 0);
        foreach ($sessions as $session) {
            if (! $session->started_at) {
                continue;
            }
            foreach ($days as $i => $day) {
                if ($session->started_at->isSameDay($day)) {
                    $activity[$i]++;
                    break;
                }
            }
        }

        // Terminal activity is the closest existing evidence of active pentesting.
        // Do not treat a provisioned but idle VM as hours of usage.
        $usageSeconds = array_fill(0, 7, 0);
        $totalSeconds = 0;
        $environmentIds = $sessions->pluck('attacker_environment_id')
            ->filter()->unique()->values()->all();
        if ($environmentIds) {
            $terminals = \App\Models\TerminalSession::query()
                ->where('user_id', $uid)
                ->whereIn('lab_environment_id', $environmentIds)
                ->get(['created_at', 'closed_at', 'expires_at']);
```

**Cuplikan source — [student-dashboard.blade.php · 59–64](https://github.com/Alief1150/imnehnet-iac/blob/aeee724d1eeee9ff41fc9b84807e3a83a629caed/webportal/resources/views/filament/pages/student-dashboard.blade.php#L59-L64)**

```blade
            <div class="im-v4-section-head"><h2>Usage Statistics</h2><span class="im-v4-period badge">Last 7 Days</span></div>
            <section class="im-v4-charts" aria-label="Usage charts">
                <article class="card im-v4-chart"><h3>Lab Session Activity (Daily)</h3><div class="im-v4-chart-area" id="im-v4-activity" aria-label="Activity in the last 7 days"></div></article>
                <article class="card im-v4-chart"><h3>Pentest Objective Progress</h3><div class="im-v4-chart-area" id="im-v4-completion" aria-label="Completed objectives"></div><p class="im-v4-chart-caption">{{ $completed }} / {{ $objectives }} objectives</p></article>
                <article class="card im-v4-chart"><h3>Pentest Terminal Usage (Hours)</h3><div class="im-v4-chart-area" id="im-v4-usage" aria-label="Usage hours in the last 7 days"></div></article>
            </section>
```

### 2.6 Lab Session Activity harian

![Lab Session Activity (Daily).](../../images/04-student/01-dashboard/06-lab-session-activity.png)

*Bukti: `06-lab-session-activity.png` — Lab Session Activity (Daily).*

**Fungsi dan mekanisme implementasi**

Untuk setiap hari pada jendela tujuh hari, jumlah sesi dihitung dari started_at pada tanggal tersebut. Sesi tanpa waktu mulai tidak dihitung; satu sesi yang berlangsung beberapa hari tidak otomatis menambah setiap hari. Dataset ini merupakan jumlah sesi mulai, bukan durasi atau CPU.

**Cuplikan source — [StudentDashboard.php · 88–99](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/StudentDashboard.php#L88-L99)**

```php
        $activity = array_fill(0, 7, 0);
        foreach ($sessions as $session) {
            if (! $session->started_at) {
                continue;
            }
            foreach ($days as $i => $day) {
                if ($session->started_at->isSameDay($day)) {
                    $activity[$i]++;
                    break;
                }
            }
        }
```

**Cuplikan source — [student-dashboard.blade.php · 59–64](https://github.com/Alief1150/imnehnet-iac/blob/aeee724d1eeee9ff41fc9b84807e3a83a629caed/webportal/resources/views/filament/pages/student-dashboard.blade.php#L59-L64)**

```blade
            <div class="im-v4-section-head"><h2>Usage Statistics</h2><span class="im-v4-period badge">Last 7 Days</span></div>
            <section class="im-v4-charts" aria-label="Usage charts">
                <article class="card im-v4-chart"><h3>Lab Session Activity (Daily)</h3><div class="im-v4-chart-area" id="im-v4-activity" aria-label="Activity in the last 7 days"></div></article>
                <article class="card im-v4-chart"><h3>Pentest Objective Progress</h3><div class="im-v4-chart-area" id="im-v4-completion" aria-label="Completed objectives"></div><p class="im-v4-chart-caption">{{ $completed }} / {{ $objectives }} objectives</p></article>
                <article class="card im-v4-chart"><h3>Pentest Terminal Usage (Hours)</h3><div class="im-v4-chart-area" id="im-v4-usage" aria-label="Usage hours in the last 7 days"></div></article>
            </section>
```

### 2.7 Pentest Objective Progress

![Grafik objective Completed dibanding total.](../../images/04-student/01-dashboard/07-pentest-objective-progress.png)

*Bukti: `07-pentest-objective-progress.png` — Grafik objective Completed dibanding total.*

**Fungsi dan mekanisme implementasi**

Progress dibentuk dari jumlah objective Completed dan total objective course terkait attempt terbaru. Jumlah completed dibatasi agar tidak melebihi total. Grafik membandingkan dua angka tersebut; tidak mengukur tingkat keamanan target atau jumlah container. Sesi lain tidak dicampur ke progres attempt ini.

**Cuplikan source — [StudentDashboard.php · 76–85](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/StudentDashboard.php#L76-L85)**

```php
        $courseSessions = $course
            ? $sessions->where('course_id', $course->id)
            : collect();
        $latestAttempt = $courseSessions->first();
        $objectives = $course?->objectives()->count() ?? 0;
        $completed = $latestAttempt
            ? min($objectives, $latestAttempt->progress()
                ->where('status', \App\Enums\ObjectiveStatus::Completed->value)
                ->count())
            : 0;
```

**Cuplikan source — [StudentDashboard.php · 105–111](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/StudentDashboard.php#L105-L111)**

```php
        $environmentIds = $sessions->pluck('attacker_environment_id')
            ->filter()->unique()->values()->all();
        if ($environmentIds) {
            $terminals = \App\Models\TerminalSession::query()
                ->where('user_id', $uid)
                ->whereIn('lab_environment_id', $environmentIds)
                ->get(['created_at', 'closed_at', 'expires_at']);
```

**Cuplikan source — [student-dashboard.blade.php · 62–62](https://github.com/Alief1150/imnehnet-iac/blob/aeee724d1eeee9ff41fc9b84807e3a83a629caed/webportal/resources/views/filament/pages/student-dashboard.blade.php#L62-L62)**

```blade
                <article class="card im-v4-chart"><h3>Pentest Objective Progress</h3><div class="im-v4-chart-area" id="im-v4-completion" aria-label="Completed objectives"></div><p class="im-v4-chart-caption">{{ $completed }} / {{ $objectives }} objectives</p></article>
```

### 2.8 Pentest Terminal Usage

![Grafik jam penggunaan terminal per hari.](../../images/04-student/01-dashboard/08-pentest-terminal-usage.png)

*Bukti: `08-pentest-terminal-usage.png` — Grafik jam penggunaan terminal per hari.*

**Fungsi dan mekanisme implementasi**

Query terminal dibatasi user serta attacker environment yang berasal dari sesi mereka. Interval memakai closed_at atau expires_at, dibatasi now; backend menghitung bagian interval yang bertumpang tindih dengan setiap hari lalu mengubah detik ke jam. Ini waktu sesi terminal tercatat, bukan waktu mengetik atau utilisasi CPU.

**Cuplikan source — [StudentDashboard.php · 102–134](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/StudentDashboard.php#L102-L134)**

```php
        // Do not treat a provisioned but idle VM as hours of usage.
        $usageSeconds = array_fill(0, 7, 0);
        $totalSeconds = 0;
        $environmentIds = $sessions->pluck('attacker_environment_id')
            ->filter()->unique()->values()->all();
        if ($environmentIds) {
            $terminals = \App\Models\TerminalSession::query()
                ->where('user_id', $uid)
                ->whereIn('lab_environment_id', $environmentIds)
                ->get(['created_at', 'closed_at', 'expires_at']);
            foreach ($terminals as $terminal) {
                $start = $terminal->created_at;
                if (! $start) {
                    continue;
                }
                $end = $terminal->closed_at ?? $terminal->expires_at;
                if (! $end) {
                    continue;
                }
                if ($end->isFuture()) {
                    $end = now();
                }
                if ($end->lessThanOrEqualTo($start)) {
                    continue;
                }
                $totalSeconds += $start->diffInSeconds($end);
                foreach ($days as $i => $day) {
                    $dayEnd = $day->copy()->addDay();
                    $from = $start->greaterThan($day) ? $start : $day;
                    $until = $end->lessThan($dayEnd) ? $end : $dayEnd;
                    if ($until->greaterThan($from)) {
                        $usageSeconds[$i] += $from->diffInSeconds($until);
                    }
```

**Cuplikan source — [student-dashboard.blade.php · 63–63](https://github.com/Alief1150/imnehnet-iac/blob/aeee724d1eeee9ff41fc9b84807e3a83a629caed/webportal/resources/views/filament/pages/student-dashboard.blade.php#L63-L63)**

```blade
                <article class="card im-v4-chart"><h3>Pentest Terminal Usage (Hours)</h3><div class="im-v4-chart-area" id="im-v4-usage" aria-label="Usage hours in the last 7 days"></div></article>
```

## Pembaruan V42 — navigasi History (8 Desember 2026)

[Source production yang disinkronkan](https://github.com/Alief1150/imnehnet-iac/commit/aeee724d1eeee9ff41fc9b84807e3a83a629caed). SHA-256 sebelum patch `b9482a82a82c11ead29db6ca516853adcbcd0720d172edc095f9dd25915c37d5`; sesudah patch `3feea24c954b310b2a11dcc490a82b7bab19b01a99bed50f0625a3a497018536`. Kedua checksum dicocokkan dengan source repository. Backup server: `~/imnehnet-backups/dashboard-v42-20261208-095923/original.blade.php`. Tidak ada migration atau perubahan backend.

## Hasil Pengujian

**Pengujian fungsional bersama tim: PASS.** Dashboard praktikum berhasil ditampilkan.

### Rincian pemeriksaan per fitur

| ID | Skenario | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|
| STD-DASH-01 | Akses Dashboard | Route /student tersedia. | Route dan dashboardData() lolos pemeriksaan. | PASS — implementasi |
| STD-DASH-02 | Statistik pribadi | Query dibatasi ke akun yang login. | User scope terverifikasi. | PASS — implementasi |
| STD-DASH-03 | Aktivitas sesi | Grafik mengelompokkan sesi menurut tanggal. | Agregasi harian tersedia pada source. | PASS — implementasi |
| STD-DASH-04 | Progress CTF | Objective selesai dihitung dari attempt terbaru. | Query progress dan pemetaan grafik tersedia. | PASS — implementasi |
| STD-DASH-05 | Terminal Usage | Durasi terminal dihitung dari sesi pengguna. | Query dan perhitungan durasi terverifikasi pada source. | PASS — implementasi |
| STD-DASH-06 | Recent History | Riwayat sesi pribadi ditampilkan. | Binding data history dan navigasi tersedia. | PASS — implementasi |
| STD-DASH-07 | Navigasi History V42 | Lihat Semua menuju /student/history. | Route GET/HEAD tersedia; source baris 65 diperbarui, compiled Blade lint/readable sebagai www-data, /up HTTP 200; klik browser belum dikonfirmasi. | PASS — deployment; browser pending |

PASS — implementasi: pemeriksaan route, binding, handler atau source. PASS — runtime: hasil eksekusi yang tercatat. [Rekap pengujian tim dan bukti teknis](../evidence/2026-12-07-portal-source-audit.md).
