# 04.01 - Student Dashboard

- **Proyek:** IMNEHNET - Lab as a Service
- **PIC:** Septihadi Malik (Portal Developer)
- **Versi:** V4.3.4
- **Tanggal:** 8 Desember 2026
- **Source:** [f6c960e](https://github.com/Alief1150/imnehnet-iac/commit/f6c960e6bc718d2e99be36a896952aee16945aaf)
- **Rute:** `/student`

## 1. Fungsi dan alur

Dashboard menampilkan statistik personal, progress CTF, durasi aktif, grafik penggunaan dan riwayat praktikum.

> Referensi screenshot dipertahankan. Screenshot akan diperbarui sesuai tampilan terbaru.

## 2. Implementasi per gambar dan action

### 2.1 Dashboard overview

![Halaman Dashboard Student.](../../images/04-student/01-dashboard/01-dashboard-overview.png)

**Fungsi dan mekanisme implementasi**

Dashboard mengambil statistik praktikum berdasarkan akun Student yang sedang login.

**Cuplikan source: [StudentDashboard.php L52-L86](https://github.com/Alief1150/imnehnet-iac/blob/67a539a112ffab422fdd2cdee46064ea824254da/webportal/app/Filament/Pages/StudentDashboard.php#L52-L86)**

```php
    public function dashboardData(): array
    {
        // Identitas pengguna berasal dari sesi autentikasi, bukan parameter dari browser.
        $uid = auth()->id();
        // Gunakan WIB untuk batas periode statistik; timestamp dipakai untuk perhitungan durasi.
        $now = now('Asia/Jakarta')->toImmutable();
        $nowTs = $now->getTimestamp();

        // Ambil hanya riwayat lab milik Student yang sedang login, dengan attempt terbaru di urutan pertama.
        $sessions = $uid
            ? LabSession::query()
                ->where('user_id', $uid)
                ->with('course')
                ->orderByDesc('id')
                ->get()
            : collect();

        // Hitung lab yang berstatus READY atau RUNNING untuk kartu Active Lab.
        $active = $sessions->filter(
            fn ($s) => in_array(
                $s->status?->value ?? $s->status,
                ['READY', 'RUNNING'],
                true
            )
        )->count();

        // Preserve existing latest-attempt objective semantics.
        $course = $uid
            ? ($sessions->first()?->course
                ?? \App\Models\Course::webServerBreach())
            : null;

        // Pilih attempt terakhir pada course terkait agar progres tidak tercampur dengan attempt lama.
        $latestAttempt = $course
            ? $sessions->where('course_id', $course->id)->first()
```

**Cuplikan source: [student-dashboard.blade.php L104-L172](https://github.com/Alief1150/imnehnet-iac/blob/67a539a112ffab422fdd2cdee46064ea824254da/webportal/resources/views/filament/pages/student-dashboard.blade.php#L104-L172)**

```blade
                <article class="card im-v4-stat"><span class="im-v4-stat-icon teal">{!! $svg('server') !!}</span><p>Total Labs</p><strong>{{ $d['total'] }}</strong><small>Aktif &amp; sudah dihapus</small></article>
                <article class="card im-v4-stat"><span class="im-v4-stat-icon blue">{!! $svg('activity') !!}</span><p>Active Lab</p><strong>{{ $d['active'] }}</strong><small>{{ $d['active'] > 0 ? 'Running / Ready' : 'No active labs' }}</small></article>
                <article class="card im-v4-stat"><span class="im-v4-stat-icon violet">{!! $svg('circle-check') !!}</span><p>CTF Progress</p><strong>{{ $completed }} / {{ $objectives }}</strong><small>{{ $d['course_name'] }} · latest attempt</small></article>
                {{-- Kartu timer menyinkronkan status server setiap tiga detik ketika terlihat; Alpine memperbarui detik secara lokal. --}}
                <article class="card im-v4-stat" wire:poll.3s.visible>
                    <span class="im-v4-stat-icon amber">{!! $svg('clock') !!}</span>
                    <p>Total Lab Time</p>
                    <strong
                        id="imnehnet-lab-time-v43"
                        x-data="{
                            seconds: 0,
                            running: false,
                            available: true,
                            started: 0,
                            interval: null,
                            observer: null,
                            sync() {
                                this.available = this.$el.dataset.available === '1';
                                this.seconds = Number(this.$el.dataset.seconds) || 0;
                                this.running = this.$el.dataset.live === '1';
                                this.started = performance.now();
                            },
                            display() {
                                if (!this.available) return 'Unavailable';
                                const elapsed = this.running
                                    ? Math.floor((performance.now() - this.started) / 1000)
                                    : 0;
                                const total = Math.max(0, this.seconds + elapsed);
                                const h = Math.floor(total / 3600);
                                const m = Math.floor(total / 60) % 60;
                                const s = total % 60;
                                const pad = n => String(n).padStart(2, '0');
                                return (h ? h + 'h ' : '') + pad(m) + 'm ' + pad(s) + 's';
                            },
                            init() {
                                this.sync();
                                this.interval = setInterval(() => {
                                    this.$el.textContent = this.display();
                                }, 200);
                                this.observer = new MutationObserver(() => {
                                    this.sync();
                                    this.$el.textContent = this.display();
                                });
                                this.observer.observe(this.$el, {
                                    attributes: true,
                                    attributeFilter: [
                                        'data-seconds',
                                        'data-live',
                                        'data-available',
                                        'data-sync'
                                    ]
                                });
                            },
                            destroy() {
                                clearInterval(this.interval);
                                this.observer?.disconnect();
                            }
                        }"
                        data-seconds="{{ $labSeconds ?? 0 }}"
                        data-live="{{ $d['lab_time_live'] ? 1 : 0 }}"
                        data-available="{{ $labSeconds !== null ? 1 : 0 }}"
                        data-sync="{{ now()->getTimestamp() }}"
                    >{{ $labTimeDisplay }}</strong>
                    <small>{{ $d['lab_time_label'] }}</small>
                </article>
            </section>
            <div class="im-v4-section-head"><h2>Usage Statistics</h2></div>
            {{-- Grafik dikelola JavaScript; wire:ignore mencegah Livewire mengganti DOM grafik. --}}
            <section class="im-v4-charts" aria-label="Usage charts" wire:ignore>
```

### 2.2 Kartu statistik pribadi

![Total Labs, Active Lab, CTF Progress dan Total Lab Time.](../../images/04-student/01-dashboard/02-dashboard-main.png)

**Fungsi dan mekanisme implementasi**

Total Labs dan Active Lab dihitung dari sesi pengguna. CTF Progress menggunakan attempt terbaru. Total Lab Time menggunakan durasi aktif sesi terbaru, bukan akumulasi seluruh attempt. Timer berhenti saat Stopped dan dilanjutkan saat Resume. V4.3.3 memisahkan durasi sebelum penyelesaian CTF dari penggunaan lab setelah CTF; keduanya dijumlahkan pada Dashboard, sedangkan durasi hasil CTF tetap dibekukan. Tampilan diperbarui melalui ticker lokal setiap detik dan polling backend setiap 3 detik.

**Cuplikan source: [StudentDashboard.php L104-L149](https://github.com/Alief1150/imnehnet-iac/blob/67a539a112ffab422fdd2cdee46064ea824254da/webportal/app/Filament/Pages/StudentDashboard.php#L104-L149)**

```php
        // IMNEHNET_PERSISTENT_LAB_TIMER_V432
        // Kartu Total Lab Time mengikuti sesi terbaru, bukan penjumlahan seluruh riwayat.
        $current = $sessions->first();
        $currentStatus = $current?->status?->value;

        $labTimeSeconds = 0;
        $labTimeLabel = 'No current lab';

        if (in_array(
            $currentStatus,
            ['READY', 'RUNNING', 'STOPPED', 'COMPLETED'],
            true
        )) {
            $labTimeSeconds = $current->dashboardActiveDurationSeconds($nowTs);

            // Pilih label berdasarkan ketersediaan durasi, status daya, dan aktivitas setelah CTF.
            $labTimeLabel = match (true) {
                $labTimeSeconds === null
                    => 'Session duration unavailable',
                $currentStatus === 'STOPPED'
                    => 'Session paused',
                $current->post_completion_started_at !== null
                    => 'Active lab time after CTF',
                (int) $current->post_completion_active_seconds > 0
                    => 'Recorded lab usage after CTF',
                (bool) $current->active_duration_partial
                    => 'Partial time since timer upgrade',
                $current->active_duration_seconds === null
                    => 'Legacy recorded elapsed time',
                $current->completed_at !== null
                    => 'CTF duration recorded',
                default
                    => 'Current active lab time',
            };
        } elseif (in_array(
            $currentStatus,
            ['CREATING', 'PROVISIONING', 'CONFIGURING', 'RESETTING'],
            true
        )) {
            $labTimeLabel = 'Preparing lab session';
        }

        // Calendar buckets use WIB without changing database timezone.
        // Week berisi tujuh hari terakhir, Month hari berjalan, dan Year bulan berjalan dalam tahun ini.
        $definitions = [
            'week' => [
```

**Cuplikan source: [LabSession.php L224-L282](https://github.com/Alief1150/imnehnet-iac/blob/67a539a112ffab422fdd2cdee46064ea824254da/webportal/app/Models/LabSession.php#L224-L282)**

```php
    // Catat interval aktif sebelum CTF selesai dan akumulasikan durasi ketika status berhenti.
    public function syncActiveTimer(
        ?\Carbon\CarbonInterface $at = null
    ): void {
        $at ??= now();

        $status = $this->status?->value;
        $previous = $this->getRawOriginal('status');

        $running = in_array(
            $status, ['READY', 'RUNNING'], true
        ) && $this->completed_at === null;

        if (
            !$this->exists ||
            ($previous === 'RESETTING' && $status === 'READY')
        ) {
            $this->active_duration_seconds = 0;
            $this->active_duration_partial = false;
            $this->active_started_at = $running ? $at : null;
            return;
        }

        if (!$this->isDirty(['status', 'completed_at'])) {
            return;
        }

        if ($this->active_duration_seconds === null) {
            if ($running) {
                $this->active_duration_seconds = 0;
                $this->active_duration_partial = true;
                $this->active_started_at = $at;
            }
            return;
        }

        if (!$running && $this->active_started_at) {
            $end = $at->getTimestamp();

            if ($this->completed_at) {
                $end = min(
                    $end,
                    $this->completed_at->getTimestamp()
                );
            }

            $this->active_duration_seconds += max(
                0,
                $end - $this->active_started_at->getTimestamp()
            );

            $this->active_started_at = null;
        }

        if ($running && !$this->active_started_at) {
            $this->active_started_at = $at;
        }
    }

```

**Cuplikan source: [LabSession.php L283-L319](https://github.com/Alief1150/imnehnet-iac/blob/67a539a112ffab422fdd2cdee46064ea824254da/webportal/app/Models/LabSession.php#L283-L319)**

```php
    // Hitung durasi dasar dari akumulasi tersimpan dan interval aktif yang belum ditutup.
    public function activeDurationSeconds(
        ?int $nowTimestamp = null
    ): ?int {
        if ($this->active_duration_seconds === null) {
            if (!$this->started_at || !$this->completed_at) {
                return null;
            }

            return max(
                0,
                $this->completed_at->getTimestamp()
                - $this->started_at->getTimestamp()
            );
        }

        $seconds = max(0, (int) $this->active_duration_seconds);

        if (
            $this->active_started_at &&
            !$this->completed_at &&
            in_array(
                $this->status?->value,
                ['READY', 'RUNNING'],
                true
            )
        ) {
            $seconds += max(
                0,
                ($nowTimestamp ?? now()->getTimestamp())
                - $this->active_started_at->getTimestamp()
            );
        }

        return $seconds;
    }

```

**Cuplikan source: [student-dashboard.blade.php L108-L169](https://github.com/Alief1150/imnehnet-iac/blob/67a539a112ffab422fdd2cdee46064ea824254da/webportal/resources/views/filament/pages/student-dashboard.blade.php#L108-L169)**

```blade
                <article class="card im-v4-stat" wire:poll.3s.visible>
                    <span class="im-v4-stat-icon amber">{!! $svg('clock') !!}</span>
                    <p>Total Lab Time</p>
                    <strong
                        id="imnehnet-lab-time-v43"
                        x-data="{
                            seconds: 0,
                            running: false,
                            available: true,
                            started: 0,
                            interval: null,
                            observer: null,
                            sync() {
                                this.available = this.$el.dataset.available === '1';
                                this.seconds = Number(this.$el.dataset.seconds) || 0;
                                this.running = this.$el.dataset.live === '1';
                                this.started = performance.now();
                            },
                            display() {
                                if (!this.available) return 'Unavailable';
                                const elapsed = this.running
                                    ? Math.floor((performance.now() - this.started) / 1000)
                                    : 0;
                                const total = Math.max(0, this.seconds + elapsed);
                                const h = Math.floor(total / 3600);
                                const m = Math.floor(total / 60) % 60;
                                const s = total % 60;
                                const pad = n => String(n).padStart(2, '0');
                                return (h ? h + 'h ' : '') + pad(m) + 'm ' + pad(s) + 's';
                            },
                            init() {
                                this.sync();
                                this.interval = setInterval(() => {
                                    this.$el.textContent = this.display();
                                }, 200);
                                this.observer = new MutationObserver(() => {
                                    this.sync();
                                    this.$el.textContent = this.display();
                                });
                                this.observer.observe(this.$el, {
                                    attributes: true,
                                    attributeFilter: [
                                        'data-seconds',
                                        'data-live',
                                        'data-available',
                                        'data-sync'
                                    ]
                                });
                            },
                            destroy() {
                                clearInterval(this.interval);
                                this.observer?.disconnect();
                            }
                        }"
                        data-seconds="{{ $labSeconds ?? 0 }}"
                        data-live="{{ $d['lab_time_live'] ? 1 : 0 }}"
                        data-available="{{ $labSeconds !== null ? 1 : 0 }}"
                        data-sync="{{ now()->getTimestamp() }}"
                    >{{ $labTimeDisplay }}</strong>
                    <small>{{ $d['lab_time_label'] }}</small>
                </article>
            </section>
```

### 2.3 Interaksi Lihat Semua

![Lihat Semua atau navigasi aktivitas.](../../images/04-student/01-dashboard/03-dashboard-interaction.png)

**Fungsi dan mekanisme implementasi**

Tautan Lihat Semua mengarahkan Student ke halaman History melalui route /student/history.

**Cuplikan source: [student-dashboard.blade.php L197-L197](https://github.com/Alief1150/imnehnet-iac/blob/67a539a112ffab422fdd2cdee46064ea824254da/webportal/resources/views/filament/pages/student-dashboard.blade.php#L197-L197)**

```blade
            <section class="im-v4-history" id="im-v4-history"><div class="im-v4-section-head"><div><h2>History</h2><p class="im-v4-history-sub">Tiga sesi lab terbaru</p></div><a href="{{ url('/student/history') }}" class="im-v4-see-all">Lihat Semua {!! $svg('arrow-right') !!}</a></div>
```

### 2.4 Detail riwayat sesi

![Detail tabel/riwayat sesi di Dashboard.](../../images/04-student/01-dashboard/04-dashboard-detail.png)

**Fungsi dan mekanisme implementasi**

Riwayat menampilkan course, status, waktu mulai dan durasi. Durasi historis yang tidak lengkap tidak dianggap sebagai durasi aktif penuh.

**Cuplikan source: [student-dashboard.blade.php L197-L206](https://github.com/Alief1150/imnehnet-iac/blob/67a539a112ffab422fdd2cdee46064ea824254da/webportal/resources/views/filament/pages/student-dashboard.blade.php#L197-L206)**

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
```

**Cuplikan source: [LabSession.php L398-L407](https://github.com/Alief1150/imnehnet-iac/blob/67a539a112ffab422fdd2cdee46064ea824254da/webportal/app/Models/LabSession.php#L398-L407)**

```php
    // Kembalikan durasi histori, atau null jika pencatatan hanya parsial.
    public function durationSeconds(): ?int
    {
        if ($this->active_duration_partial) {
            return null;
        }

        return $this->activeDurationSeconds();
    }

```

### 2.5 Usage Statistics

![Usage Statistics dengan tiga grafik dan filter periode.](../../images/04-student/01-dashboard/05-usage-statistics.png)

**Fungsi dan mekanisme implementasi**

Statistik terdiri atas grafik aktivitas lab, objective progress dan penggunaan terminal. Perhitungan periode menggunakan zona waktu Asia/Jakarta.

**Cuplikan source: [StudentDashboard.php L146-L204](https://github.com/Alief1150/imnehnet-iac/blob/67a539a112ffab422fdd2cdee46064ea824254da/webportal/app/Filament/Pages/StudentDashboard.php#L146-L204)**

```php
        // Calendar buckets use WIB without changing database timezone.
        // Week berisi tujuh hari terakhir, Month hari berjalan, dan Year bulan berjalan dalam tahun ini.
        $definitions = [
            'week' => [
                $now->startOfDay()->subDays(6),
                7,
                false,
            ],
            'month' => [
                $now->startOfMonth(),
                (int) $now->day,
                false,
            ],
            'year' => [
                $now->startOfYear(),
                (int) $now->month,
                true,
            ],
        ];

        $periods = [];
        $buckets = [];
        $earliest = $nowTs;

        // Siapkan bucket kalender dan label grafik sesuai periode yang dipilih.
        foreach ($definitions as $key => [$first, $count, $monthly]) {
            $periods[$key] = [
                'labels' => [],
                'activity' => array_fill(0, $count, 0),
                'usage' => array_fill(0, $count, 0),
            ];

            $buckets[$key] = [];

            for ($i = 0; $i < $count; $i++) {
                $from = $monthly
                    ? $first->addMonths($i)
                    : $first->addDays($i);

                $until = $monthly
                    ? $from->addMonth()
                    : $from->addDay();

                $buckets[$key][] = [
                    $from->getTimestamp(),
                    $until->getTimestamp(),
                ];

                $periods[$key]['labels'][] = $from->format(
                    $key === 'week'
                        ? 'D'
                        : ($monthly ? 'M' : 'j M')
                );

                $earliest = min(
                    $earliest,
                    $from->getTimestamp()
                );
            }
```

**Cuplikan source: [student-dashboard.blade.php L170-L197](https://github.com/Alief1150/imnehnet-iac/blob/67a539a112ffab422fdd2cdee46064ea824254da/webportal/resources/views/filament/pages/student-dashboard.blade.php#L170-L197)**

```blade
            <div class="im-v4-section-head"><h2>Usage Statistics</h2></div>
            {{-- Grafik dikelola JavaScript; wire:ignore mencegah Livewire mengganti DOM grafik. --}}
            <section class="im-v4-charts" aria-label="Usage charts" wire:ignore>
                <article class="card im-v4-chart">
                    <div class="im-v43-chart-head">
                        <h3>Lab Session Activity</h3>
                        <select class="im-v43-period" id="im-v43-activity-period" aria-label="Lab session activity period">
                            <option value="week">Week</option>
                            <option value="month">Month</option>
                            <option value="year">Year</option>
                        </select>
                    </div>
                    <div class="im-v4-chart-area" id="im-v4-activity" aria-label="Lab session activity"></div>
                </article>
                <article class="card im-v4-chart"><h3>Pentest Objective Progress</h3><div class="im-v4-chart-area" id="im-v4-completion" aria-label="Completed objectives"></div><p class="im-v4-chart-caption">{{ $completed }} / {{ $objectives }} objectives</p></article>
                <article class="card im-v4-chart">
                    <div class="im-v43-chart-head">
                        <h3>Pentest Terminal Usage</h3>
                        <select class="im-v43-period" id="im-v43-usage-period" aria-label="Pentest terminal usage period">
                            <option value="week">Week</option>
                            <option value="month">Month</option>
                            <option value="year">Year</option>
                        </select>
                    </div>
                    <div class="im-v4-chart-area" id="im-v4-usage" aria-label="Guided CTF terminal usage"></div>
                </article>
            </section>
            <section class="im-v4-history" id="im-v4-history"><div class="im-v4-section-head"><div><h2>History</h2><p class="im-v4-history-sub">Tiga sesi lab terbaru</p></div><a href="{{ url('/student/history') }}" class="im-v4-see-all">Lihat Semua {!! $svg('arrow-right') !!}</a></div>
```

### 2.6 Lab Session Activity

![Lab Session Activity dengan pilihan Week, Month, Year.](../../images/04-student/01-dashboard/06-lab-session-activity.png)

**Fungsi dan mekanisme implementasi**

Week menampilkan tujuh hari terakhir, Month menampilkan tanggal pada bulan berjalan, dan Year menggunakan periode bulanan sejak Januari. Aktivitas dihitung sebagai jumlah sesi berdasarkan started_at.

**Cuplikan source: [StudentDashboard.php L207-L231](https://github.com/Alief1150/imnehnet-iac/blob/67a539a112ffab422fdd2cdee46064ea824254da/webportal/app/Filament/Pages/StudentDashboard.php#L207-L231)**

```php
        // Count starts as discrete sessions, not fractional values.
        foreach ($sessions as $session) {
            if (!$session->started_at) {
                continue;
            }

            $timestamp = $session->started_at->getTimestamp();

            if ($timestamp > $nowTs) {
                continue;
            }

            foreach ($buckets as $key => $ranges) {
                foreach ($ranges as $i => [$from, $until]) {
                    if ($timestamp >= $from && $timestamp < $until) {
                        $periods[$key]['activity'][$i]++;
                        break;
                    }
                }
            }
        }

        // Historical Guided CTF terminal grants.
        // Only the authenticated student's own lab IDs are included.
        $intervals = [];
```

**Cuplikan source: [student-dashboard.blade.php L176-L182](https://github.com/Alief1150/imnehnet-iac/blob/67a539a112ffab422fdd2cdee46064ea824254da/webportal/resources/views/filament/pages/student-dashboard.blade.php#L176-L182)**

```blade
                        <select class="im-v43-period" id="im-v43-activity-period" aria-label="Lab session activity period">
                            <option value="week">Week</option>
                            <option value="month">Month</option>
                            <option value="year">Year</option>
                        </select>
                    </div>
                    <div class="im-v4-chart-area" id="im-v4-activity" aria-label="Lab session activity"></div>
```

### 2.7 Pentest Objective Progress

![Grafik objective Completed dibanding total.](../../images/04-student/01-dashboard/07-pentest-objective-progress.png)

**Fungsi dan mekanisme implementasi**

Progress objective dihitung berdasarkan objective Completed pada attempt terbaru dibandingkan total objective course.

**Cuplikan source: [StudentDashboard.php L85-L106](https://github.com/Alief1150/imnehnet-iac/blob/67a539a112ffab422fdd2cdee46064ea824254da/webportal/app/Filament/Pages/StudentDashboard.php#L85-L106)**

```php
        $latestAttempt = $course
            ? $sessions->where('course_id', $course->id)->first()
            : null;

        // Hitung jumlah objective sebagai penyebut progres CTF.
        $objectives = $course?->objectives()->count() ?? 0;

        // Hitung objective yang selesai pada attempt tersebut, dibatasi jumlah objective course.
        $completed = $latestAttempt
            ? min(
                $objectives,
                $latestAttempt->progress()
                    ->where(
                        'status',
                        \App\Enums\ObjectiveStatus::Completed->value
                    )->count()
            )
            : 0;

        // IMNEHNET_PERSISTENT_LAB_TIMER_V432
        // Kartu Total Lab Time mengikuti sesi terbaru, bukan penjumlahan seluruh riwayat.
        $current = $sessions->first();
```

**Cuplikan source: [student-dashboard.blade.php L184-L184](https://github.com/Alief1150/imnehnet-iac/blob/67a539a112ffab422fdd2cdee46064ea824254da/webportal/resources/views/filament/pages/student-dashboard.blade.php#L184-L184)**

```blade
                <article class="card im-v4-chart"><h3>Pentest Objective Progress</h3><div class="im-v4-chart-area" id="im-v4-completion" aria-label="Completed objectives"></div><p class="im-v4-chart-caption">{{ $completed }} / {{ $objectives }} objectives</p></article>
```

### 2.8 Pentest Terminal Usage

![Pentest Terminal Usage dengan pilihan periode.](../../images/04-student/01-dashboard/08-pentest-terminal-usage.png)

**Fungsi dan mekanisme implementasi**

Penggunaan terminal dihitung berdasarkan interval TerminalSession Guided CTF milik pengguna. Interval yang bertumpang tindih digabung untuk menghindari double counting. Nilai mentah berupa detik.

**Cuplikan source: [StudentDashboard.php L229-L295](https://github.com/Alief1150/imnehnet-iac/blob/67a539a112ffab422fdd2cdee46064ea824254da/webportal/app/Filament/Pages/StudentDashboard.php#L229-L295)**

```php
        // Historical Guided CTF terminal grants.
        // Only the authenticated student's own lab IDs are included.
        $intervals = [];

        if ($uid && $sessions->isNotEmpty()) {
            $terminals = \App\Models\TerminalSession::query()
                ->where('user_id', $uid)
                ->where('purpose', 'guided_ctf')
                ->whereIn(
                    'lab_session_id',
                    $sessions->pluck('id')->all()
                )
                ->where(
                    'created_at',
                    '<',
                    $now->utc()
                )
                ->where(
                    'expires_at',
                    '>',
                    \Carbon\CarbonImmutable::createFromTimestamp(
                        $earliest,
                        'UTC'
                    )
                )
                ->get([
                    'created_at',
                    'closed_at',
                    'expires_at',
                ]);

            foreach ($terminals as $terminal) {
                if (!$terminal->created_at || !$terminal->expires_at) {
                    continue;
                }

                $from = max(
                    $earliest,
                    $terminal->created_at->getTimestamp()
                );

                // Batasi interval terminal sampai waktu sekarang, kedaluwarsa, atau penutupan terminal.
                $until = min(
                    $nowTs,
                    $terminal->expires_at->getTimestamp(),
                    $terminal->closed_at?->getTimestamp() ?? $nowTs
                );

                if ($until > $from) {
                    $intervals[] = [$from, $until];
                }
            }
        }

        // Merge overlapping grants to avoid double-counting time.
        usort(
            $intervals,
            fn ($a, $b) => $a[0] <=> $b[0]
        );

        $merged = [];

        foreach ($intervals as [$from, $until]) {
            $last = count($merged) - 1;

            if ($last >= 0 && $from <= $merged[$last][1]) {
                $merged[$last][1] = max(
```

**Cuplikan source: [StudentDashboard.php L283-L320](https://github.com/Alief1150/imnehnet-iac/blob/67a539a112ffab422fdd2cdee46064ea824254da/webportal/app/Filament/Pages/StudentDashboard.php#L283-L320)**

```php
        // Merge overlapping grants to avoid double-counting time.
        usort(
            $intervals,
            fn ($a, $b) => $a[0] <=> $b[0]
        );

        $merged = [];

        foreach ($intervals as [$from, $until]) {
            $last = count($merged) - 1;

            if ($last >= 0 && $from <= $merged[$last][1]) {
                $merged[$last][1] = max(
                    $merged[$last][1],
                    $until
                );
            } else {
                $merged[] = [$from, $until];
            }
        }

        // Keep raw seconds until frontend formatting.
        foreach ($merged as [$from, $until]) {
            foreach ($buckets as $key => $ranges) {
                foreach ($ranges as $i => [$bucketFrom, $bucketUntil]) {
                    $seconds = max(
                        0,
                        min($until, $bucketUntil)
                        - max($from, $bucketFrom)
                    );

                    $periods[$key]['usage'][$i] += $seconds;
                }
            }
        }

        return [
            'total' => $sessions->count(),
```

**Cuplikan source: [student-dashboard.blade.php L188-L194](https://github.com/Alief1150/imnehnet-iac/blob/67a539a112ffab422fdd2cdee46064ea824254da/webportal/resources/views/filament/pages/student-dashboard.blade.php#L188-L194)**

```blade
                        <select class="im-v43-period" id="im-v43-usage-period" aria-label="Pentest terminal usage period">
                            <option value="week">Week</option>
                            <option value="month">Month</option>
                            <option value="year">Year</option>
                        </select>
                    </div>
                    <div class="im-v4-chart-area" id="im-v4-usage" aria-label="Guided CTF terminal usage"></div>
```

## 3. Frontend analytics

[JavaScript Dashboard V4.3](https://github.com/Alief1150/imnehnet-iac/blob/72de1f391f070ee47c0e2535c44b5b1b8d32e927/webportal/public/imnehnet-v4-assets/assets/imnehnet-dashboard-v43.js)

## 4. Persistent Active Lab Timer

| Status | Perilaku timer |
|---|---|
| Creating / Provisioning | Tidak berjalan |
| Ready / Running | Berjalan |
| Stopped | Berhenti sementara |
| Resume | Melanjutkan durasi sebelumnya |
| Completed | Durasi dibekukan |
| Deleted | Histori dipertahankan |
| New Attempt | Dimulai dari nol |

**Cuplikan source: [2026_12_08_180000_add_active_lab_timer.php L9-L46](https://github.com/Alief1150/imnehnet-iac/blob/72de1f391f070ee47c0e2535c44b5b1b8d32e927/webportal/database/migrations/2026_12_08_180000_add_active_lab_timer.php#L9-L46)**

```php
    public function up(): void
    {
        $db = (new LabSession())->getConnection();
        $schema = $db->getSchemaBuilder();

        foreach ([
            'active_duration_seconds',
            'active_started_at',
            'active_duration_partial',
        ] as $column) {
            if ($schema->hasColumn('lab_sessions', $column)) {
                throw new RuntimeException(
                    'Existing timer column: '.$column
                );
            }
        }

        $schema->table('lab_sessions', function (Blueprint $table) {
            $table->unsignedBigInteger('active_duration_seconds')->nullable();
            $table->timestamp('active_started_at')->nullable();
            $table->boolean('active_duration_partial')->default(false);
        });

        // Existing active sessions: track only measurable time
        // from the upgrade onward.
        $db->table('lab_sessions')
            ->whereIn('status', ['READY', 'RUNNING'])
            ->whereNull('completed_at')
            ->update([
                'active_duration_seconds' => 0,
                'active_started_at' => now('UTC')->format('Y-m-d H:i:s'),
                'active_duration_partial' => true,
            ]);
    }

    public function down(): void
    {
        throw new RuntimeException(
```

## 5. Hasil pengujian

| Pengujian | Hasil |
|---|---|
| PHP syntax | PASS |
| Migration batch 23 | PASS |
| Initial regression | 10/10 PASS |
| Automated QA | 29/29 PASS |
| Queue worker replacement | PASS |
| Blade compilation | PASS |
| Browser QA | PASS - konfirmasi operator |

Pengujian otomatis tidak mengubah database atau container. Durasi historis dapat bersifat parsial atau legacy. Active Lab Timer berbeda dari TTL resource.

## Integrasi Admin dan Student Stop/Resume

Admin Stop dan Student Stop menggunakan shared lifecycle lock untuk mencegah operasi power berjalan bersamaan.

Admin memperbarui status LabSession setelah kedua container dan kebijakan jaringan berhasil diverifikasi. Pemanggilan save() memicu syncActiveTimer() pada model LabSession.

[Source OperateStudentPairRuntime.php L43-L49](https://github.com/Alief1150/imnehnet-iac/blob/67a539a112ffab422fdd2cdee46064ea824254da/webportal/app/Jobs/OperateStudentPairRuntime.php#L43-L49)

```php
            // IMNEHNET_ADMIN_STUDENT_RUNTIME_SYNC_V1
            // Shared lock with Student Stop/Resume worker.
            Cache::lock(
                'imnehnet:ctf:session-lifecycle:'.$this->sessionId,
                1200
            )->block(30, function () use ($manager): void {
            $session = LabSession::find($this->sessionId);
```

[Source OperateStudentPairRuntime.php L170-L190](https://github.com/Alief1150/imnehnet-iac/blob/67a539a112ffab422fdd2cdee46064ea824254da/webportal/app/Jobs/OperateStudentPairRuntime.php#L170-L190)

```php
                // Publish the Student session status only after BOTH
                // Incus instances and the network policy are verified.
                $session->refresh();
                if (!in_array($session->status, [
                    LabSessionStatus::Ready,
                    LabSessionStatus::Running,
                    LabSessionStatus::Stopped,
                    LabSessionStatus::Completed,
                ], true)) {
                    throw new RuntimeException(
                        'LabSession changed during power operation.'
                    );
                }

                // Simpan status sesi setelah operasi runtime berhasil; hook model menyelaraskan timer.
                $session->forceFill([
                    'status' => $desired === 'RUNNING'
                        ? LabSessionStatus::Ready
                        : LabSessionStatus::Stopped,
                    'last_error' => null,
                ])->save();
```

Student Stop/Resume juga menyimpan status LabSession melalui model Eloquent.

[Source ChangePairedLabPower.php L90-L95](https://github.com/Alief1150/imnehnet-iac/blob/67a539a112ffab422fdd2cdee46064ea824254da/webportal/app/Jobs/ChangePairedLabPower.php#L90-L95)

```php
                    if ($this->start) {
                        app(AttackerTools::class)->ensure($s);
                        $firewall->permit($s);
                    }
                    // Perbarui status sesi setelah perubahan daya; penyimpanan model memicu sinkronisasi timer.
                    $s->forceFill(['status' => $this->start ? LabSessionStatus::Ready : LabSessionStatus::Stopped, 'last_error' => null])->save();
```

| Operasi | Perilaku timer |
|---|---|
| Admin Stop | Durasi dibekukan setelah operasi berhasil |
| Admin Start | Melanjutkan durasi aktif sebelumnya, termasuk setelah CTF selesai |
| Student Stop | Durasi dibekukan |
| Student Resume | Melanjutkan durasi aktif sebelumnya, termasuk setelah CTF selesai |

Untuk sesi dengan `completed_at`, durasi hasil CTF tetap dibekukan. V4.3.3 menambahkan pencatatan terpisah setelah Admin atau Student menyalakan kembali lab. Tampilan Dashboard diperbarui melalui ticker lokal setiap detik dan polling backend 3 detik ketika kartu terlihat.

**Validasi V4.3.3:** operator mengonfirmasi browser Admin Stop/Start PASS. Worker baru PID 3492394; migration berhasil dan regresi tambahan 10/10 PASS.

## Pembaruan V4.3.3 - penggunaan lab setelah CTF

Setelah CTF selesai, durasi hasil CTF tidak berubah. Jika lab dinyalakan kembali, `post_completion_started_at` mencatat awal interval baru; Stop mengakumulasikan interval ke `post_completion_active_seconds`. Dashboard menjumlahkan durasi dasar dan interval pasca-CTF menggunakan `dashboardActiveDurationSeconds()`. Attempt baru menginisialisasi kedua pencatatan; penghapusan sesi tidak menghapus histori durasi. Sesi lama yang sudah berjalan pada saat migration hanya memperoleh pencatatan pasca-CTF sejak upgrade, berdasarkan status runtime tersimpan kedua container.

| Kondisi | Label Dashboard |
|---|---|
| Sesi aktif biasa (non-legacy) | Current active lab time |
| Stopped dengan durasi tersedia | Session paused |
| CTF selesai tanpa penggunaan lanjutan (non-legacy) | CTF duration recorded |
| Lab aktif setelah CTF | Active lab time after CTF |
| Durasi lama tanpa pengukuran aktif lengkap | Legacy recorded elapsed time / Partial time since timer upgrade |

**Cuplikan source: [LabSession.php L322-L366](https://github.com/Alief1150/imnehnet-iac/blob/67a539a112ffab422fdd2cdee46064ea824254da/webportal/app/Models/LabSession.php#L322-L366)**

```php
    // Pisahkan pencatatan penggunaan lab setelah CTF agar durasi hasil CTF tidak berubah.
    public function syncPostCompletionTimer(
        ?\Carbon\CarbonInterface $at = null
    ): void {
        $at ??= now();

        $status = $this->status?->value;
        $previous = $this->getRawOriginal('status');

        if (
            !$this->exists ||
            ($previous === 'RESETTING' && $status === 'READY')
        ) {
            $this->post_completion_active_seconds = 0;
            $this->post_completion_started_at = null;
            return;
        }

        if (!$this->isDirty(['status', 'completed_at'])) {
            return;
        }

        $running = $this->completed_at !== null
            && in_array($status, ['READY', 'RUNNING'], true);

        if (!$running && $this->post_completion_started_at) {
            $this->post_completion_active_seconds =
                (int) $this->post_completion_active_seconds
                + max(
                    0,
                    $at->getTimestamp()
                    - $this->post_completion_started_at->getTimestamp()
                );

            $this->post_completion_started_at = null;
        }

        if (
            $running
            && !$this->post_completion_started_at
            && $this->isDirty('status')
            && in_array($previous, ['STOPPED', 'COMPLETED'], true)
        ) {
            $this->post_completion_started_at = $at;
        }
```

**Cuplikan source: [LabSession.php L369-L395](https://github.com/Alief1150/imnehnet-iac/blob/67a539a112ffab422fdd2cdee46064ea824254da/webportal/app/Models/LabSession.php#L369-L395)**

```php
    // Jumlahkan durasi dasar dan penggunaan pasca-CTF untuk kartu Total Lab Time.
    public function dashboardActiveDurationSeconds(
        ?int $nowTimestamp = null
    ): ?int {
        $base = $this->activeDurationSeconds($nowTimestamp);
        $extra = (int) $this->post_completion_active_seconds;

        if (
            $this->post_completion_started_at
            && in_array(
                $this->status?->value,
                ['READY', 'RUNNING'],
                true
            )
        ) {
            $extra += max(
                0,
                ($nowTimestamp ?? now()->getTimestamp())
                - $this->post_completion_started_at->getTimestamp()
            );
        }

        if ($base === null && $extra === 0) {
            return null;
        }

        return max(0, (int) $base) + $extra;
```

**Cuplikan source: [2026_12_08_190000_add_post_completion_lab_timer.php L9-L56](https://github.com/Alief1150/imnehnet-iac/blob/bfecf260530a4a83c0f3caa082fd57cdeb55124d/webportal/database/migrations/2026_12_08_190000_add_post_completion_lab_timer.php#L9-L56)**

```php
    public function up(): void
    {
        $db = (new LabSession())->getConnection();
        $schema = $db->getSchemaBuilder();

        $schema->table('lab_sessions', function (Blueprint $table) {
            $table->unsignedBigInteger(
                'post_completion_active_seconds'
            )->default(0);

            $table->timestamp(
                'post_completion_started_at'
            )->nullable();
        });

        // Start measuring completed sessions that are
        // already powered on, from this upgrade onward.
        $db->table('lab_sessions')
            ->whereIn('status', ['READY', 'RUNNING'])
            ->whereNotNull('completed_at')
            ->whereExists(function ($q) {
                $q->selectRaw('1')
                    ->from('lab_environments as a')
                    ->whereColumn(
                        'a.id',
                        'lab_sessions.attacker_environment_id'
                    )
                    ->whereRaw('LOWER(a.runtime_status) = ?', ['running']);
            })
            ->whereExists(function ($q) {
                $q->selectRaw('1')
                    ->from('lab_environments as v')
                    ->whereColumn(
                        'v.id',
                        'lab_sessions.victim_environment_id'
                    )
                    ->whereRaw('LOWER(v.runtime_status) = ?', ['running']);
            })
            ->update([
                'post_completion_started_at' =>
                    now('UTC')->format('Y-m-d H:i:s'),
            ]);
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Preserve post-completion timer history.'
```

### Bukti pengujian

- PHP syntax tiga file dan migration V4.3.3: PASS (terminal operator).
- Regresi model 10/10 PASS; durasi hasil CTF lama tidak berubah.
- Queue worker 3473878 diganti 3492394; supervisor tetap 190697.
- Browser Admin Stop/Start: PASS menurut operator; screenshot menunjukkan 53m 10s, Active lab time after CTF dan CTF 6/6.
- Pengujian ini bukan verifikasi seluruh portal atau pengukuran ulang durasi historis.

## Pembaruan V4.3.4 - Realtime timer

Alpine.js memperbarui tampilan detik secara lokal berdasarkan waktu monotonik `performance.now()`. Livewire melakukan polling setiap 3 detik ketika kartu terlihat; atribut data membawa durasi dan status otoritatif dari backend. MutationObserver menyinkronkan ticker saat atribut berubah; cleanup menghentikan interval ketika komponen dilepas. Stop/Start lintas browser mengikuti polling berikutnya, bukan push WebSocket instan. Durasi CTF dan database tidak diubah.

**Cuplikan source: [StudentDashboard.php L327-L337](https://github.com/Alief1150/imnehnet-iac/blob/67a539a112ffab422fdd2cdee46064ea824254da/webportal/app/Filament/Pages/StudentDashboard.php#L327-L337)**

```php
            // IMNEHNET_REALTIME_TIMER_V434
            // Izinkan ticker browser hanya jika sesi aktif memiliki interval waktu yang sedang berjalan.
            'lab_time_live' => $current !== null
                && in_array($currentStatus, ['READY', 'RUNNING'], true)
                && $labTimeSeconds !== null
                && (
                    ($current->completed_at === null
                        && $current->active_started_at !== null)
                    || $current->post_completion_started_at !== null
                ),

```

Validasi operator: PHP syntax, Blade compilation, view cache clear dan browser realtime timer PASS. Tidak ada migration atau restart queue tambahan.

> Komentar teknis Bahasa Indonesia pada cuplikan source diperbarui berdasarkan commit [67a539a](https://github.com/Alief1150/imnehnet-iac/commit/67a539a112ffab422fdd2cdee46064ea824254da). Perubahan ini tidak mengubah logika V4.3.4.
