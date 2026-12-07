# 03.04 — Admin Monitoring

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot e6f327d](https://github.com/Alief1150/imnehnet-iac/commit/e6f327d9926a576282cdadd3ac0b51d0cdd7b011)  
**Rute:** `/admin/monitoring`

## 1. Fungsi dan alur

Monitoring membaca telemetry host, tiga VM Prometheus, inventory fisik Incus dan health endpoint. Backend menyediakan dataset, Blade merender angka dan ApexCharts mengelola grafik; tiap dataset memiliki freshness berbeda.

## 2. Implementasi per komponen UI

Nama screenshot mengikuti manifest. Tautan yang belum berisi PNG adalah slot bukti. Cuplikan adalah bagian source pada snapshot, dengan indentasi diringkas; bukan file siap tempel. Penjelasan ditulis di luar kode.

### 2.1 Overview dan Physical Host

![Halaman Monitoring lengkap.](../../images/03-admin/04-monitoring/01-monitoring-overview.png)

*Bukti: `01-monitoring-overview.png` — Halaman Monitoring lengkap.*

![Physical Host serta Storage & Swap Health dalam satu gambar.](../../images/03-admin/04-monitoring/02-physical-host.png)

*Bukti: `02-physical-host.png` — Physical Host serta Storage & Swap Health dalam satu gambar.*

hostDetails dan physicalHost mengambil data service host. CPU/RAM/storage/swap ditampilkan dari telemetry; wire:poll.10s memperbarui Blade, tetapi data sumber memiliki usia sendiri.

**Cuplikan source** — [monitoring.blade.php · 21](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/monitoring.blade.php#L21)

```blade
<div wire:poll.10s class="space-y-4" data-im-monitoring>
```

**Source pendukung:** [Monitoring.php · 22-35](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/Monitoring.php#L22-L35) · [monitoring.blade.php · 128-387](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/monitoring.blade.php#L128-L387) · [MonitoringHostDetailsService.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/MonitoringHostDetailsService.php) · [MonitoringHostCapacityService.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/MonitoringHostCapacityService.php).

### 2.2 Virtual Machines dan Infrastructure Performance

![Tiga kartu VM dan freshness.](../../images/03-admin/04-monitoring/03-vm-metrics.png)

*Bukti: `03-vm-metrics.png` — Tiga kartu VM dan freshness.*

![Grafik Average CPU/Memory/Storage.](../../images/03-admin/04-monitoring/06-infrastructure-performance.png)

*Bukti: `06-infrastructure-performance.png` — Grafik Average CPU/Memory/Storage.*

vmSeries menyediakan dataset per VM. Badge Fresh/No Data/Stale memeriksa data tersedia. wire:ignore menjaga chart dari re-render; refreshVm 10 detik menggabungkan series valid, mempertahankan grafik terakhir jika refresh gagal. Jangan menganggap grafik tersimpan sama dengan telemetry fresh.

**Cuplikan source** — [monitoring.blade.php · 434](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/monitoring.blade.php#L434)

```blade
<div wire:ignore class="min-w-0" data-monitor-chart style="height:290px"></div>
```

**Cuplikan source** — [monitoring.blade.php · 745](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/monitoring.blade.php#L745)

```javascript
const interval = setInterval(refreshVm, 10000);
```

**Source pendukung:** [Monitoring.php · 73-76](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/Monitoring.php#L73-L76) · [monitoring.blade.php · 389-438](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/monitoring.blade.php#L389-L438) · [MonitoringVmSeriesService.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/MonitoringVmSeriesService.php).

### 2.3 Container State

![Donut Running/Stopped/Other dan timestamp.](../../images/03-admin/04-monitoring/05-container-state.png)

*Bukti: `05-container-state.png` — Donut Running/Stopped/Other dan timestamp.*

containerInventory membaca cache, bukan Incus langsung dari request web. CLI-only collector mengunci refresh selama 60 detik, membaca kedua remote dan menghitung status. Observasi DB diperbarui pada record READY/STOPPED yang memenuhi identity guard. Timer 10 detik setelah selesai; stale 45 detik. Donut mengambil cache setiap 5 detik dan dikosongkan saat invalid/stale/partial/error/zero. Angka Blade 10 detik terpisah; perbedaan singkat mungkin terjadi. Inventory dapat mencakup unmanaged audit instance.

**Cuplikan source** — [Monitoring.php · 67–70](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/Monitoring.php#L67-L70)

```php
public function containerInventory(): array
{
    return app(IncusInventoryMonitoringService::class)->summary();
}
```

**Cuplikan source** — [IncusInventoryMonitoringService.php · 53–73](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/IncusInventoryMonitoringService.php#L53-L73)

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

**Cuplikan source** — [monitoring.blade.php · 745–747](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/monitoring.blade.php#L745-L747)

```javascript
const interval = setInterval(refreshVm, 10000);
const incusInterval = setInterval(refreshIncus, 5000);
const clockInterval = setInterval(tickClock, 1000);
```

**Source pendukung:** [IncusInventoryMonitoringService.php · 78-182](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/IncusInventoryMonitoringService.php#L78-L182) · [monitoring.blade.php · 697-740](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/monitoring.blade.php#L697-L740) · [imnehnet-incus-inventory.timer](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/scripts/systemd/imnehnet-incus-inventory.timer) · [imnehnet-incus-inventory.service](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/scripts/systemd/imnehnet-incus-inventory.service).

### 2.4 Telemetry Endpoints dan Live Data Integrity

![Status endpoint monitoring.](../../images/03-admin/04-monitoring/04-telemetry-endpoints.png)

*Bukti: `04-telemetry-endpoints.png` — Status endpoint monitoring.*

![Freshness dan timestamp sumber.](../../images/03-admin/04-monitoring/07-live-data-integrity.png)

*Bukti: `07-live-data-integrity.png` — Freshness dan timestamp sumber.*

backends/health/refreshedAt menyediakan verdict dan waktu pengukuran. Endpoint Healthy tidak otomatis membuat semua metric fresh. Bedakan unavailable dari nol dan perhatikan timestamp sumber, bukan jam browser.

**Cuplikan source** — [monitoring.blade.php · 516](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/monitoring.blade.php#L516)

```blade
<h3 class="card-title text-base">Live Data Integrity</h3>
```

**Source pendukung:** [Monitoring.php · 53-64](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/Monitoring.php#L53-L64) · [Monitoring.php · 83-91](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/Monitoring.php#L83-L91) · [monitoring.blade.php · 482-553](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/monitoring.blade.php#L482-L553).

## Verifikasi dan batasan

| Bukti | Hasil |
|---|---|
| Audit source | Pemetaan UI, handler dan source pada snapshot di atas. |
| Bukti operator | 23 November: route dan health/resources/containerInventory PASS read-only. 5 Desember: recovery runtime 14/14, 35 instance, 34/34 cocok, collector active dan HTTP 200. Snapshot 4/31 lalu 6/29; bukan angka tetap. |
| Regression yang perlu dibuktikan | Fresh/stale/no data, zero/partial, endpoint offline, auto-refresh browser, race dan outage. |

[Laporan verifikasi IAAS-MGMT 23 November](../evidence/2026-11-23-iaas-mgmt-verification.md). Penggunaan web bersama dilaporkan operator; bukan bukti semua skenario telah diuji. Lihat [ringkasan audit dan status pengujian](../evidence/2026-12-07-portal-source-audit.md). Gunakan akun/lab uji; sensor secret dan data pribadi; jangan confirm tindakan destruktif untuk screenshot.
