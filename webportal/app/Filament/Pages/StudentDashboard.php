<?php

namespace App\Filament\Pages;

use App\Models\LabSession;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Panel;

class StudentDashboard extends BaseDashboard
{
    protected string $view = 'filament.pages.student-dashboard';

    protected static ?int $navigationSort = 1;

    public static function getSlug(?Panel $panel = null): string
    {
        return '';
    }

    /**
     * The home route belongs to one panel at a time.
     *
     * Filament's base Dashboard sets routePath to "/", which means every
     * dashboard is the home of whatever panel registers it. The student panel
     * wants this page at its own home, and the admin panel wants its own
     * Dashboard there instead - but the admin panel discovers every page in
     * app/Filament/Pages, so both classes claimed the same route and the
     * admin's Dashboard lost. Its route was never registered, so
     * Dashboard::getUrl() threw, and the global search - which asks every
     * page for its URL - took down every admin page with it.
     *
     * The path is therefore decided by the panel: the student panel gets
     * the home, the admin panel gets a page of its own that does not
     * compete for it.
     */
    public static function getRoutePath(Panel $panel): string
    {
        return $panel->getId() === 'student' ? '/' : '/student-dashboard';
    }

    public function getHeading(): string
    {
        return 'Dashboard';
    }

    public function getSubheading(): ?string
    {
        return null;
    }

    // IMNEHNET_DASHBOARD_ANALYTICS_V431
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
        }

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
            'active' => $active,
            'completed' => $completed,
            'objectives' => $objectives,

            'lab_time_seconds' => $labTimeSeconds,
            'lab_time_label' => $labTimeLabel,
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

            'periods' => $periods,
            'days' => $periods['week']['labels'],
            'activity' => $periods['week']['activity'],
            'usage' => $periods['week']['usage'],
            'hours' => round(
                array_sum($periods['week']['usage']) / 3600,
                2
            ),

            'history' => $sessions->take(10),
            'course_name' => $course?->title ?? 'Web Server Breach',
        ];
    }

    public static function canAccess(): bool

    {

        return \Filament\Facades\Filament::getCurrentPanel()?->getId() === 'student'

            && auth()->user()?->isActive() === true;

    }


}
