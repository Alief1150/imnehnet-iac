# 03.04 — Admin Monitoring

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot source 891d542](https://github.com/Alief1150/imnehnet-iac/commit/891d54256e4e6a687b16a769d81687e14a42a281) · uraian per gambar terbaru  
**Rute:** `/admin/monitoring`

## 1. Fungsi dan alur

Monitoring membaca telemetry host, tiga VM Prometheus, inventory fisik Incus dan health endpoint. Backend menyediakan dataset, Blade merender angka dan ApexCharts mengelola grafik; tiap dataset memiliki freshness berbeda.

## 2. Implementasi per gambar dan action

Cuplikan source asli ditautkan ke snapshot GitHub. Setiap gambar memiliki pembahasan fungsi, alur dan batas bukti tersendiri.

### 2.1 Monitoring overview

![Halaman Monitoring lengkap.](../../images/03-admin/04-monitoring/01-monitoring-overview.png)

*Bukti: `01-monitoring-overview.png` — Halaman Monitoring lengkap.*

**Fungsi dan mekanisme implementasi**

Page menyiapkan dataset host, VM, inventory dan health yang berasal dari service berbeda. Blade memanggil metode page dan polling 10 detik memperbarui tampilan; interval ini tidak menjamin data sumber baru. Setiap sumber memiliki freshness sendiri, sehingga unavailable tidak disamakan dengan nol. Modul bersifat observasi.

**Cuplikan source — [Monitoring.php · 22–35](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/Monitoring.php#L22-L35)**

```php
    public function hostDetails(): array
    {
        return app(\App\Services\MonitoringHostDetailsService::class)->summary();
    }

    public function physicalHost(): array

    {

        return app(\App\Services\MonitoringHostService::class)->summary();

    }


```

**Cuplikan source — [monitoring.blade.php · 1–21](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/monitoring.blade.php#L1-L21)**

```blade
{{-- monitoring-inventory-wib-v2 --}}
<x-filament-panels::page>
    @php
        $resources = $this->resources();
        $physicalHost = $this->physicalHost();
        $hostDetails = $this->hostDetails();
        $trends = $this->trends();
        $inventory = $this->containerInventory();
        $backends = $this->backends();
        $health = $this->health();
        $vmSeries = $this->vmSeries();
        $metricNames = ['cpu' => 'Average CPU', 'memory' => 'Average Memory', 'storage' => 'Average Storage'];
        $metricIcons = ['cpu' => 'cpu', 'memory' => 'memory-stick', 'storage' => 'hard-drive'];
        $metricColors = ['cpu' => '#14b8a6', 'memory' => '#3b82f6', 'storage' => '#f59e0b'];
        $statusTone = fn ($status) => match ($status) {
            'healthy' => 'badge-success', 'degraded' => 'badge-warning', 'offline' => 'badge-error',
            default => 'badge-soft badge-neutral',
        };
    @endphp

    <div wire:poll.10s class="space-y-4" data-im-monitoring>
```

### 2.2 Physical Host dan Storage & Swap Health

![Physical Host serta Storage & Swap Health dalam satu gambar.](../../images/03-admin/04-monitoring/02-physical-host.png)

*Bukti: `02-physical-host.png` — Physical Host serta Storage & Swap Health dalam satu gambar.*

**Fungsi dan mekanisme implementasi**

hostDetails dan physicalHost membaca telemetry host; tampilan CPU, RAM, disk, swap serta kapasitas bersumber dari service, bukan jumlah VM. Blade menggunakan kondisi live/fresh untuk menyatakan data yang tersedia. Storage dan Swap ditampilkan dalam bagian host yang sama, termasuk fallback apabila metric tidak tersedia. Nilai persentase dan kapasitas perlu dibaca bersama timestamp.

**Cuplikan source — [Monitoring.php · 22–35](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/Monitoring.php#L22-L35)**

```php
    public function hostDetails(): array
    {
        return app(\App\Services\MonitoringHostDetailsService::class)->summary();
    }

    public function physicalHost(): array

    {

        return app(\App\Services\MonitoringHostService::class)->summary();

    }


```

**Cuplikan source — [monitoring.blade.php · 153–183](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/monitoring.blade.php#L153-L183)**

```blade

                                $v = $m['percent'] ?? null;

                                $live = ($m['status'] ?? '') === 'live';

                                $tone = $live ? 'badge-success' : 'badge-warning';

                            @endphp



                            <div class="im-v2-host-divider">

                                <div class="flex flex-wrap items-center justify-between gap-1">

                                    <span class="text-xs text-base-content/65">{{ $label }} Usage</span>

                                    <span class="badge badge-xs {{ $tone }}">

                                        {{ $live ? 'Live' : 'No Data / Stale' }}

                                    </span>

                                </div>



                                <div class="mt-2 text-2xl font-semibold tabular-nums">

                                    {{ $live && is_numeric($v) ? number_format((float)$v,1).'%' : 'n/a' }}

```

**Cuplikan source — [monitoring.blade.php · 345–387](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/monitoring.blade.php#L345-L387)**

```blade


                            <div class="progress h-1.5 bg-base-200">

                                <div class="progress-bar"

                                     style="width: {{ $fresh && is_numeric($pct) ? min(100, max(0, (float) $pct)) : 0 }}%; background-color: {{ $color }}"></div>

                            </div>



                            <p class="text-xs text-base-content/60">

                                @if ($fresh && is_numeric($disk['available_gib'] ?? null))

                                    {{ number_format((float) $disk['available_gib'], $key === 'swap' ? 2 : 1) }} GiB available

                                @else

                                    Telemetry unavailable or stale

                                @endif

                            </p>

                        </div>

                    </article>

                @endforeach

            </div>

        </section>
</details>



        



```

### 2.3 VM metrics

![Tiga kartu VM dan freshness.](../../images/03-admin/04-monitoring/03-vm-metrics.png)

*Bukti: `03-vm-metrics.png` — Tiga kartu VM dan freshness.*

**Fungsi dan mekanisme implementasi**

vmSeries menyediakan dataset tiga VM dengan peran berbeda. Blade merender satu kartu per VM, mengaitkan nama/role dan freshness dengan data valid. Fresh/No Data/Stale membedakan telemetry yang dapat dipakai dari data hilang atau lama. Kartu ini tidak menjamin semua container pada VM berjalan.

**Cuplikan source — [Monitoring.php · 73–76](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/Monitoring.php#L73-L76)**

```php
    public function vmSeries(): array
    {
        return app(MonitoringVmSeriesService::class)->series();
    }
```

**Cuplikan source — [monitoring.blade.php · 389–438](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/monitoring.blade.php#L389-L438)**

```blade
            <div class="flex flex-wrap items-center gap-2"><h3 class="text-base font-semibold">Virtual Machines</h3><span class="text-xs text-base-content/60">3 monitored VMs · Prometheus</span></div>
            <div class="grid grid-cols-1 gap-3 lg:grid-cols-3">
                @foreach (['IAAS-MGMT' => 'Management plane', 'LAB-ENV' => 'Defender plane', 'LAB-ATK' => 'Attacker plane'] as $vmName => $vmRole)
                    @php
                        $vmLatest = [];
                        $vmTimes = [];
                        foreach (['cpu', 'memory', 'storage'] as $metricKey) {
                            $points = $vmSeries[$metricKey][$vmName] ?? [];
                            $point = is_array($points) && $points !== [] ? end($points) : null;
                            $ts = $point['x'] ?? null;
                            $age = is_numeric($ts) ? max(0, (int) (now()->timestamp - ((float) $ts / 1000))) : null;
                            $valid = is_numeric($point['y'] ?? null) && $age !== null && $age <= 90;
                            $vmLatest[$metricKey] = $valid ? (float) $point['y'] : null;
                            if ($valid) $vmTimes[] = $age;
                        }
                        $vmLive = count($vmTimes) === 3;
                    @endphp
                    <article class="card min-w-0 border border-base-content/10 shadow-sm">
                        <div class="card-body gap-3 p-4">
                            <div class="flex items-center justify-between gap-2"><div><h4 class="font-semibold">{{ $vmName }}</h4><p class="text-xs text-base-content/55">{{ $vmRole }}</p></div><span class="badge badge-sm {{ $vmLive ? 'badge-success' : 'badge-warning' }}">{{ $vmLive ? 'Fresh' : 'No Data / Stale' }}</span></div>
                            @foreach (['cpu' => 'CPU', 'memory' => 'Memory', 'storage' => 'Storage'] as $key => $label)
                                @php $v = $vmLatest[$key]; @endphp
                                <div class="flex items-center gap-3 text-xs"><span class="w-14 shrink-0 text-base-content/70">{{ $label }}</span><span class="w-12 shrink-0 text-right font-semibold tabular-nums">{{ $v !== null ? number_format($v, 1).'%' : 'n/a' }}</span><div class="progress h-1.5 flex-1 bg-base-200"><div class="progress-bar" style="width: {{ $v !== null ? min(100, max(0, $v)) : 0 }}%; background-color: {{ $metricColors[$key] }}"></div></div></div>
                            @endforeach
                            <p class="border-t border-base-content/10 pt-2 text-[11px] text-base-content/55">{{ $vmLive ? 'Last sample: '.max($vmTimes).'s ago' : 'Telemetry incomplete or outdated' }} · Prometheus</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
            <section class="card min-w-0 border border-base-content/10 shadow-sm xl:col-span-2">
                <div class="card-body gap-3 p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 class="card-title text-base">Infrastructure Performance</h3>
                            <p class="text-xs text-base-content/60">30-minute Prometheus history · IAAS-MGMT, LAB-ENV, LAB-ATK</p>
                        </div>
                        <div class="join" role="group" aria-label="Performance metric">
                            <button type="button" class="btn btn-sm join-item btn-primary" data-monitor-metric="cpu">CPU</button>
                            <button type="button" class="btn btn-sm join-item btn-soft" data-monitor-metric="memory">Memory</button>
                            <button type="button" class="btn btn-sm join-item btn-soft" data-monitor-metric="storage">Storage</button>
                        </div>
                    </div>
                    <div wire:ignore class="min-w-0" data-monitor-chart style="height:290px"></div>
                    <div class="flex flex-wrap items-center gap-4 text-xs text-base-content/70">
                        <span><span class="mr-1 inline-block size-2.5 rounded-full bg-teal-500"></span>IAAS-MGMT</span>
                        <span><span class="mr-1 inline-block size-2.5 rounded-full bg-blue-500"></span>LAB-ENV</span>
                        <span><span class="mr-1 inline-block size-2.5 rounded-full bg-amber-500"></span>LAB-ATK</span>
```

### 2.4 Telemetry Endpoints

![Status endpoint monitoring.](../../images/03-admin/04-monitoring/04-telemetry-endpoints.png)

*Bukti: `04-telemetry-endpoints.png` — Status endpoint monitoring.*

**Fungsi dan mekanisme implementasi**

Page memanggil backends dan health untuk status endpoint; Blade memetakan data endpoint menjadi badge dan waktu pengecekan. Status Healthy mengacu pada probe layanan, tidak menjamin setiap metric fresh. Periksa endpoint yang gagal secara terpisah dari host dan inventory.

**Cuplikan source — [Monitoring.php · 53–64](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/Monitoring.php#L53-L64)**

```php
    public function health(): array
    {
        return app(InfrastructureStatusService::class)->summary();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function backends(): array
    {
        return app(MonitoringService::class)->backends();
    }
```

**Cuplikan source — [monitoring.blade.php · 482–516](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/monitoring.blade.php#L482-L516)**

```blade
                        <h3 class="card-title text-base">Telemetry Endpoints</h3>
                        <span class="badge badge-soft badge-info badge-sm">Service Health</span>
                    </div>
                    <div class="divide-y divide-base-content/10">
                        @foreach ($backends as $backend)
                            @php
                                $probe = $health[$backend['key']] ?? [];
                                $effectiveStatus = $backend['status'];
                            @endphp
                            <div class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="size-2 shrink-0 rounded-full {{ $effectiveStatus === 'healthy' ? 'bg-success' : ($effectiveStatus === 'offline' ? 'bg-error' : 'bg-warning') }}"></span>
                                        <span class="text-sm font-semibold">{{ $backend['label'] }}</span>
                                    </div>
                                    <div class="truncate text-xs text-base-content/55">{{ $backend['scope'] }}</div>
                                </div>
                                {{-- Endpoint reachability and authenticated data access are separate checks. --}}
                                <div class="flex shrink-0 items-center gap-2">
                                    @if (isset($probe['latency_ms']) && is_numeric($probe['latency_ms']))
                                        <span class="font-mono text-xs text-base-content/60">{{ $probe['latency_ms'] }}ms</span>
                                    @endif
                                    <span class="badge badge-sm {{ $statusTone($effectiveStatus) }}">{{ str_replace('_', ' ', $effectiveStatus) }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <p class="text-[11px] text-base-content/55">Backend health is independent of resource telemetry. Wazuh authentication may require configuration.</p>
                </div>
            </section>

            <section class="card min-w-0 border border-base-content/10 shadow-sm" aria-label="Live Data Integrity">
                <div class="card-body gap-3 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="card-title text-base">Live Data Integrity</h3>
```

### 2.5 Container State dan inventory Incus

![Donut Running/Stopped/Other dan timestamp.](../../images/03-admin/04-monitoring/05-container-state.png)

*Bukti: `05-container-state.png` — Donut Running/Stopped/Other dan timestamp.*

**Fungsi dan mekanisme implementasi**

containerInventory membaca shared cache; collector CLI dengan lock membaca kedua remote, menghitung Running/Stopped/Other dan memperbarui observasi runtime DB hanya pada record yang memenuhi guard. Blade menampilkan n/a jika tidak tersedia dan membedakan partial/stale. JavaScript refresh setiap 5 detik memvalidasi freshness, dua plane dan jumlah sebelum merender donut. Collector terpisah berinterval 10 detik setelah selesai, stale 45 detik. Jumlah fisik dapat mencakup instance unmanaged; bukan jumlah sesi Student.

**Cuplikan source — [Monitoring.php · 67–70](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/Monitoring.php#L67-L70)**

```php
    public function containerInventory(): array
    {
        return app(IncusInventoryMonitoringService::class)->summary();
    }
```

**Cuplikan source — [IncusInventoryMonitoringService.php · 53–73](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Services/IncusInventoryMonitoringService.php#L53-L73)**

```php
    public function refresh(): array
    {
        if (! app()->runningInConsole()) {
            throw new RuntimeException('Incus inventory refresh is CLI-only.');
        }

        $lock = Cache::lock(
            'monitoring.incus.inventory.refresh.lock',
            60
        );

        if (! $lock->get()) {
            return $this->summary();
        }

        try {
            return $this->collectInventory();
        } finally {
            $lock->release();
        }
    }
```

**Cuplikan source — [monitoring.blade.php · 448–475](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/monitoring.blade.php#L448-L475)**

```blade
                        <p class="text-xs text-base-content/60">Incus inventory · LAB-ENV + LAB-ATK</p>
                    </div>
                    <div wire:ignore data-incus-donut style="height:240px"></div>
                    <div class="grid grid-cols-3 gap-2 text-center text-xs">
                        @foreach (['running' => 'Running', 'stopped' => 'Stopped', 'other' => 'Other'] as $key => $label)
                            <div>
                                <div class="text-lg font-semibold tabular-nums">{{ $inventory['available'] ? ($inventory[$key] ?? 0) : 'n/a' }}</div>
                                <div class="text-base-content/60">{{ $label }}</div>
                            </div>
                        @endforeach
                    </div>
                    @if (($inventory['freshness'] ?? 'missing') !== 'fresh')
                        <p class="text-xs text-warning">{{ ($inventory['freshness'] ?? '') === 'stale' ? 'Incus snapshot stale; waiting for scheduled refresh.' : 'Incus snapshot unavailable; run monitoring:refresh-incus as iaas.' }}</p>
                    @elseif (($inventory['available'] ?? 0) < 2)
                        <p class="text-xs text-warning">{{ ($inventory['available'] ?? 0) === 0 ? 'Incus inventory unavailable on both planes.' : 'Partial inventory: one plane unavailable.' }} · {{ filled($inventory['updated_at'] ?? null)
    ? \Carbon\Carbon::parse($inventory['updated_at'])
        ->setTimezone('Asia/Jakarta')
        ->format('d M Y, H:i:s').' WIB'
    : 'No Data' }}</p>
                    @else
                        <p class="text-xs text-base-content/60">{{ $inventory['total'] }} containers across both planes · Updated {{ filled($inventory['updated_at'] ?? null)
    ? \Carbon\Carbon::parse($inventory['updated_at'])
        ->setTimezone('Asia/Jakarta')
        ->format('d M Y, H:i:s').' WIB'
    : 'No Data' }}</p>
                    @endif
                </div>
            </section>
```

**Cuplikan source — [monitoring.blade.php · 714–761](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/monitoring.blade.php#L714-L761)**

```blade
                    const inventory = await $wire.containerInventory();

                    if (
                        !inventory ||
                        inventory.freshness !== 'fresh' ||
                        Number(inventory.available) !== 2
                    ) {
                        donut.updateSeries([]);
                        return;
                    }

                    const counts = [
                        inventory.running,
                        inventory.stopped,
                        inventory.other,
                    ].map(Number);

                    const valid = counts.every(
                        value => Number.isFinite(value) && value >= 0
                    );

                    if (
                        !valid ||
                        Number(inventory.total) !==
                            counts.reduce((sum, value) => sum + value, 0)
                    ) {
                        donut.updateSeries([]);
                        return;
                    }

                    donut.updateSeries(
                        counts.some(value => value > 0)
                            ? counts
                            : []
                    );
                } catch (error) {
                    donut.updateSeries([]);
                } finally {
                    incusBusy = false;
                }
            };
            const tickClock = () => {
                const clock = root.querySelector('[data-monitor-clock]');
                if (clock) clock.textContent = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Jakarta', day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false }).format(new Date()) + ' WIB';
            };
            refreshVm(); refreshIncus(); tickClock();
            const interval = setInterval(refreshVm, 10000);
            const incusInterval = setInterval(refreshIncus, 5000);
```

### 2.6 Infrastructure Performance

![Grafik Average CPU/Memory/Storage.](../../images/03-admin/04-monitoring/06-infrastructure-performance.png)

*Bukti: `06-infrastructure-performance.png` — Grafik Average CPU/Memory/Storage.*

**Fungsi dan mekanisme implementasi**

Grafik menerima VM series dari backend dan dirender melalui ApexCharts. wire:ignore mencegah Livewire mengganti DOM chart; refresh VM mengambil data periodik dan memperbarui series valid. Jika refresh gagal, grafik terakhir dapat tetap terlihat; timestamp menjadi penting. Rata-rata CPU/Memory/Storage bukan nilai masing-masing VM dan bukan hasil pengujian throughput.

**Cuplikan source — [Monitoring.php · 73–76](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/Monitoring.php#L73-L76)**

```php
    public function vmSeries(): array
    {
        return app(MonitoringVmSeriesService::class)->series();
    }
```

**Cuplikan source — [monitoring.blade.php · 430–438](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/monitoring.blade.php#L430-L438)**

```blade
                            <button type="button" class="btn btn-sm join-item btn-soft" data-monitor-metric="memory">Memory</button>
                            <button type="button" class="btn btn-sm join-item btn-soft" data-monitor-metric="storage">Storage</button>
                        </div>
                    </div>
                    <div wire:ignore class="min-w-0" data-monitor-chart style="height:290px"></div>
                    <div class="flex flex-wrap items-center gap-4 text-xs text-base-content/70">
                        <span><span class="mr-1 inline-block size-2.5 rounded-full bg-teal-500"></span>IAAS-MGMT</span>
                        <span><span class="mr-1 inline-block size-2.5 rounded-full bg-blue-500"></span>LAB-ENV</span>
                        <span><span class="mr-1 inline-block size-2.5 rounded-full bg-amber-500"></span>LAB-ATK</span>
```

**Cuplikan source — [monitoring.blade.php · 680–712](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/monitoring.blade.php#L680-L712)**

```blade

                        const validHosts = hosts.filter(host =>
                            Array.isArray(group[host]) &&
                            group[host].length > 0
                        );

                        if (validHosts.length === 0) {
                            continue;
                        }

                        const previous = seriesData[key] ?? {};
                        const merged = { ...previous };

                        for (const host of validHosts) {
                            merged[host] = group[host];
                        }

                        seriesData[key] = merged;
                        changed = true;
                    }

                    if (changed) {
                        updateChart();
                    }
                } catch (error) {
                    // Preserve the last valid chart.
                } finally {
                    vmBusy = false;
                }
            };
            const refreshIncus = async () => {
                if (incusBusy || document.hidden) return;
                incusBusy = true;
```

### 2.7 Live Data Integrity

![Freshness dan timestamp sumber.](../../images/03-admin/04-monitoring/07-live-data-integrity.png)

*Bukti: `07-live-data-integrity.png` — Freshness dan timestamp sumber.*

**Fungsi dan mekanisme implementasi**

Bagian integrity menampilkan usia data host, VM dan inventory. Blade memeriksa freshness dan jumlah plane tersedia; inventory fresh hanya apabila kedua plane tersedia. Timestamp inventory dikonversi ke WIB. Freshness bukan status keamanan, dan endpoint Healthy tidak otomatis membuat semua series valid.

**Cuplikan source — [monitoring.blade.php · 523–545](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/monitoring.blade.php#L523-L545)**

```blade
                                <tr><td>IMNEHNET Host</td><td>{{ $hostAge !== null ? $hostAge.'s ago' : 'No Data' }}</td><td><span class="badge badge-sm {{ $hostOnline ? 'badge-success' : 'badge-warning' }}">{{ $hostOnline ? 'fresh' : 'stale / no data' }}</span></td></tr>
                                @foreach (['IAAS-MGMT', 'LAB-ENV', 'LAB-ATK'] as $vmName)
                                    @php
                                        $ages = [];
                                        foreach (['cpu','memory','storage'] as $metricKey) {
                                            $points = $vmSeries[$metricKey][$vmName] ?? [];
                                            $pt = is_array($points) && $points !== [] ? end($points) : null;
                                            $ts = $pt['x'] ?? null;
                                            if (is_numeric($ts) && is_numeric($pt['y'] ?? null)) $ages[] = (int) (now()->timestamp - ((float) $ts / 1000));
                                        }
                                        $age = count($ages) === 3 ? max($ages) : null;
                                        $fresh = $age !== null && $age >= -15 && $age <= 90;
                                    @endphp
                                    <tr><td>{{ $vmName }}</td><td>{{ $age !== null ? max(0, $age).'s ago' : 'No Data' }}</td><td><span class="badge badge-sm {{ $fresh ? 'badge-success' : 'badge-warning' }}">{{ $fresh ? 'fresh' : 'stale / no data' }}</span></td></tr>
                                @endforeach
                                @php
                                    $incusFresh = ($inventory['freshness'] ?? '') === 'fresh' && ($inventory['available'] ?? 0) === 2;
                                @endphp
                                <tr><td>Container Inventory</td><td>{{ filled($inventory['updated_at'] ?? null)
    ? \Carbon\Carbon::parse($inventory['updated_at'])
        ->setTimezone('Asia/Jakarta')
        ->format('d M Y, H:i:s').' WIB'
    : 'No Data' }}</td><td><span class="badge badge-sm {{ $incusFresh ? 'badge-success' : 'badge-warning' }}">{{ $incusFresh ? 'fresh' : 'stale / partial' }}</span></td></tr>
```

**Cuplikan source — [Monitoring.php · 83–91](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/Monitoring.php#L83-L91)**

```php
    public function refreshedAt(): ?Carbon
    {
        try {
            $checked = collect($this->health())->max('checked_at');

            return is_string($checked) ? Carbon::parse($checked) : null;
        } catch (Throwable) {
            return null;
        }
```

## Hasil Pengujian

**Pengujian fungsional bersama tim: PASS.** Halaman pemantauan infrastruktur dapat digunakan.

### Rincian pemeriksaan per fitur

| ID | Skenario | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|
| ADM-MON-01 | Akses Monitoring | Route /admin/monitoring tersedia. | Route GET terverifikasi 23 November. | PASS — implementasi |
| ADM-MON-02 | Physical Host dan Storage & Swap | Handler resource menyediakan data kapasitas host. | Method resources() lolos pemeriksaan; pemetaan host tersedia pada source. | PASS — implementasi |
| ADM-MON-03 | VM Metrics dan Performance | Series VM dan grafik mengambil data telemetry. | Handler dan binding chart tersedia pada source. | PASS — implementasi |
| ADM-MON-04 | Telemetry Endpoints | Status backend dibaca melalui handler health. | Method health() terverifikasi. | PASS — implementasi |
| ADM-MON-05 | Container State | Inventory menghitung status dari kedua plane. | 5 Desember: 2/2 plane tersedia; 35 instance, 6 Running, 29 Stopped, 0 Other. | PASS — runtime |
| ADM-MON-06 | Konsistensi runtime | Status record managed cocok dengan Incus. | 34/34 record cocok, 0 mismatch. | PASS — runtime |
| ADM-MON-07 | Collector otomatis | Timer aktif dan refresh inventory berhasil. | Service Result=success, ExecMainStatus=0; timer active. | PASS — runtime |
| ADM-MON-08 | Live Data Integrity | Freshness dan timestamp tersedia untuk UI. | Threshold 45 detik dan handler freshness terverifikasi pada source. | PASS — implementasi |

PASS — implementasi: pemeriksaan route, binding, handler atau source. PASS — runtime: hasil eksekusi yang tercatat. [Rekap pengujian tim dan bukti teknis](../evidence/2026-12-07-portal-source-audit.md).

## Pembaruan source production — 7 Desember 2026

Source Monitoring Blade telah disinkronkan ke [891d542](https://github.com/Alief1150/imnehnet-iac/commit/891d54256e4e6a687b16a769d81687e14a42a281); referensi lama di atas merupakan audit historis. Polling Blade 10 detik, grafik inventory 5 detik; inventory invalid/stale/partial ditangani tanpa menyamakan nilai tidak tersedia dengan nol. Label waktu inventory dirender dalam WIB. Lihat [source inventory panel](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/monitoring.blade.php#L448-L475), [freshness table](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/monitoring.blade.php#L539-L545), dan [refresh grafik](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/monitoring.blade.php#L714-L761). Source blob cocok production; bukan pengukuran runtime baru.
