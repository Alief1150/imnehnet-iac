# 03.01 — Admin Dashboard

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot source 891d542](https://github.com/Alief1150/imnehnet-iac/commit/891d54256e4e6a687b16a769d81687e14a42a281) · uraian per gambar terbaru  
**Rute:** `/admin`

## 1. Fungsi dan alur

Dashboard menyatukan inventory fisik Incus, jumlah akun, health, aktivitas sesi dan progres course. Widget PHP menyiapkan data, Blade merender kartu dan grafik; lifecycle session tidak disamakan dengan runtime container.

## 2. Implementasi per gambar dan action

Cuplikan source asli ditautkan ke snapshot GitHub. Setiap gambar memiliki pembahasan fungsi, alur, validasi dan dampak tersendiri; bukti UI tidak otomatis membuktikan operasi runtime.

### 2.1 Dashboard overview

![Keseluruhan Dashboard Admin.](../../images/03-admin/01-dashboard/01-dashboard-overview.png)

*Bukti: `01-dashboard-overview.png` — Keseluruhan Dashboard Admin.*

**Fungsi dan mekanisme implementasi**

Widget getViewData membentuk satu dataset dari inventory, pengguna, health, course dan aktivitas; Blade merender kartu berdasarkan dataset, bukan mengakses Incus langsung. Nilai inventory harus fresh dan mencakup kedua plane; ketika tidak tersedia, UI memakai fallback sehingga tidak menafsirkan data kosong sebagai nol. Ini halaman baca; navigasi dan polling tidak mengubah lab.

**Cuplikan source — [AdminDashboardOverview.php · 35–53](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Widgets/AdminDashboardOverview.php#L35-L53)**

```php
        $inventory = app(IncusInventoryMonitoringService::class)->summary();

        $containersAvailable =
            ($inventory['freshness'] ?? null) === 'fresh'
            && (int) ($inventory['available'] ?? 0) === 2;

        $runningContainers = $containersAvailable
            ? (int) ($inventory['running'] ?? 0)
            : null;

        $containerPercentage = $containersAvailable
            && (int) ($inventory['total'] ?? 0) > 0
                ? round(
                    $runningContainers / (int) $inventory['total'] * 100,
                    1
                )
                : null;

        $totalUsers = User::query()->count();
```

**Cuplikan source — [admin-dashboard-overview.blade.php · 18–39](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/widgets/admin-dashboard-overview.blade.php#L18-L39)**

```blade
                                {{ $runningContainers === null ? '—' : number_format($runningContainers) }}
                            </p>
                        </div>

                        <div class="flex size-11 shrink-0 items-center justify-center rounded-lg" style="background-color: #f3edff; color: #8b5cf6">
                            {!! \App\Support\Lucide::html('box') !!}
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                        @if ($containerPercentage !== null)
                            <span class="font-semibold tabular-nums" style="color: #8b5cf6">
                                {{ number_format($containerPercentage, 1) }}%
                            </span>
                            <span class="text-base-content/55">
                                of containers running
                            </span>
                        @else
                            <span class="font-medium text-base-content/60">
                                Inventory unavailable
                            </span>
                        @endif
```

### 2.2 KPI Running Containers, Total Users dan System Health

![Running Containers, Total Users dan System Health.](../../images/03-admin/01-dashboard/02-kpi-cards.png)

*Bukti: `02-kpi-cards.png` — Running Containers, Total Users dan System Health.*

**Fungsi dan mekanisme implementasi**

Running Containers berasal dari jumlah running inventory valid, persentase dihitung terhadap total. Total Users menghitung akun, bukan jumlah sesi aktif. System Health memakai kategori probe, bukan rasio container. Blade menampilkan nilai dan label masing-masing; null menjadi em dash. Perhatikan waktu snapshot sebelum menyimpulkan kondisi live.

**Cuplikan source — [AdminDashboardOverview.php · 35–53](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Widgets/AdminDashboardOverview.php#L35-L53)**

```php
        $inventory = app(IncusInventoryMonitoringService::class)->summary();

        $containersAvailable =
            ($inventory['freshness'] ?? null) === 'fresh'
            && (int) ($inventory['available'] ?? 0) === 2;

        $runningContainers = $containersAvailable
            ? (int) ($inventory['running'] ?? 0)
            : null;

        $containerPercentage = $containersAvailable
            && (int) ($inventory['total'] ?? 0) > 0
                ? round(
                    $runningContainers / (int) $inventory['total'] * 100,
                    1
                )
                : null;

        $totalUsers = User::query()->count();
```

**Cuplikan source — [admin-dashboard-overview.blade.php · 18–39](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/widgets/admin-dashboard-overview.blade.php#L18-L39)**

```blade
                                {{ $runningContainers === null ? '—' : number_format($runningContainers) }}
                            </p>
                        </div>

                        <div class="flex size-11 shrink-0 items-center justify-center rounded-lg" style="background-color: #f3edff; color: #8b5cf6">
                            {!! \App\Support\Lucide::html('box') !!}
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                        @if ($containerPercentage !== null)
                            <span class="font-semibold tabular-nums" style="color: #8b5cf6">
                                {{ number_format($containerPercentage, 1) }}%
                            </span>
                            <span class="text-base-content/55">
                                of containers running
                            </span>
                        @else
                            <span class="font-medium text-base-content/60">
                                Inventory unavailable
                            </span>
                        @endif
```

**Cuplikan source — [AdminDashboardOverview.php · 177–205](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Widgets/AdminDashboardOverview.php#L177-L205)**

```php
    private function systemHealth(): array
    {
        $result = static fn (
            string $label,
            string $description,
            string $color
        ): array => compact('label', 'description', 'color');

        try {
            $summary = app(InfrastructureStatusService::class)->summary();

            if ($summary === []) {
                return $result(
                    'Unknown',
                    'Health checks are unavailable',
                    '#94a3b8'
                );
            }

            $core = [
                'iaas_mgmt',
                'database',
                'lab_env',
                'incus_atk',
                'incus',
            ];

            $healthy = [
                'healthy',
```

### 2.3 Lab Activity

![Grafik sesi dimulai dan pilihan periode.](../../images/03-admin/01-dashboard/03-lab-activity.png)

*Bukti: `03-lab-activity.png` — Grafik sesi dimulai dan pilihan periode.*

**Fungsi dan mekanisme implementasi**

Kontrol periode mengikat activityDays ke Livewire. Backend hanya mengizinkan 7, 30, 90 hari dan menggunakan 30 sebagai fallback. Sesi dikelompokkan berdasarkan tanggal started_at; tanggal tanpa sesi tetap memperoleh nilai nol. Trend membandingkan jumlah periode sebelumnya, bukan utilisasi CPU. Blade merender grafik dan pilihan periode dari data tersebut.

**Cuplikan source — [AdminDashboardOverview.php · 319–330](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Widgets/AdminDashboardOverview.php#L319-L330)**

```php
        $days = in_array($this->activityDays, [7, 30, 90], true)
            ? $this->activityDays
            : 30;

        $start = now()->startOfDay()->subDays($days - 1);

        $counts = LabSession::query()
            ->whereNotNull('started_at')
            ->where('started_at', '>=', $start)
            ->get(['started_at'])
            ->groupBy(fn (LabSession $session): string => $session->started_at->format('Y-m-d'))
            ->map->count();
```

**Cuplikan source — [AdminDashboardOverview.php · 350–374](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Widgets/AdminDashboardOverview.php#L350-L374)**

```php
    private function labActivityTrend(): array
    {
        $days = in_array($this->activityDays, [7, 30, 90], true)
            ? $this->activityDays
            : 30;

        $currentStart = now()->startOfDay()->subDays($days - 1);
        $previousEnd = $currentStart->copy()->subSecond();
        $previousStart = $currentStart->copy()->subDays($days);

        $current = LabSession::query()
            ->whereNotNull('started_at')
            ->where('started_at', '>=', $currentStart)
            ->count();

        $previous = LabSession::query()
            ->whereNotNull('started_at')
            ->whereBetween('started_at', [$previousStart, $previousEnd])
            ->count();

        return $this->percentageTrend(
            $current,
            $previous,
            'lab starts vs previous period',
        );
```

**Cuplikan source — [admin-dashboard-overview.blade.php · 129–159](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/widgets/admin-dashboard-overview.blade.php#L129-L159)**

```blade
                            <h2 class="card-title text-base">Lab Activity</h2>
                            <p class="mt-1 text-sm text-base-content/60">
                                Total lab sessions started over the last {{ $activityDays }} days
                            </p>
                        </div>

                        <select
                            wire:model.live="activityDays"
                            class="select select-sm w-36"
                            aria-label="Lab activity period"
                        >
                            <option value="7">Last 7 Days</option>
                            <option value="30">Last 30 Days</option>
                            <option value="90">Last 90 Days</option>
                        </select>
                    </div>

                    <div
                        wire:key="lab-activity-chart-{{ $activityDays }}"
                        x-data
                        x-init="
                            const instance = window.createImnehnetLabChart(
                                $refs.chart,
                                @js($labActivity['labels']),
                                @js($labActivity['values'])
                            );
                            $cleanup(() => instance?.destroy());
                        "
                    >
                        <div
                            wire:ignore
```

### 2.4 Course Status

![Completed, In Progress dan Not Started.](../../images/03-admin/01-dashboard/04-course-status.png)

*Bukti: `04-course-status.png` — Completed, In Progress dan Not Started.*

**Fungsi dan mekanisme implementasi**

courseProgress mengambil course Web Server Breach dan mengelompokkan sesi berdasarkan user_id. Setiap mahasiswa dihitung sekali; attempt completed memperoleh kategori Completed, sesi yang belum selesai In Progress, dan akun tanpa sesi Not Started. Kategori ini adalah agregasi course pada Dashboard, bukan lifecycle/power ataupun classifier per sesi di CTF Management.

**Cuplikan source — [AdminDashboardOverview.php · 99–149](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Widgets/AdminDashboardOverview.php#L99-L149)**

```php
    private function courseProgress(): array
    {
        $course = Course::webServerBreach();

        $studentIds = User::query()
            ->where('role', 'student')
            ->pluck('id');

        $total = $studentIds->count();

        if ($course === null || $total === 0) {
            return [
                'completed' => 0,
                'inProgress' => 0,
                'notStarted' => $total,
                'total' => $total,
            ];
        }

        $sessionsByStudent = LabSession::query()
            ->where('course_id', $course->getKey())
            ->whereIn('user_id', $studentIds)
            ->get(['user_id', 'status'])
            ->groupBy('user_id');

        $completed = 0;
        $inProgress = 0;

        foreach ($studentIds as $studentId) {
            $sessions = $sessionsByStudent->get($studentId, collect());

            if ($sessions->contains(
                fn (LabSession $session): bool => $session->status === LabSessionStatus::Completed
            )) {
                $completed++;

                continue;
            }

            if ($sessions->isNotEmpty()) {
                $inProgress++;
            }
        }

        return [
            'completed' => $completed,
            'inProgress' => $inProgress,
            'notStarted' => max(0, $total - $completed - $inProgress),
            'total' => $total,
        ];
    }
```

**Cuplikan source — [admin-dashboard-overview.blade.php · 171–190](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/widgets/admin-dashboard-overview.blade.php#L171-L190)**

```blade
                        <h2 class="card-title text-base">Course Status</h2>
                        <p class="mt-1 text-sm text-base-content/60">
                            Student progress in the guided CTF course
                        </p>
                    </div>

                    <div class="mt-3 grid items-center gap-4 sm:grid-cols-[minmax(0,1fr)_minmax(150px,0.8fr)]">
                        <div
                            wire:ignore
                            x-data="{ instance: null }"
                            x-init="
                                instance = window.createImnehnetCourseChart(
                                    $refs.chart,
                                    @js([
                                        $courseProgress['completed'],
                                        $courseProgress['inProgress'],
                                        $courseProgress['notStarted'],
                                    ]),
                                    {{ $courseProgress['total'] }}
                                );
```

### 2.5 Recent Activity

![Lima aktivitas terbaru.](../../images/03-admin/01-dashboard/05-recent-activity.png)

*Bukti: `05-recent-activity.png` — Lima aktivitas terbaru.*

**Fungsi dan mekanisme implementasi**

Query mengambil ActivityLog terbaru dengan relasi actor, membatasi lima record. UI menampilkan waktu dan aktivitas tercatat. Polling 10 detik memuat ulang kartu; tidak berarti semua telemetry memiliki interval yang sama. Jika action belum dicatat, kartu tidak menjadi bukti action tersebut terjadi.

**Cuplikan source — [AdminDashboardOverview.php · 67–71](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Widgets/AdminDashboardOverview.php#L67-L71)**

```php
            'recentActivity' => ActivityLog::query()
                ->with('actor')
                ->latest('created_at')
                ->limit(5)
                ->get(),
```

**Cuplikan source — [admin-dashboard-overview.blade.php · 243–243](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/widgets/admin-dashboard-overview.blade.php#L243-L243)**

```blade
        <div wire:poll.10s class="card border border-base-content/10 shadow-sm">
```

## Hasil Pengujian

**Pengujian fungsional bersama tim: PASS.** Ringkasan pengelolaan portal berhasil ditampilkan.

### Rincian pemeriksaan per fitur

| ID | Skenario | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|
| ADM-DASH-01 | Akses Dashboard | Route /admin tersedia. | Route GET terverifikasi. | PASS — implementasi |
| ADM-DASH-02 | KPI container | Ringkasan menggunakan inventory Incus. | Source widget membaca shared inventory; snapshot 5 Desember mencatat 6 Running dari 35 instance. | PASS — implementasi |
| ADM-DASH-03 | System Health | Lima kategori health tersedia. | Healthy, Degraded, Critical, Offline dan Unknown lolos pemeriksaan. | PASS — implementasi |
| ADM-DASH-04 | Lab Activity | Statistik sesi menggunakan periode dan tanggal mulai. | Query dan pemetaan grafik tersedia pada source. | PASS — implementasi |
| ADM-DASH-05 | Course Status | Progress course dikelompokkan per Student. | Agregasi status berdasarkan user tersedia pada source. | PASS — implementasi |
| ADM-DASH-06 | Recent Activity | Aktivitas terbaru berasal dari audit log. | Query latest dan polling tersedia pada source. | PASS — implementasi |

PASS — implementasi: pemeriksaan route, binding, handler atau source. PASS — runtime: hasil eksekusi yang tercatat. [Rekap pengujian tim dan bukti teknis](../evidence/2026-12-07-portal-source-audit.md).
