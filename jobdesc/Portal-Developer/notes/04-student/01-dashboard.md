# 04.01 — Student Dashboard

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot e6f327d](https://github.com/Alief1150/imnehnet-iac/commit/e6f327d9926a576282cdadd3ac0b51d0cdd7b011)  
**Rute:** `/student`

## 1. Fungsi dan alur

Dashboard Student menyajikan ringkasan lab, progress CTF, akumulasi waktu dan aktivitas milik akun yang sedang login. StudentDashboard::dashboardData mengambil data LabSession dan TerminalSession, Blade merender kartu, chart dan tiga riwayat terbaru. Tidak menggunakan inventory global Admin untuk statistik pribadi.

## 2. Implementasi per komponen UI

Nama screenshot mengikuti manifest. Tautan yang belum berisi PNG adalah slot bukti. Cuplikan adalah bagian source pada snapshot, dengan indentasi diringkas; bukan file siap tempel. Penjelasan ditulis di luar kode.

### 2.1 Overview dan kartu statistik

![Halaman Dashboard Student.](../../images/04-student/01-dashboard/01-dashboard-overview.png)

*Bukti: `01-dashboard-overview.png` — Halaman Dashboard Student.*

![Total Labs, Active Lab, CTF Progress dan Total Lab Time.](../../images/04-student/01-dashboard/02-dashboard-main.png)

*Bukti: `02-dashboard-main.png` — Total Labs, Active Lab, CTF Progress dan Total Lab Time.*

auth()->id menentukan pemilik query; jika tidak ada user, handler menyediakan struktur kosong. Total Labs menghitung sesi yang ditemukan, Active Lab menghitung status READY/RUNNING (status sesi, bukan cek live dua Incus). Course diambil dari sesi terbaru atau Web Server Breach; progress menghitung objective Completed pada attempt terbaru dan dibatasi total objective. Total Lab Time adalah akumulasi durasi sesi dengan started_at dan completed_at, atau now untuk sesi aktif. Tidak sama dengan jam terminal.

**Cuplikan source** — [StudentDashboard.php · 66–70](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/StudentDashboard.php#L66-L70)

```php
$sessions = LabSession::query()->where('user_id', $uid)
    ->with('course')->orderByDesc('id')->get();
$active = $sessions->filter(fn ($s) => in_array(
    $s->status?->value ?? $s->status, ['READY', 'RUNNING'], true
))->count();
```

**Cuplikan source** — [StudentDashboard.php · 76–85](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/StudentDashboard.php#L76-L85)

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

**Source pendukung:** [StudentDashboard.php · 51-86](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/StudentDashboard.php#L51-L86) · [StudentDashboard.php · 132-168](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/StudentDashboard.php#L132-L168) · [student-dashboard.blade.php · 52-58](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/student-dashboard.blade.php#L52-L58).

### 2.2 Interaksi dan detail riwayat

![Lihat Semua atau navigasi aktivitas.](../../images/04-student/01-dashboard/03-dashboard-interaction.png)

*Bukti: `03-dashboard-interaction.png` — Lihat Semua atau navigasi aktivitas.*

![Detail tabel/riwayat sesi di Dashboard.](../../images/04-student/01-dashboard/04-dashboard-detail.png)

*Bukti: `04-dashboard-detail.png` — Detail tabel/riwayat sesi di Dashboard.*

Blade mengambil tiga riwayat pertama dari history yang dikembalikan backend. Kolom Course, Status, Started At dan Duration berasal dari sesi, durasi null dirender em dash. Tautan Lihat Semua pada source snapshot mengarah ke /student/my-labs, bukan mengubah sesi. Halaman History terpisah memiliki filter sendiri.

**Cuplikan source** — [student-dashboard.blade.php · 67](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/student-dashboard.blade.php#L67)

```blade
@forelse($d['history']->take(3) as $session)
```

**Source pendukung:** [student-dashboard.blade.php · 65-76](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/student-dashboard.blade.php#L65-L76) · [StudentDashboard.php · 155-168](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/StudentDashboard.php#L155-L168) · [LabSession.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Models/LabSession.php).

### 2.3 Usage Statistics dan aktivitas harian

![Seluruh kelompok chart tujuh hari.](../../images/04-student/01-dashboard/05-usage-statistics.png)

*Bukti: `05-usage-statistics.png` — Seluruh kelompok chart tujuh hari.*

![Lab Session Activity (Daily).](../../images/04-student/01-dashboard/06-lab-session-activity.png)

*Bukti: `06-lab-session-activity.png` — Lab Session Activity (Daily).*

Backend membuat tujuh hari dari hari ini dan enam hari sebelumnya. Setiap sesi dengan started_at pada hari yang bersangkutan menambah satu hitungan. Tidak menghitung sesi yang belum mulai; data nol berarti tidak ada sesi tercatat pada hari itu, bukan kegagalan pengambilan data.

**Cuplikan source** — [StudentDashboard.php · 88–99](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/StudentDashboard.php#L88-L99)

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

**Source pendukung:** [student-dashboard.blade.php · 59-64](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/student-dashboard.blade.php#L59-L64) · [StudentDashboard.php · 51-64](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/StudentDashboard.php#L51-L64).

### 2.4 Pentest Objective Progress dan Terminal Usage

![Grafik objective Completed dibanding total.](../../images/04-student/01-dashboard/07-pentest-objective-progress.png)

*Bukti: `07-pentest-objective-progress.png` — Grafik objective Completed dibanding total.*

![Grafik jam penggunaan terminal per hari.](../../images/04-student/01-dashboard/08-pentest-terminal-usage.png)

*Bukti: `08-pentest-terminal-usage.png` — Grafik jam penggunaan terminal per hari.*

Grafik objective menggunakan completed/total dari attempt terbaru. Penggunaan terminal menghitung interval TerminalSession milik user dan attacker_environment_id dari sesi mereka; akhir diambil closed_at atau expires_at, dibatasi now jika masih di masa depan. Interval dipotong pada batas hari dan dikonversi ke jam. Ini durasi sesi terminal yang tercatat, bukan bukti aktivitas keyboard atau CPU usage.

**Cuplikan source** — [StudentDashboard.php · 105–111](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/StudentDashboard.php#L105-L111)

```php
$environmentIds = $sessions->pluck('attacker_environment_id')
    ->filter()->unique()->values()->all();
if ($environmentIds) {
    $terminals = \App\Models\TerminalSession::query()
        ->where('user_id', $uid)
        ->whereIn('lab_environment_id', $environmentIds)
        ->get(['created_at', 'closed_at', 'expires_at']);
```

**Cuplikan source** — [StudentDashboard.php · 130–134](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/StudentDashboard.php#L130-L134)

```php
$from = $start->greaterThan($day) ? $start : $day;
$until = $end->lessThan($dayEnd) ? $end : $dayEnd;
if ($until->greaterThan($from)) {
    $usageSeconds[$i] += $from->diffInSeconds($until);
}
```

**Source pendukung:** [StudentDashboard.php · 102-130](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/StudentDashboard.php#L102-L130) · [StudentDashboard.php · 155-168](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/StudentDashboard.php#L155-L168) · [student-dashboard.blade.php · 62-63](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/student-dashboard.blade.php#L62-L63).

## Verifikasi dan batasan

| Bukti | Hasil |
|---|---|
| Audit source | Pemetaan UI, handler dan source pada snapshot di atas. |
| Bukti operator | 23 November: route, dashboardData dan user scope PASS audit read-only. Penggunaan portal dilaporkan operator. Angka screenshot merupakan kondisi akun saat diambil; jangan menetapkan nilai statistik tetap. |
| Regression yang perlu dibuktikan | Isolasi statistik antar-user, data kosong, latest attempt, periode tujuh hari, waktu lab aktif dan riwayat. |

[Laporan verifikasi IAAS-MGMT 23 November](../evidence/2026-11-23-iaas-mgmt-verification.md). Penggunaan web bersama dilaporkan operator; bukan bukti semua skenario telah diuji. Lihat [ringkasan audit dan status pengujian](../evidence/2026-12-07-portal-source-audit.md). Gunakan akun/lab uji; sensor secret dan data pribadi; jangan confirm tindakan destruktif untuk screenshot.
