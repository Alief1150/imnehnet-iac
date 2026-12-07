# 03.03 — Admin Infrastructure

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot source 891d542](https://github.com/Alief1150/imnehnet-iac/commit/891d54256e4e6a687b16a769d81687e14a42a281) · uraian per gambar terbaru  
**Rute:** `/admin/infrastructure`

## 1. Fungsi dan alur

Infrastructure menjelaskan management/compute/attacker plane, host, jaringan dan stack. Service membentuk snapshot topologi dan health; Blade menampilkan snapshot. Cache topologi 30 detik dan polling 15 detik, sehingga bukan hard real-time.

## 2. Implementasi per gambar dan action

Cuplikan source asli ditautkan ke snapshot GitHub. Setiap gambar memiliki pembahasan fungsi, alur, validasi dan dampak tersendiri; bukti UI tidak otomatis membuktikan operasi runtime.

### 2.1 Overview dan plane

![Overview halaman dan ringkasan plane.](../../images/03-admin/03-infrastructure/01-infrastructure-overview.png)

*Bukti: `01-infrastructure-overview.png` — Overview halaman dan ringkasan plane.*

**Fungsi dan mekanisme implementasi**

Page mendelegasikan statusSummary dan snapshot topologi ke service. Data mencakup planes, host, segments, published access dan stack; Blade membaca snapshot bukan membuat verdict sendiri. Cache dan polling menyebabkan informasi memiliki usia tertentu. Kartu overview tidak membuktikan semua jalur jaringan dapat dijangkau.

**Cuplikan source — [Infrastructure.php · 55–58](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/Infrastructure.php#L55-L58)**

```php
    public function statusSummary(): array
    {
        return app(InfrastructureStatusService::class)->summary();
    }
```

**Cuplikan source — [InfrastructureTopologyService.php · 46–75](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Services/InfrastructureTopologyService.php#L46-L75)**

```php
    private const TTL_SECONDS = 30;

    public function __construct(private readonly CommandRunner $commands) {}

    /**
     * @return array<string, mixed>
     */
    public function topology(): array
    {
        return Cache::remember(
            'infrastructure.topology',
            now()->addSeconds(self::TTL_SECONDS),
            fn (): array => [
                'planes' => $this->planes(),
                'publishedAccess' => $this->publishedAccess(),
                'hosts' => $this->hosts(),
                'segments' => $this->segments(),
                'stack' => $this->stack(),

                // A string, not a Carbon instance.
                //
                // This array is cached, and cache serialises what it is given. A Carbon
                // object comes back out as __PHP_Incomplete_Class, which Carbon::parse()
                // then refuses — so the page 500s on the header action that reads this
                // timestamp. Storing the formatted value keeps the same information and
                // survives the round trip.
                'collectedAt' => Carbon::now()->toIso8601String(),
            ],
        );
    }
```

**Cuplikan source — [infrastructure.blade.php · 38–45](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/infrastructure.blade.php#L38-L45)**

```blade
    <div wire:poll.15s>
    @php
        $topology = $this->topology();
        $planes = $topology['planes'] ?? [];
        $hosts = $topology['hosts'] ?? [];
        $segments = $topology['segments'] ?? [];
        $stack = $topology['stack'] ?? [];
    @endphp
```

### 2.2 Host and VM Overview

![Tiga kartu IAAS-MGMT, LAB-ENV, LAB-ATK, role, IP, Tailscale dan health.](../../images/03-admin/03-infrastructure/02-host-topology.png)

*Bukti: `02-host-topology.png` — Tiga kartu IAAS-MGMT, LAB-ENV, LAB-ATK, role, IP, Tailscale dan health.*

**Fungsi dan mekanisme implementasi**

hosts() membentuk management host lokal dan compute/attacker plane dari alamat remote/konfigurasi. healthKey menghubungkan host dengan probe, lalu healthLabel mengubah verdict menjadi badge Healthy/Offline/Degraded/Unverified. Blade mengiterasi host dan menampilkan nama, role, alamat serta health; fallback alamat tidak berarti host tidak ada.

**Cuplikan source — [InfrastructureTopologyService.php · 199–237](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Services/InfrastructureTopologyService.php#L199-L237)**

```php
    private function hosts(): array
    {
        $health = app(InfrastructureStatusService::class)->summary();
        $tailscale = $this->tailscaleAddresses();

        $hosts = [
            [
                'name' => 'IAAS-MGMT',
                'hostname' => (string) gethostname(),
                'role' => 'Management Plane',
                'roleDetail' => 'Portal, orchestration, and the database',
                'address' => $this->localAddress(),
                'tailscale' => $tailscale['self'] ?? null,
                'icon' => 'server',
                'tone' => 'success',
                // Not `management_plane`, which is the *group* this service is filed
                // under. The summary is keyed by probe, and the probe for this host is
                // `iaas_mgmt`. Using the group name made the row read "Unverified" while
                // the same probe reported the host healthy on the plane card above it.
                'healthKey' => 'iaas_mgmt',
            ],
        ];

        foreach (['LAB-ENV' => 'lab-env', 'LAB-ATK' => 'lab-atk'] as $name => $remote) {
            $hosts[] = [
                'name' => $name,
                'hostname' => $remote,
                'role' => $remote === 'lab-env' ? 'Lab Compute' : 'Attacker Plane',
                'roleDetail' => $remote === 'lab-env'
                    ? 'Student victim environments and the target services'
                    : 'Attacker tooling and paired attacker containers',
                'address' => $this->remoteAddress($remote) ?? $this->configuredPlaneAddress($remote),
                'tailscale' => $tailscale[$remote] ?? null,
                'icon' => $remote === 'lab-env' ? 'database' : 'server',
                'tone' => $remote === 'lab-env' ? 'info' : 'error',
                'healthKey' => $remote === 'lab-env' ? 'lab_env' : 'incus_atk',
                'remote' => $remote,
            ];
        }
```

**Cuplikan source — [InfrastructureTopologyService.php · 239–272](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Services/InfrastructureTopologyService.php#L239-L272)**

```php
        foreach ($hosts as $index => $host) {
            $probe = $health[$host['healthKey']] ?? null;

            if ($probe === null && isset($host['remote'])) {
                $probed = $this->probePlane($host['remote']);
                $status = $probed['status'];
                $detail = $probed['summary'];
            } else {
                $status = match ($probe['status'] ?? null) {
                    'healthy' => 'healthy',
                    'offline', 'down' => 'offline',
                    null => 'unknown',
                    default => 'degraded',
                };

                $detail = $probe['summary'] ?? null;
            }

            // A plane whose address could not be determined is shown without one rather
            // than with an empty box: an operator reading "not determined" learns
            // something, an empty cell teaches nothing.
            $hosts[$index]['health'] = $status;
            $hosts[$index]['healthLabel'] = match ($status) {
                'healthy' => 'Healthy',
                'offline' => 'Offline',
                'degraded' => 'Degraded',
                default => 'Unverified',
            };
            $hosts[$index]['addressKnown'] = filled($host['address']);
            $hosts[$index]['detail'] = $detail;
        }

        return $hosts;
    }
```

**Cuplikan source — [infrastructure.blade.php · 180–183](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/infrastructure.blade.php#L180-L183)**

```blade
                                    <h3 class="text-sm font-semibold">{{ $host['name'] }}</h3>
                                    <p class="font-mono text-xs text-base-content/55">
                                        {{ $host['hostname'] }}
                                    </p>
```

### 2.3 Network Segments

![Daftar network dan CIDR.](../../images/03-admin/03-infrastructure/03-network-segments.png)

*Bukti: `03-network-segments.png` — Daftar network dan CIDR.*

**Fungsi dan mekanisme implementasi**

segments() menyusun management network dan network remote yang memiliki alamat IPv4; data CIDR/bridge disajikan ke Blade. Ini representasi topologi yang dibaca service, bukan pengujian paket antar-container. Keberadaan network dan CIDR belum membuktikan kebijakan ACL/default-deny berfungsi.

**Cuplikan source — [InfrastructureTopologyService.php · 284–331](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Services/InfrastructureTopologyService.php#L284-L331)**

```php
    private function segments(): array
    {
        $segments = [];

        // The management LAN is this machine's own address space, so there is nothing to
        // ask Incus about. Read from the interface instead of declared, for the same
        // reason the hosts are read rather than listed.
        $local = $this->localAddress();

        if ($local !== null && str_starts_with($local, '192.168.100.')) {
            $segments[] = [
                'name' => 'MGMT',
                'cidr' => '192.168.100.0/24',
                'description' => 'Infrastructure and management network',
                'tone' => 'success',
                'source' => 'measured on this interface',
            ];
        }

        foreach ([
            ['lab-env', '10.20', 'success', 'Lab victim networks'],
            ['lab-atk', '10.30', 'warning', 'Attacker container networks'],
        ] as [$remote, $prefix, $tone, $description]) {
            foreach ($this->remoteNetworks($remote) as $network) {
                $address = $network['ipv4'] ?? null;

                if ($address === null) {
                    continue;
                }

                // 10.20.0.1/24 is the bridge's own address; the segment is the range it
                // hands out, which is what an operator needs to read.
                $segments[] = [
                    'name' => sprintf('%s on %s', $network['name'], $remote),
                    'cidr' => $address,
                    'description' => sprintf(
                        'Incus bridge network on %s (%s)',
                        $remote,
                        $description,
                    ),
                    'tone' => $tone,
                    'source' => 'measured from '.$remote,
                ];
            }
        }

        return $segments;
    }
```

**Cuplikan source — [infrastructure.blade.php · 240–265](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/infrastructure.blade.php#L240-L265)**

```blade

        <section class="card border border-base-content/10 shadow-sm">
            <div class="card-body gap-3 p-4">
                <div>
                    <h2 class="card-title text-base">Network Segments</h2>
                    <p class="mt-1 text-sm text-base-content/60">
                        Platform networks and their address spaces.
                    </p>
                </div>

                @if (count($segments) === 0)
                    <p class="rounded-lg border border-dashed border-base-content/15 p-4 text-sm text-base-content/55">
                        No network segment could be read from either plane.
                    </p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="text-[11px] uppercase tracking-wide text-base-content/50">
                                <tr>
                                    <th class="py-2 pr-4 font-medium">Segment</th>
                                    <th class="py-2 pr-4 font-medium">CIDR</th>
                                    <th class="py-2 font-medium">Description</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($segments as $segment)
```

### 2.4 Service Probes

![Daftar probe dan verdict layanan.](../../images/03-admin/03-infrastructure/04-service-probes.png)

*Bukti: `04-service-probes.png` — Daftar probe dan verdict layanan.*

**Fungsi dan mekanisme implementasi**

statusSummary memanggil service kesehatan yang menyediakan verdict. Page memetakan key probe ke ikon untuk presentasi, bukan melakukan diagnosis baru dari ikon tersebut. Health layanan dapat berbeda dari freshness metric dan keadaan lab; gunakan timestamp/hasil probe aktual.

**Cuplikan source — [Infrastructure.php · 55–58](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/Infrastructure.php#L55-L58)**

```php
    public function statusSummary(): array
    {
        return app(InfrastructureStatusService::class)->summary();
    }
```

**Cuplikan source — [Infrastructure.php · 138–154](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/Infrastructure.php#L138-L154)**

```php
    public function probeIcon(string $key): string
    {
        return match ($key) {
            'iaas_mgmt' => 'server',
            'lab_env' => 'box',
            'incus' => 'layers',
            'database' => 'database',
            'prometheus' => 'activity',
            'grafana' => 'chart-bar',
            'blackbox' => 'radio',
            'opentofu' => 'boxes',
            'ansible' => 'workflow',
            'automation' => 'cog',
            'wazuh' => 'shield',
            default => 'circle',
        };
    }
```

### 2.5 Provisioning Stack

![Daftar teknologi provisioning yang tampil.](../../images/03-admin/03-infrastructure/05-provisioning-stack.png)

*Bukti: `05-provisioning-stack.png` — Daftar teknologi provisioning yang tampil.*

**Fungsi dan mekanisme implementasi**

Snapshot memuat daftar teknologi provisioning; Blade merender stack. OpenTofu mengelola resource/desired state dan Ansible konfigurasi guest; tampilnya nama teknologi bukan bukti versi terpasang pada semua node. Ketersediaan pada management VM berbeda dari physical host. Modul ini tidak menjalankan apply saat dibuka.

**Cuplikan source — [InfrastructureTopologyService.php · 46–75](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Services/InfrastructureTopologyService.php#L46-L75)**

```php
    private const TTL_SECONDS = 30;

    public function __construct(private readonly CommandRunner $commands) {}

    /**
     * @return array<string, mixed>
     */
    public function topology(): array
    {
        return Cache::remember(
            'infrastructure.topology',
            now()->addSeconds(self::TTL_SECONDS),
            fn (): array => [
                'planes' => $this->planes(),
                'publishedAccess' => $this->publishedAccess(),
                'hosts' => $this->hosts(),
                'segments' => $this->segments(),
                'stack' => $this->stack(),

                // A string, not a Carbon instance.
                //
                // This array is cached, and cache serialises what it is given. A Carbon
                // object comes back out as __PHP_Incomplete_Class, which Carbon::parse()
                // then refuses — so the page 500s on the header action that reads this
                // timestamp. Storing the formatted value keeps the same information and
                // survives the round trip.
                'collectedAt' => Carbon::now()->toIso8601String(),
            ],
        );
    }
```

**Cuplikan source — [infrastructure.blade.php · 44–44](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/infrastructure.blade.php#L44-L44)**

```blade
        $stack = $topology['stack'] ?? [];
```

**Cuplikan source — [infrastructure.php · 1–15](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/config/infrastructure.php#L1-L15)**

```php
<?php

return [
    'probe_timeout_seconds' => 3,

    // Cached for a short window so a dashboard refresh does not fan out into
    // one probe per widget.
    'resource_cache_seconds' => 10,

    // Thresholds used to turn raw percentages into the status vocabulary
    // defined in the specification: healthy / degraded / offline / unknown.
    'resource_degraded_percent' => 75,
    'resource_critical_percent' => 90,

    /*
```

## Hasil Pengujian

**Pengujian fungsional bersama tim: PASS.** Informasi infrastruktur berhasil ditampilkan.

### Rincian pemeriksaan per fitur

| ID | Skenario | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|
| ADM-INF-01 | Akses Infrastructure | Route halaman tersedia. | GET /admin/infrastructure terverifikasi. | PASS — implementasi |
| ADM-INF-02 | Host and VM Overview | Data host disediakan oleh topology(). | Method topology dan pemetaan host terverifikasi. | PASS — implementasi |
| ADM-INF-03 | Network Segments | Data segmen jaringan berasal dari service. | Pemetaan segmen tersedia pada source. | PASS — implementasi |
| ADM-INF-04 | Service Probes | Ringkasan health menggunakan service bersama. | Method statusSummary terverifikasi. | PASS — implementasi |
| ADM-INF-05 | Provisioning Stack | Modul OpenTofu dapat ditemukan pada path efektif. | Path /home/iaas/imnehnet-iac/tofu dan OpenTofu 1.12.6 terverifikasi 5 Desember. | PASS — runtime |

PASS — implementasi: pemeriksaan route, binding, handler atau source. PASS — runtime: hasil eksekusi yang tercatat. [Rekap pengujian tim dan bukti teknis](../evidence/2026-12-07-portal-source-audit.md).
