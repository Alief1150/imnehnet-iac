# 03.02 — Admin Terminal

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot source 891d542](https://github.com/Alief1150/imnehnet-iac/commit/891d54256e4e6a687b16a769d81687e14a42a281) · uraian per gambar terbaru  
**Rute:** `/admin/terminal`

## 1. Fungsi dan alur

Akses operasional node melalui sesi terminal terkelola. Browser memilih key target, backend memeriksa izin, mengalokasikan session/slot dan menyediakan embed. Shell Admin bukan terminal praktikum Student.

## 2. Implementasi per gambar dan action

Cuplikan source asli ditautkan ke snapshot GitHub. Setiap gambar memiliki pembahasan fungsi, alur, validasi dan dampak tersendiri; bukti UI tidak otomatis membuktikan operasi runtime.

### 2.1 Terminal overview

![Halaman Terminal lengkap.](../../images/03-admin/02-terminal/01-terminal-overview.png)

*Bukti: `01-terminal-overview.png` — Halaman Terminal lengkap.*

**Fungsi dan mekanisme implementasi**

Page menampilkan target yang disediakan service dan kontrol membuka shell. Identitas target berasal dari konfigurasi yang diizinkan, bukan alamat atau command bebas yang dikirim dari browser. Backend memilih sesi dan menampilkan status; shell Admin berbeda dari terminal Student dan tidak otomatis terhubung saat page dibuka.

**Cuplikan source — [Terminal.php · 91–104](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/Terminal.php#L91-L104)**

```php
    public function openAdminSessionFor(string $node): void
    {
        $allowed = collect($this->adminTargets())->pluck('key');

        if (! $allowed->contains($node)) {
            $this->deny();

            return;
        }

        $this->selectedAdminTarget = $node;

        $this->openAdminSessionOn($node);
    }
```

**Cuplikan source — [terminal-admin.blade.php · 30–64](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/terminal-admin.blade.php#L30-L64)**

```blade
                        <h2 class="text-base font-semibold text-gray-950 dark:text-white">Select Target</h2>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Choose the infrastructure node for this administrative terminal.</p>
                    </div>
                </div>

                <div class="grid gap-3 md:grid-cols-3">
                    @foreach ($targets as $target)
                        @php
                            $isSelected = $selected && $selected['key'] === $target['key'];
                            $isOnline = $target['health'] === 'healthy';
                            $isDegraded = $target['health'] === 'degraded';
                        @endphp

                        <div>
                            {{-- A plain link, not a Livewire action, and addressed from
                                 the page's own URL, never the current request: during a
                                 Livewire update the request IS the update endpoint, so a
                                 href built from it addresses /livewire-*/update and the
                                 next click answers 405. Choosing a node is a navigation:
                                 a full load always boots a working component and shows
                                 the browser's own loading state, while an in-place
                                 update of this tree has been observed to leave it
                                 unresponsive until a manual refresh. --}}
                            <a href="{{ \App\Filament\Pages\Terminal::getUrl(panel: 'admin') }}?target={{ $target['key'] }}"
                                    @if ($isSelected) aria-current="true" @endif
                                    @class([
                                        'group relative min-h-24 block w-full rounded-xl border p-4 text-left transition duration-150',
                                        'border-teal-500 bg-teal-50/70 ring-1 ring-teal-500/15 dark:border-teal-500 dark:bg-teal-500/10' => $isSelected,
                                        'border-gray-200 bg-white hover:border-gray-300 hover:bg-gray-50 dark:border-white/10 dark:bg-gray-900 dark:hover:border-white/20 dark:hover:bg-white/[0.03]' => ! $isSelected,
                                    ])>
                            <div class="flex items-start gap-3">
                                <span @class([
                                    'mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full border',
                                    'border-teal-500 bg-teal-500' => $isSelected,
                                    'border-gray-300 bg-white dark:border-gray-600 dark:bg-gray-900' => ! $isSelected,
```

### 2.2 Select Target

![Daftar target dan target terpilih.](../../images/03-admin/02-terminal/02-terminal-target.png)

*Bukti: `02-terminal-target.png` — Daftar target dan target terpilih.*

**Fungsi dan mekanisme implementasi**

openAdminSessionFor memeriksa key target melalui daftar yang tersedia sebelum menetapkan pilihan. Admin memilih node dari allowlist; key digunakan untuk menemukan konfigurasi dan handler, bukan mengevaluasi input sebagai shell command. State target/session dipetakan oleh page untuk tiap node.

**Cuplikan source — [Terminal.php · 91–104](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/Terminal.php#L91-L104)**

```php
    public function openAdminSessionFor(string $node): void
    {
        $allowed = collect($this->adminTargets())->pluck('key');

        if (! $allowed->contains($node)) {
            $this->deny();

            return;
        }

        $this->selectedAdminTarget = $node;

        $this->openAdminSessionOn($node);
    }
```

**Cuplikan source — [Terminal.php · 463–517](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/Terminal.php#L463-L517)**

```php
    public function adminTargets(): array
    {
        $fallback = collect([
            ['key' => 'iaas-mgmt', 'name' => 'IAAS-MGMT', 'role' => 'Management Plane'],
            ['key' => 'lab-env', 'name' => 'LAB-ENV', 'role' => 'Lab Compute'],
            ['key' => 'lab-atk', 'name' => 'LAB-ATK', 'role' => 'Attacker Plane'],
        ]);

        try {
            $hosts = collect(app(InfrastructureTopologyService::class)->topology()['hosts'] ?? []);

            return $fallback->map(function (array $target) use ($hosts): array {
                $host = $hosts->firstWhere('name', $target['name']);

                return [
                    ...$target,
                    'address' => $host['address'] ?? null,
                    'health' => $host['health'] ?? 'unknown',
                    'healthLabel' => match ($host['health'] ?? 'unknown') {
                        'healthy' => 'Online',
                        'offline' => 'Offline',
                        'degraded' => 'Degraded',
                        default => 'Unknown',
                    },
                    'detail' => $host['detail'] ?? null,
                ];
            })->all();
        } catch (Throwable) {
            return $fallback->map(fn (array $target): array => [
                ...$target,
                'address' => null,
                'health' => 'unknown',
                'healthLabel' => 'Unknown',
                'detail' => null,
            ])->all();
        }
    }

    public function selectAdminTarget(mixed $target): void
    {
        if (! auth()->user()?->canOperateInfrastructure()) {
            abort(403);
        }

        $allowed = collect($this->adminTargets())->pluck('key');

        // Refused, not fatal: a caller reaching this with anything but a declared
        // key is lost, and a 500 would not tell them which keys exist.
        if (! is_string($target) || ! $allowed->contains($target)) {
            abort(404);
        }

        $this->selectedAdminTarget = $target;
    }

```

### 2.3 Open Shell dan sesi terhubung

![Shell terhubung; token dan credential disensor.](../../images/03-admin/02-terminal/03-terminal-session.png)

*Bukti: `03-terminal-session.png` — Shell terhubung; token dan credential disensor.*

**Fungsi dan mekanisme implementasi**

Action openAdminSessionOn mengambil user, memanggil AdminTerminalService::open dan mengatur embed ticket. Service menangani hak operator, slot dan lifecycle sesi; browser menerima embed yang terkait sesi, bukan password akun. Keberhasilan service berbeda dari bukti koneksi shell interaktif. Jangan sertakan tiket atau URL credential pada screenshot.

**Cuplikan source — [Terminal.php · 114–142](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/Terminal.php#L114-L142)**

```php
    private function openAdminSessionOn(string $nodeKey): void
    {
        $user = auth()->user();

        if ($user === null) {
            $this->deny();

            return;
        }

        try {
            $service = app(AdminTerminalService::class);
            $session = $service->open($user, $nodeKey);

            $this->rememberEmbedTicket($service, $session);

            Notification::make()
                ->title('Shell opened')
                ->body(sprintf('Connected to %s as %s.', $session->target_node, $session->shell_user))
                ->success()
                ->send();
        } catch (Throwable $exception) {
            Notification::make()
                ->title('Could not open a shell')
                ->body($exception->getMessage())
                ->danger()
                ->persistent()
                ->send();
        }
```

**Cuplikan source — [AdminTerminalService.php · 163–193](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Services/Terminal/AdminTerminalService.php#L163-L193)**

```php
    public function open(User $user, string $nodeKey): TerminalSession
    {
        $this->assertMayOperate($user);

        $node = $this->node($nodeKey);

        // Before the shell exists. A log written only on success contains nothing about
        // the attempts that failed, which are the ones worth reading.
        $this->activity->record(
            actor: $user,
            action: self::ACTION_OPEN,
            resource: null,
            status: 'requested',
            description: sprintf('Requested an administrative shell on %s.', $node['label']),
        );

        $existing = TerminalSession::query()
            ->where('user_id', $user->getKey())
            ->where('target_kind', 'node')
            ->where('target_node', $node['key'])
            ->whereNull('closed_at')
            ->orderByDesc('created_at')
            ->first();

        // Reconnect reuses the existing PTY, preserving shell history and running tasks.
        if ($existing && $this->isConnected($existing)) {
            return $existing;
        }
        if ($existing) {
            $this->close($existing);
        }
```

**Cuplikan source — [AdminTerminalService.php · 422–437](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Services/Terminal/AdminTerminalService.php#L422-L437)**

```php
    private function assertMayOperate(User $user): void
    {
        if ($user->role->canOperateInfrastructure()) {
            return;
        }

        $this->activity->record(
            actor: $user,
            action: self::ACTION_OPEN,
            resource: null,
            status: 'failed',
            description: 'Refused: the role may not operate the infrastructure.',
        );

        throw new RuntimeException('You may not open an administrative shell.');
    }
```

### 2.4 Status dan Close Shell

![Indikator koneksi dan kontrol Close Shell.](../../images/03-admin/02-terminal/04-terminal-status.png)

*Bukti: `04-terminal-status.png` — Indikator koneksi dan kontrol Close Shell.*

**Fungsi dan mekanisme implementasi**

adminSessionState membentuk indikator berdasarkan sesi. Close Shell memilih sesi milik user untuk node terkait dan mendelegasikan penutupan ke service; bukan hanya menyembunyikan iframe. Service mengelola expiry dan penutupan sesi. Status koneksi dapat berubah karena timeout atau backend; screenshot tidak membuktikan cleanup semua slot.

**Cuplikan source — [Terminal.php · 174–221](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/Terminal.php#L174-L221)**

```php
    public function closeAdminSessionFor(string $node): void
    {
        $user = auth()->user();

        if ($user === null || ! $user->canOperateInfrastructure()) {
            $this->deny();

            return;
        }

        $allowed = collect($this->adminTargets())->pluck('key');

        if (! $allowed->contains($node)) {
            $this->deny();

            return;
        }

        $session = TerminalSession::query()
            ->where('user_id', $user->getKey())
            ->where('target_kind', 'node')
            ->where('target_node', $node)
            ->whereNull('closed_at')
            ->orderByDesc('id')
            ->first();

        $this->selectedAdminTarget = $node;

        if ($session === null) {
            return;
        }

        app(AdminTerminalService::class)->close($session);
        $this->forgetEmbedTicket($session);

        Notification::make()
            ->title('Shell closed')
            ->body('The listener was stopped and its credential revoked.')
            ->success()
            ->send();
    }

    /**
     * This person's live shell on the selected node, if there is one.
     *
     * Scoped to the signed-in user rather than to "the newest row for this node": a
     * node can have one shell per person, and an administrator must never be shown
     * another administrator's terminal.
```

**Cuplikan source — [Terminal.php · 425–461](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/Terminal.php#L425-L461)**

```php
    public function adminSessionState(): array
    {
        $session = $this->adminSession();

        if ($session === null) {
            return [
                'connected' => false,
                'reachable' => false,
                'label' => 'Disconnected',
                'duration' => 'Not started',
            ];
        }

        $connected = app(AdminTerminalService::class)->isConnected($session);
        $reachable = (bool) config('infrastructure.terminal.browser_access_enabled');

        return [
            'connected' => $connected,
            'reachable' => $reachable,
            'label' => match (true) {
                ! $connected => 'Disconnected',
                ! $reachable => 'Not reachable',
                default => 'Connected',
            },
            'duration' => $session->created_at === null
                ? 'Not started'
                : sprintf(
                    '%02d:%02d:%02d',
                    intdiv((int) $session->created_at->diffInSeconds(now()), 3600),
                    intdiv((int) $session->created_at->diffInSeconds(now()) % 3600, 60),
                    (int) $session->created_at->diffInSeconds(now()) % 60,
                ),
        ];
    }

    /**
     * @return list<array{key:string,name:string,role:string,address:?string,health:string,healthLabel:string,detail:?string}>
```

**Cuplikan source — [AdminTerminalService.php · 244–268](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Services/Terminal/AdminTerminalService.php#L244-L268)**

```php
    public function close(TerminalSession $session): void
    {
        $pid = (int) $session->pid;

        if ($pid > 0) {
            $this->terminate($pid);
        }

        $this->slotAuth()->revoke((int) $session->ttyd_port);
        $this->embedTickets()->revoke((int) $session->ttyd_port);

        $session->forceFill(['closed_at' => Carbon::now()])->save();

        $this->activity->record(
            actor: $session->user,
            action: self::ACTION_CLOSE,
            resource: null,
            status: 'completed',
            description: sprintf(
                'Administrative shell on %s closed.',
                $session->target_node ?? 'a node',
            ),
        );
    }

```

## Hasil Pengujian

**Pengujian fungsional bersama tim: PASS.** Modul terminal operasional dapat digunakan.

### Rincian pemeriksaan per fitur

| ID | Skenario | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|
| ADM-TERM-01 | Akses Terminal | Route terminal Admin tersedia. | GET /admin/terminal terverifikasi. | PASS — implementasi |
| ADM-TERM-02 | Pilih target | Target dipilih dari daftar yang diizinkan. | Handler openAdminSessionFor dan allowlist tersedia. | PASS — implementasi |
| ADM-TERM-03 | Open Shell | Kontrol terhubung ke backend pembuka sesi. | Binding Open Shell lolos audit. | PASS — implementasi |
| ADM-TERM-04 | Close Shell | Kontrol terhubung ke handler penutupan sesi. | Binding Close Shell lolos audit. | PASS — implementasi |
| ADM-TERM-05 | Otorisasi sesi | Service membatasi role operator. | Guard role ditemukan pada source. | PASS — implementasi |

PASS — implementasi: pemeriksaan route, binding, handler atau source. PASS — runtime: hasil eksekusi yang tercatat. [Rekap pengujian tim dan bukti teknis](../evidence/2026-12-07-portal-source-audit.md).
