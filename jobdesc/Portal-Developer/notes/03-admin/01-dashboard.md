# 03.01 — Admin Dashboard

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot e6f327d](https://github.com/Alief1150/imnehnet-iac/commit/e6f327d9926a576282cdadd3ac0b51d0cdd7b011)  
**Rute:** `/admin`

## 1. Fungsi dan alur

Dashboard menyatukan inventory fisik Incus, jumlah akun, health, aktivitas sesi dan progres course. Widget PHP menyiapkan data, Blade merender kartu dan grafik; lifecycle session tidak disamakan dengan runtime container.

## 2. Implementasi per komponen UI

Nama screenshot mengikuti manifest. Tautan yang belum berisi PNG adalah slot bukti. Cuplikan adalah bagian source pada snapshot, dengan indentasi diringkas; bukan file siap tempel. Penjelasan ditulis di luar kode.

### 2.1 Overview dan KPI

![Keseluruhan Dashboard Admin.](../../images/03-admin/01-dashboard/01-dashboard-overview.png)

*Bukti: `01-dashboard-overview.png` — Keseluruhan Dashboard Admin.*

![Running Containers, Total Users dan System Health.](../../images/03-admin/01-dashboard/02-kpi-cards.png)

*Bukti: `02-kpi-cards.png` — Running Containers, Total Users dan System Health.*

getViewData membaca shared inventory cache. Angka Running hanya valid bila freshness fresh dan 2/2 plane available; persentase = running / total × 100. Null ditampilkan sebagai em dash, tidak membuat angka nol palsu. Total Users menghitung semua akun. Health mengambil kategori probe (Healthy, Degraded, Critical, Offline, Unknown), bukan jumlah container.

**Cuplikan source** — [AdminDashboardOverview.php · 35–53](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Widgets/AdminDashboardOverview.php#L35-L53)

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

**Source pendukung:** [admin-dashboard-overview.blade.php · 18-39](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/widgets/admin-dashboard-overview.blade.php#L18-L39) · [AdminDashboardOverview.php · 177-316](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Widgets/AdminDashboardOverview.php#L177-L316).

### 2.2 Lab Activity

![Grafik sesi dimulai dan pilihan periode.](../../images/03-admin/01-dashboard/03-lab-activity.png)

*Bukti: `03-lab-activity.png` — Grafik sesi dimulai dan pilihan periode.*

activityDays hanya menerima 7, 30, 90; fallback 30. started_at dikelompokkan per tanggal, hari tanpa sesi diberi 0. wire:model.live mengubah state; trend membandingkan periode sebelumnya, bukan CPU usage.

**Cuplikan source** — [AdminDashboardOverview.php · 319–330](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Widgets/AdminDashboardOverview.php#L319-L330)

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

**Source pendukung:** [admin-dashboard-overview.blade.php · 129-159](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/widgets/admin-dashboard-overview.blade.php#L129-L159) · [AdminDashboardOverview.php · 350-374](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Widgets/AdminDashboardOverview.php#L350-L374).

### 2.3 Course Status

![Completed, In Progress dan Not Started.](../../images/03-admin/01-dashboard/04-course-status.png)

*Bukti: `04-course-status.png` — Completed, In Progress dan Not Started.*

courseProgress mengambil course Web Server Breach dan group sesi berdasarkan user_id. Satu mahasiswa dihitung satu kali. Completed jika ada attempt Completed, In Progress jika ada sesi tetapi belum selesai, sisanya Not Started. Ini progres course, bukan status power.

**Cuplikan source** — [AdminDashboardOverview.php · 124–141](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Widgets/AdminDashboardOverview.php#L124-L141)

```php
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
```

**Source pendukung:** [AdminDashboardOverview.php · 99-149](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Widgets/AdminDashboardOverview.php#L99-L149) · [admin-dashboard-overview.blade.php · 171-190](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/widgets/admin-dashboard-overview.blade.php#L171-L190).

### 2.4 Recent Activity

![Lima aktivitas terbaru.](../../images/03-admin/01-dashboard/05-recent-activity.png)

*Bukti: `05-recent-activity.png` — Lima aktivitas terbaru.*

Query with actor dan latest created_at limit 5. Poll 10 detik berada pada kartu Recent Activity; collector Incus terpisah berinterval 10 detik setelah selesai dengan stale 45 detik. Tidak ada klaim hard real-time atau uji visual KPI yang belum dibuktikan.

**Cuplikan source** — [AdminDashboardOverview.php · 67–71](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Widgets/AdminDashboardOverview.php#L67-L71)

```php
'recentActivity' => ActivityLog::query()
    ->with('actor')
    ->latest('created_at')
    ->limit(5)
    ->get(),
```

**Cuplikan source** — [admin-dashboard-overview.blade.php · 243](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/widgets/admin-dashboard-overview.blade.php#L243)

```blade
<div wire:poll.10s class="card border border-base-content/10 shadow-sm">
```

**Source pendukung:** [IncusInventoryMonitoringService.php · 53-70](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/IncusInventoryMonitoringService.php#L53-L70).

## Verifikasi dan batasan

| Bukti | Hasil |
|---|---|
| Audit source | Pemetaan UI, handler dan source pada snapshot di atas. |
| Bukti operator | 23 November: route dan lima kategori System Health PASS audit read-only. 5 Desember: inventory 6 Running/29 Stopped dari 35 instance, 34/34 record runtime cocok, bukan nilai permanen atau bukti visual KPI. |
| Regression yang perlu dibuktikan | KPI fresh/stale/partial, periode 7/30/90, course tanpa hitung ganda, recent activity, perubahan visual tanpa reload. |

[Laporan verifikasi IAAS-MGMT 23 November](../evidence/2026-11-23-iaas-mgmt-verification.md). Penggunaan web bersama dilaporkan operator; bukan bukti semua skenario telah diuji. Lihat [ringkasan audit dan status pengujian](../evidence/2026-12-07-portal-source-audit.md). Gunakan akun/lab uji; sensor secret dan data pribadi; jangan confirm tindakan destruktif untuk screenshot.
