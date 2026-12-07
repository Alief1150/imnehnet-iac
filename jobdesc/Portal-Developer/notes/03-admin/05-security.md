# 03.05 — Admin Security

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot source 891d542](https://github.com/Alief1150/imnehnet-iac/commit/891d54256e4e6a687b16a769d81687e14a42a281) · uraian per gambar terbaru  
**Rute:** `/admin/security`

## 1. Fungsi dan alur

Security menyajikan telemetry Wazuh/collector, alert trend, severity, coverage dan integrasi. Portal mengolah observasi, tidak menggantikan SIEM atau pengujian micro-segmentation.

## 2. Implementasi per gambar dan action

Cuplikan source asli ditautkan ke snapshot GitHub. Setiap gambar memiliki pembahasan fungsi, alur dan batas bukti tersendiri.

### 2.1 Security overview

![Ringkasan Security dan KPI.](../../images/03-admin/05-security/01-security-overview.png)

*Bukti: `01-security-overview.png` — Ringkasan Security dan KPI.*

**Fungsi dan mekanisme implementasi**

Security menggabungkan memoTelemetry, isolationHistory dan KPI dari collector. toggleDetail mengizinkan key tertentu saja (alerts, agents, failed, isolation). Blade merender kartu ringkasan dan detail; polling 15 detik bukan jaminan event SIEM sampai tanpa delay. KPI merupakan hasil observasi, bukan aksi mitigasi.

**Cuplikan source — [Security.php · 143–149](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/Security.php#L143-L149)**

```php
    public function kpis(): array
    {
        return app(SecurityDashboard::class)->kpis(
            $this->memoTelemetry(),
            app(SecurityTelemetryCollector::class)->isolationHistory(),
        );
    }
```

**Cuplikan source — [Security.php · 192–207](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/Security.php#L192-L207)**

```php
    public function toggleDetail(string $key): void
    {
        if (! in_array($key, ['alerts', 'agents', 'failed', 'isolation'], true)) {
            return;
        }

        if (in_array($key, $this->openDetails, true)) {
            $this->openDetails = array_values(array_filter(
                $this->openDetails,
                fn (string $open): bool => $open !== $key,
            ));

            return;
        }

        $this->openDetails[] = $key;
```

**Cuplikan source — [security.blade.php · 291–342](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/security.blade.php#L291-L342)**

```blade
    <div wire:poll.15s class="im-security">
        <div class="im-page-heading">
            <div>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Monitor security alerts, agent activity, and environment coverage.</p>
            </div>

        </div>

        @php $fresh = $this->freshness(); @endphp
        <p class="im-freshness">
            Updated {{ $fresh['at'] !== null ? \Illuminate\Support\Carbon::createFromTimestamp($fresh['at'])->diffForHumans() : 'never' }}
            @if ($fresh['stale'])
                — <span class="font-semibold text-amber-600 dark:text-amber-400">stale{{ $fresh['errors'] !== [] ? ': '.implode('; ', $fresh['errors']) : ': the collector has not reported yet' }}</span>
            @endif
        </p>
        @if ($range === '1y')
            <p class="im-range-note text-amber-600 dark:text-amber-400">
                Catatan jujur: rentang 1Y hanya menampilkan data sejak 23 Okt 2025 (saat Wazuh dipasang). Data sebelum tanggal itu memang tidak tersedia.
            </p>
        @endif

        {{-- KPI cards --}}
        <section class="im-kpis grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Security overview">
            @foreach ($kpis as $kpiKey => $kpi)
                @php
                    $spark = array_values(array_filter($kpi['spark'] ?? [], fn ($p) => is_numeric($p[1] ?? null)));
                    $sparkMax = $spark === [] ? 0 : max(array_map(fn ($p) => (float) $p[1], $spark));
                    $sparkPoints = collect($spark)->map(function ($point, $index) use ($spark, $sparkMax) {
                        $x = count($spark) > 1 ? $index * 100 / (count($spark) - 1) : 50;
                        $y = $sparkMax > 0 ? 100 - min(100, max(0, (float) $point[1] / $sparkMax * 100)) : 100;
                        return sprintf('%.2f,%.2f', $x, $y);
                    })->implode(' ');
                    $delta = $kpi['delta'] ?? ['value' => null, 'label' => ''];
                    $deltaFlat = ! is_numeric($delta['value'] ?? null);
                    $deltaUp = ! $deltaFlat && (float) $delta['value'] > 0;
                    $deltaDown = ! $deltaFlat && (float) $delta['value'] < 0;
                @endphp
                <article class="card im-panel">
                    <div class="card-body">
                    <div class="im-stat-top">
                        <div class="im-stat-label">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-rose-500/10 text-rose-600 dark:text-rose-400">{!! \App\Support\Flyon::html($kpi['icon'] ?? 'shield-alert') !!}</span>
                            <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ $kpi['label'] }}</h3>
                        </div>
                        <div class="im-stat-tools">
                            <span class="im-live-dot" title="Collected every minute"></span>
                            @if (count($spark) > 1)
                                <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="im-spark-svg" role="img" aria-label="{{ $kpi['label'] }} recent trend">
                                    <polyline points="{{ $sparkPoints }}" fill="none" stroke="#2dd4bf" stroke-width="1.8" vector-effect="non-scaling-stroke" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            @endif
                            <button type="button" wire:click="toggleDetail('{{ $kpiKey }}')"
```

### 2.2 Alert Trend

![Grafik tren alert.](../../images/03-admin/05-security/02-security-alert-trend.png)

*Bukti: `02-security-alert-trend.png` — Grafik tren alert.*

**Fungsi dan mekanisme implementasi**

alertTrend memilih data hourly untuk 24h/7d jika tersedia dan daily untuk range lain/fallback. Grafik menggambarkan alert yang diterima collector dalam bucket waktu, bukan jumlah serangan unik. Data yang tidak tersedia tidak membuktikan tidak ada ancaman.

**Cuplikan source — [Security.php · 154–173](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/Security.php#L154-L173)**

```php
    public function alertTrend(): array
    {
        $trend = $this->memoTelemetry()['trend'] ?? [];
        $range = $this->selectedRange();

        if ($range === '24h' || $range === '7d') {
            $hours = $trend['hourly'] ?? $this->memoTelemetry()['alerts']['hourly'] ?? [];

            if (is_array($hours) && $hours !== []) {
                return app(SecurityDashboard::class)->chartRange($hours, $range);
            }
        }

        $days = (int) (SecurityDashboard::RANGES[$range] ?? 2592000) / 86400;

        return app(SecurityDashboard::class)->chartDaily(
            $trend['daily'] ?? [],
            (int) $days
        );
    }
```

**Cuplikan source — [SecurityDashboard.php · 247–277](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Services/SecurityDashboard.php#L247-L277)**

```php
    public function chart(array $hourly, string $range): array
    {
        $seconds = self::RANGES[$range] ?? self::RANGES['24h'];
        $now = time();
        $points = [];

        foreach ($hourly as $entry) {
            [$ts, $bucket] = $entry;

            if ($ts < $now - $seconds) {
                continue;
            }

            $points[] = ['ts' => (int) $ts, 'v' => (float) ($bucket['total'] ?? 0)];
        }

        return $this->render($points, 'alerts at', 'd M H:i', 5);
    }

    /**
     * The curve for the windows that are counted in hours.
     *
     * The series arrives in two shapes: the indexer's [timestamp, alerts,
     * reporters] and the log file's [timestamp, ['total' => ...]]. Both are
     * accepted, and only the samples inside the window are drawn.
     *
     * @param list<array<int, mixed>> $hourly
     * @return array<string, mixed>
     */
    public function chartRange(array $hourly, string $range): array
    {
```

### 2.3 Severity filter

![Kontrol severity.](../../images/03-admin/05-security/03-severity-filter.png)

*Bukti: `03-severity-filter.png` — Kontrol severity.*

**Fungsi dan mekanisme implementasi**

setSev/toggleSev memvalidasi pilihan severity dari daftar yang didukung. Filter mengubah state UI dan menyaring daftar alert dari telemetry, tanpa mengubah severity event Wazuh. recentAlerts mengurutkan data reporter, kemudian menerapkan filter; fallback raw recent tidak boleh diasumsikan identik.

**Cuplikan source — [Security.php · 210–226](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/Security.php#L210-L226)**

```php
    public function setSev(string $sev): void
    {
        if (! in_array($sev, ['all', 'low', 'medium', 'high'], true)) {
            return;
        }

        $this->sev = $sev;
    }

    public function toggleSev(string $sev): void
    {
        if (! in_array($sev, ['low', 'medium', 'high'], true)) {
            return;
        }

        $this->sev = $this->sev === $sev ? 'all' : $sev;
    }
```

**Cuplikan source — [Security.php · 234–267](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/Security.php#L234-L267)**

```php
    public function recentAlerts(): array
    {
        $byAgent = $this->memoTelemetry()['alerts']['by_agent'] ?? null;

        if (! is_array($byAgent) || $byAgent === []) {
            return $this->memoTelemetry()['alerts']['recent'] ?? [];
        }

        $rows = [];

        foreach ($byAgent as $name => $stats) {
            $rows[] = [
                'ts' => $stats['last'] ?? 0,
                'agent' => $name,
                'description' => $stats['last_desc'] ?? '',
                'severity' => $stats['last_sev'] ?? 'low',
                'rule' => $stats['last_rule'] ?? '',
            ];
        }

        usort($rows, fn (array $a, array $b): int => $b['ts'] <=> $a['ts']);

        if ($this->sev === 'all') {
            return $rows;
        }

        return array_values(array_filter(
            $rows,
            fn (array $row): bool => $row['severity'] === $this->sev,
        ));
    }

    /**
     * Consoles and APIs worth opening, with whether they answer.
```

### 2.4 Security Integrations

![Status integrasi layanan.](../../images/03-admin/05-security/04-security-integrations.png)

*Bukti: `04-security-integrations.png` — Status integrasi layanan.*

**Fungsi dan mekanisme implementasi**

integrations membaca verdict monitoring untuk layanan yang terkait. Badge memperlihatkan hasil observasi layanan, bukan operasi start/stop atau bukti semua agent aktif. Ketika collector tidak mempunyai informasi terbaru, periksa sumber dan freshness.

**Cuplikan source — [Security.php · 370–375](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/Security.php#L370-L375)**

```php
    public function coverage(): array
    {
        return app(SecurityDashboard::class)->coverage(
            $this->memoTelemetry(),
        );
    }
```

**Cuplikan source — [Security.php · 274–294](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/Security.php#L274-L294)**

```php
    public function integrations(): array
    {
        $wanted = ['grafana', 'wazuh_dashboard', 'wazuh_api'];

        return array_values(array_filter(
            app(MonitoringService::class)->backends(),
            fn (array $backend): bool => in_array($backend['key'] ?? '', $wanted, true),
        ));
    }

    /**
     * @return array{at: int|null, stale: bool, errors: list<string>}
     */
    public function freshness(): array
    {
        $telemetry = $this->memoTelemetry();
        $errors = [];
        $stale = false;
        $any = false;

        foreach (['alerts', 'failed_logins', 'isolation'] as $section) {
```

**Cuplikan source — [SecurityDashboard.php · 455–478](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Services/SecurityDashboard.php#L455-L478)**

```php
    public function coverage(array $telemetry): array
    {
        // SECURITY_COVERAGE_24H_FIX
        // Coverage uses the reconciled 24h alert snapshot.
        $telemetry['trend'] = [];

        $alerts = $telemetry['alerts'] ?? null;
        $ok = is_array($alerts) && ($alerts['ok'] ?? false);
        $byAgent = $ok && isset($alerts['by_agent']) && is_array($alerts['by_agent']) ? $alerts['by_agent'] : [];

        $indexedAgents = $telemetry['trend']['by_agent'] ?? null;

        if (is_array($indexedAgents) && $indexedAgents !== []) {
            $byAgent = $indexedAgents;
            $ok = true;
        }

        $rows = [];

        $byLower = [];
        $names = [];

        foreach ($byAgent as $name => $stats) {
            $key = strtolower((string) $name);
```

### 2.5 Environment Coverage

![Ringkasan coverage environment.](../../images/03-admin/05-security/05-security-environment-coverage.png)

*Bukti: `05-security-environment-coverage.png` — Ringkasan coverage environment.*

**Fungsi dan mekanisme implementasi**

Coverage dihitung dari telemetry agent dan lingkungan yang dapat diidentifikasi; UI menampilkan cakupan yang diketahui collector. Jumlah agent terpantau tidak membuktikan semua container terisolasi atau aman. Perbedaan agen dan inventory perlu diperiksa dengan data sumber.

**Cuplikan source — [Security.php · 295–323](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/Security.php#L295-L323)**

```php
            $part = $telemetry[$section] ?? null;

            if (! is_array($part) || ! ($part['ok'] ?? false)) {
                continue;
            }

            $any = true;

            if ($part['stale'] ?? false) {
                $stale = true;

                if (is_string($part['error'] ?? null) && $part['error'] !== '') {
                    $errors[] = $part['error'];
                }
            }
        }

        $at = $telemetry['collected_at'] ?? null;

        return [
            'at' => is_int($at) ? $at : null,
            'stale' => $stale || ! $any,
            'errors' => array_values(array_unique($errors)),
        ];
    }

    /**
     * How many live paired labs exist right now.
     */
```

**Cuplikan source — [SecurityDashboard.php · 479–527](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Services/SecurityDashboard.php#L479-L527)**

```php
            $byLower[$key] = $stats;
            $names[$key] = (string) $name;
        }

        $claimed = [];

        foreach (self::NODES as $node) {
            $key = strtolower($node['agent']);
            $stats = $byLower[$key] ?? null;

            if ($stats !== null) {
                $claimed[$key] = true;
            }

            $rows[] = [
                'node' => $node['node'],
                'role' => $node['role'],
                'agent' => $stats === null ? $node['agent'] : $names[$key],
                'state' => ! $ok ? 'unknown' : ($stats === null ? 'quiet' : 'reporting'),
                'total' => $stats['total'] ?? null,
                'low' => $stats['low'] ?? null,
                'med' => $stats['med'] ?? null,
                'high' => $stats['high'] ?? null,
                'last' => $stats['last'] ?? null,
                'ip' => $stats['ip'] ?? null,
            ];
        }

        foreach ($byAgent as $name => $stats) {
            if (isset($claimed[strtolower((string) $name)])) {
                continue;
            }

            $rows[] = [
                'node' => $name,
                'role' => $name === 'wazuh.manager' ? 'SIEM manager' : 'Unmapped reporter',
                'agent' => $name,
                'state' => 'reporting',
                'total' => $stats['total'] ?? null,
                'low' => $stats['low'] ?? null,
                'med' => $stats['med'] ?? null,
                'high' => $stats['high'] ?? null,
                'last' => $stats['last'] ?? null,
                'ip' => $stats['ip'] ?? null,
            ];
        }

        return ['ok' => $ok, 'rows' => $rows];
    }
```

### 2.6 Recent Security Alerts

![Alert terbaru dan View all alerts.](../../images/03-admin/05-security/06-recent-security-alerts.png)

*Bukti: `06-recent-security-alerts.png` — Alert terbaru dan View all alerts.*

**Fungsi dan mekanisme implementasi**

recentAlerts menggabungkan alert per reporter, mengurutkan timestamp dan menerapkan filter severity ketika dataset tersedia. View all alerts membuka browser detail, bukan menjalankan remediasi atau menghapus event. Fallback raw recent berlaku jika by_agent kosong; tampilkan hanya data aman.

**Cuplikan source — [Security.php · 234–267](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/Security.php#L234-L267)**

```php
    public function recentAlerts(): array
    {
        $byAgent = $this->memoTelemetry()['alerts']['by_agent'] ?? null;

        if (! is_array($byAgent) || $byAgent === []) {
            return $this->memoTelemetry()['alerts']['recent'] ?? [];
        }

        $rows = [];

        foreach ($byAgent as $name => $stats) {
            $rows[] = [
                'ts' => $stats['last'] ?? 0,
                'agent' => $name,
                'description' => $stats['last_desc'] ?? '',
                'severity' => $stats['last_sev'] ?? 'low',
                'rule' => $stats['last_rule'] ?? '',
            ];
        }

        usort($rows, fn (array $a, array $b): int => $b['ts'] <=> $a['ts']);

        if ($this->sev === 'all') {
            return $rows;
        }

        return array_values(array_filter(
            $rows,
            fn (array $row): bool => $row['severity'] === $this->sev,
        ));
    }

    /**
     * Consoles and APIs worth opening, with whether they answer.
```

**Cuplikan source — [Security.php · 46–85](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/Security.php#L46-L85)**

```php
    public function openAlerts(): void

    {

        $this->showAlerts = true;

        $this->alertsPage = 1;

    }



    public function closeAlerts(): void

    {

        $this->showAlerts = false;

    }



    public function setAlertsPage(int $page): void

    {

        $this->alertsPage = max(1, $page);

    }



    public function alertBrowser(): array

    {

        $rows = Cache::get("security.alert_rows.v1", []);

        $rows = is_array($rows) ? $rows : [];

```

**Cuplikan source — [security.blade.php · 602–612](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/security.blade.php#L602-L612)**

```blade
                    <h3 class="card-title flex items-center gap-2 text-base font-semibold text-gray-950 dark:text-white">
                        <span class="text-amber-600 dark:text-amber-400">{!! \App\Support\Flyon::html('clock') !!}</span>
                        Recent Security Alerts
                    </h3>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Latest event per reporter, newest first.</p>
                </div>
                <button type="button" wire:click="openAlerts" class="shrink-0 text-xs font-semibold text-teal-600 hover:underline dark:text-teal-400">View all alerts →</button>
            </div>
            <div class="join im-segments im-alert-filter" role="group" aria-label="Severity filter">
                @foreach (['all' => 'All', 'low' => 'Low', 'medium' => 'Medium', 'high' => 'High'] as $sevKey => $sevLabel)
                    <button type="button" wire:click="setSev('{{ $sevKey }}')" aria-pressed="{{ $this->sev === $sevKey ? 'true' : 'false' }}" class="btn btn-xs join-item {{ $this->sev === $sevKey ? 'btn-primary' : 'btn-ghost' }}">{{ $sevLabel }}</button>
```

### 2.7 Time range

![Kontrol periode.](../../images/03-admin/05-security/07-security-time-range.png)

*Bukti: `07-security-time-range.png` — Kontrol periode.*

**Fungsi dan mekanisme implementasi**

selectedRange membatasi nilai range terhadap RANGES dan fallback 24h. Pemilihan periode mengubah jendela agregasi alertTrend, bukan rentang waktu sistem atau retensi Wazuh. Periode lebih panjang menggunakan bucket yang berbeda; bandingkan grafik dengan unit waktu yang sama.

**Cuplikan source — [Security.php · 133–138](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/Security.php#L133-L138)**

```php
    public function selectedRange(): string
    {
        return array_key_exists($this->range, SecurityDashboard::RANGES)
            ? $this->range
            : '24h';
    }
```

**Cuplikan source — [Security.php · 154–173](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/Security.php#L154-L173)**

```php
    public function alertTrend(): array
    {
        $trend = $this->memoTelemetry()['trend'] ?? [];
        $range = $this->selectedRange();

        if ($range === '24h' || $range === '7d') {
            $hours = $trend['hourly'] ?? $this->memoTelemetry()['alerts']['hourly'] ?? [];

            if (is_array($hours) && $hours !== []) {
                return app(SecurityDashboard::class)->chartRange($hours, $range);
            }
        }

        $days = (int) (SecurityDashboard::RANGES[$range] ?? 2592000) / 86400;

        return app(SecurityDashboard::class)->chartDaily(
            $trend['daily'] ?? [],
            (int) $days
        );
    }
```

## Hasil Pengujian

**Pengujian fungsional bersama tim: PASS.** Halaman pemantauan keamanan dapat digunakan.

### Rincian pemeriksaan per fitur

| ID | Skenario | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|
| ADM-SEC-01 | Akses Security | Route halaman tersedia. | GET /admin/security terverifikasi. | PASS — implementasi |
| ADM-SEC-02 | Kartu detail KPI | Kontrol membuka detail indikator. | Binding toggleDetail() lolos audit. | PASS — implementasi |
| ADM-SEC-03 | Severity filter | Kontrol terhubung ke handler severity. | Binding toggleSev() lolos audit. | PASS — implementasi |
| ADM-SEC-04 | Recent Alerts | Kontrol membuka daftar alert. | Binding openAlerts() lolos audit. | PASS — implementasi |
| ADM-SEC-05 | Trend dan range | Range dibatasi pada pilihan yang diizinkan. | Validasi selectedRange dan agregasi trend tersedia. | PASS — implementasi |
| ADM-SEC-06 | Integrations dan Coverage | Data integrasi dan coverage bersumber dari telemetry. | Pemetaan service tersedia pada source. | PASS — implementasi |

PASS — implementasi: pemeriksaan route, binding, handler atau source. PASS — runtime: hasil eksekusi yang tercatat. [Rekap pengujian tim dan bukti teknis](../evidence/2026-12-07-portal-source-audit.md).
