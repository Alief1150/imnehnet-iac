<?php

namespace App\Filament\Pages;

use App\Services\MonitoringService;
use App\Services\SecurityDashboard;
use App\Services\SecurityTelemetryCollector;
use App\Support\Lucide;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Url;
use Illuminate\Support\Facades\Cache;

/**
 * Security posture, reported by the SIEM and by portal state.
 *
 * Nothing on this page is simulated: alert counts come from the Wazuh alert
 * log the collector reads every minute, failed sign-ins from the portal log
 * and the host auth logs, and isolation from live labs against the live packet
 * filter. A backend with nothing behind it renders as unknown with the reason
 * beside it.
 */
final class Security extends Page
{
    protected string $view = 'filament.pages.security';

    /**
     * How far back the trend looks. Capped at what the retained alert hours
     * cover, so a range never outruns its data.
     */
    #[Url(as: 'range')]
    public string $range = '24h';

    public string $sev = 'all';

    public bool $showAlerts = false;

    public int $alertsPage = 1;

    public string $alertsSeverity = "all";

    public string $alertsSearch = "";



    // Handler pembukaan panel daftar alert keamanan.
    public function openAlerts(): void

    {

        $this->showAlerts = true;

        $this->alertsPage = 1;

    }



    // Menutup panel alert.
    public function closeAlerts(): void

    {

        $this->showAlerts = false;

    }



    // Mengubah halaman daftar alert.
    public function setAlertsPage(int $page): void

    {

        $this->alertsPage = max(1, $page);

    }



    // Menyiapkan data alert untuk tampilan daftar.
    public function alertBrowser(): array

    {

        $rows = Cache::get("security.alert_rows.v1", []);

        $rows = is_array($rows) ? $rows : [];

        $cutoff = time() - 86400;

        $severity = $this->alertsSeverity;

        $search = mb_strtolower(trim($this->alertsSearch));



        $rows = array_values(array_filter($rows, static fn ($r): bool => is_array($r) && ($r["ts"] ?? 0) >= $cutoff));

        $retained = count($rows);



        $rows = array_values(array_filter($rows, static function ($r) use ($severity, $search): bool {

            if ($severity !== "all" && ($r["severity"] ?? "") !== $severity) return false;

            $haystack = mb_strtolower(implode(" ", [$r["agent"] ?? "", $r["description"] ?? "", $r["rule"] ?? "", $r["ip"] ?? ""]));

            return $search === "" || str_contains($haystack, $search);

        }));



        $total = count($rows);

        $pages = max(1, (int) ceil($total / 25));

        $page = min(max(1, $this->alertsPage), $pages);



        return ["rows" => array_slice($rows, ($page - 1) * 25, 25), "total" => $total, "retained" => $retained, "page" => $page, "pages" => $pages];

    }



    public function mount(): void
    {
        if (! array_key_exists($this->range, SecurityDashboard::RANGES)) {
            $this->range = '24h';
        }
    }

    // Menentukan rentang waktu yang dipilih.
    public function selectedRange(): string
    {
        return array_key_exists($this->range, SecurityDashboard::RANGES)
            ? $this->range
            : '24h';
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    // Menyiapkan indikator ringkas keamanan.
    public function kpis(): array
    {
        return app(SecurityDashboard::class)->kpis(
            $this->memoTelemetry(),
            app(SecurityTelemetryCollector::class)->isolationHistory(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    // Menyiapkan tren alert berdasarkan periode.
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

    /**
     * @return array{total: int, slices: list<array{label: string, count: int, share: float, color: string}>}
     */
    // Menyiapkan distribusi alert berdasarkan severity.
    public function severityDonut(): array
    {
        $telemetry = $this->memoTelemetry();

        return app(SecurityDashboard::class)->donut($telemetry['alerts']['day'] ?? null);
    }

    /**
     * The cards whose explanation is open.
     *
     * @var list<string>
     */
    public array $openDetails = [];

    // Mengubah visibilitas detail berdasarkan kunci.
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
    }

    // Menetapkan filter severity.
    public function setSev(string $sev): void
    {
        if (! in_array($sev, ['all', 'low', 'medium', 'high'], true)) {
            return;
        }

        $this->sev = $sev;
    }

    // Mengubah filter severity ketika indikator dipilih.
    public function toggleSev(string $sev): void
    {
        if (! in_array($sev, ['low', 'medium', 'high'], true)) {
            return;
        }

        $this->sev = $this->sev === $sev ? 'all' : $sev;
    }

    /**
     * Newest event per reporter, newest first: one row always proves every
     * plane is heard, where a global latest-N would drown in the noisiest one.
     *
     * @return list<array<string, mixed>>
     */
    // Menyiapkan daftar alert terbaru.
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
     *
     * Reuses the monitoring backends rather than probing twice: the same
     * Grafana and Wazuh endpoints, one verdict everywhere.
     *
     * @return list<array<string, mixed>>
     */
    // Menyiapkan informasi integrasi telemetry.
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
    // Menyiapkan indikator kesegaran data.
    public function freshness(): array
    {
        $telemetry = $this->memoTelemetry();
        $errors = [];
        $stale = false;
        $any = false;

        foreach (['alerts', 'failed_logins', 'isolation'] as $section) {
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
    public function liveLabs(): int
    {
        return app(SecurityTelemetryCollector::class)->liveLabs();
    }

    /**
     * @return array{expected: int|null, reporting: int|null, missing: list<string>, state: string}
     */
    public function visibility(): array
    {
        return app(SecurityDashboard::class)->visibility(
            $this->memoTelemetry(),
        );
    }

    /** @var array<string, mixed>|null */
    private ?array $memoTelemetry = null;

    /**
     * @return array<string, mixed>
     */
    private function memoTelemetry(): array
    {
        return $this->memoTelemetry ??= app(SecurityTelemetryCollector::class)->telemetry();
    }

    /**
     * @return array<string, mixed>
     */
    public function chart(): array
    {
        $daily = $this->memoTelemetry()['trend']['daily'] ?? null;

        if (is_array($daily) && $daily !== []) {
            return app(SecurityDashboard::class)->chartDaily($daily);
        }

        return app(SecurityDashboard::class)->chart(
            $this->memoTelemetry()['alerts']['hourly'] ?? [],
            $this->selectedRange(),
        );
    }

    /**
     * @return array{ok: bool, rows: list<array<string, mixed>>}
     */
    // Menyiapkan data cakupan monitoring keamanan.
    public function coverage(): array
    {
        return app(SecurityDashboard::class)->coverage(
            $this->memoTelemetry(),
        );
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() === true;
    }

    public static function getNavigationIcon(): Htmlable|string|null
    {
        return Lucide::icon('shield-check');
    }

    protected static string|\UnitEnum|null $navigationGroup = 'INFRASTRUCTURE';

    protected static ?int $navigationSort = 30;
}
