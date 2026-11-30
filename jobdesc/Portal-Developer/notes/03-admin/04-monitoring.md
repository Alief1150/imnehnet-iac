# Admin Monitoring — Dokumentasi Implementasi Webportal IMNEHNET

**Penanggung jawab:** Septihadi Malik — Portal Developer  
**Tahap:** 03 — Admin Panel  
**Sumber:** Repository `Alief1150/imnehnet-iac`, branch `main` (audit 23 November 2026)  
**Status: Implementasi terverifikasi pada source final; bukti end-to-end dan screenshot menyusul.

## 1. Deskripsi dan fungsi modul

Admin Monitoring memperlihatkan telemetry host fisik, VM IAAS-MGMT/LAB-ENV/LAB-ATK, CPU, memory, storage, container, dan status endpoint monitoring.

Modul dibuat dengan **Filament/Livewire PHP** untuk state, pengambilan data, otorisasi dan aksi backend, serta **Blade** untuk presentasi dan interaksi `wire:click`/`wire:poll`. Kode di bawah merupakan baris dari source asli dengan **komentar tambahan untuk penjelasan**, bukan file lengkap yang dapat langsung ditempel.

## 2. Implementasi berdasarkan komponen yang terlihat di halaman Monitoring

> Setiap judul berikut memakai nama fitur di web, bukan nama file PHP. Cuplikan kode berasal dari source repository; nama file, lokasi baris, dan link **kode lengkap** disajikan kecil di bawah pembahasan. Gambar untuk tiap komponen tersedia pada daftar screenshot berikutnya.

### 2.1 Physical Host IMNEHNET — CPU, RAM, Storage, Uptime, dan Storage/Swap Health

Kartu **Physical Host** menampilkan metrik CPU, memori, storage, status Online atau Telemetry Unavailable, serta detail uptime. Di bawahnya tersedia panel **Physical Storage & Swap Health** yang dapat diperluas. `physicalHost()` memanggil service metrik host, sedangkan `hostDetails()` memanggil service detail host. Variabel `$physicalHost` dan `$hostDetails` pada Blade mengontrol tampilan serta freshness; panel storage/swap tidak seharusnya dipisahkan dari pembahasan host fisik.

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

<sub>Sumber kode asli: [Monitoring.php — data host](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Monitoring.php#L22) · [monitoring.blade.php — Physical Host](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/monitoring.blade.php#L126) · [monitoring.blade.php — Storage & Swap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/monitoring.blade.php#L268) · [MonitoringHostService.php](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/MonitoringHostService.php) · [MonitoringHostDetailsService.php](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/MonitoringHostDetailsService.php)</sub>

### 2.2 Virtual Machines — Tiga VM IAAS-MGMT, LAB-ENV, dan LAB-ATK

Bagian **Virtual Machines** berisi tiga kartu: Management Plane (IAAS-MGMT), Defender Plane (LAB-ENV), dan Attacker Plane (LAB-ATK). Setiap kartu menghitung CPU, Memory dan Storage berdasarkan sampel series dari Prometheus. `vmSeries()` tidak membuat data statis; ia mengambil dataset melalui `MonitoringVmSeriesService`. Indikator Fresh/No Data/Stale didasarkan pada nilai dan waktu sampel aktual.

```php
    /** @return array<string, mixed> */
    public function vmSeries(): array
    {
        return app(MonitoringVmSeriesService::class)->series();
    }
```

```blade
        <section aria-label="Virtual Machines" class="space-y-2">
            <div class="flex flex-wrap items-center gap-2"><h3 class="text-base font-semibold">Virtual Machines</h3><span class="text-xs text-base-content/60">3 monitored VMs · Prometheus</span></div>
            <div class="grid grid-cols-1 gap-3 lg:grid-cols-3">
                @foreach (['IAAS-MGMT' => 'Management plane', 'LAB-ENV' => 'Defender plane', 'LAB-ATK' => 'Attacker plane'] as $vmName => $vmRole)
                    @php
                        $vmLatest = [];
```

<sub>Sumber kode asli: [Monitoring.php — vmSeries](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Monitoring.php#L73) · [monitoring.blade.php — Virtual Machines](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/monitoring.blade.php#L388) · [MonitoringVmSeriesService.php](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/MonitoringVmSeriesService.php)</sub>

### 2.3 Infrastructure Performance — Grafik CPU, Memory, dan Storage

Grafik **Infrastructure Performance** memperlihatkan histori Prometheus (pada UI tercantum 30 menit) untuk IAAS-MGMT, LAB-ENV dan LAB-ATK. Pilihan CPU, Memory dan Storage adalah kontrol frontend untuk mengganti seri grafik, bukan perintah mengubah kapasitas VM. Data berasal dari `vmSeries()`, kemudian dipetakan oleh JavaScript/ApexCharts pada Blade.

```blade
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
```

<sub>Sumber kode asli: [monitoring.blade.php — kontrol grafik](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/monitoring.blade.php#L423) · [monitoring.blade.php — ApexCharts](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/monitoring.blade.php#L580) · [MonitoringVmSeriesService.php](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/MonitoringVmSeriesService.php)</sub>

### 2.4 Container State — Inventaris Incus dan Status Running/Stopped/Other

**Container State** adalah grafik donat inventaris Incus dari LAB-ENV dan LAB-ATK, bukan metrik VM. Handler `containerInventory()` memanggil `IncusInventoryMonitoringService::summary()` untuk membaca snapshot cache. Proses pembaruan terpisah melalui CLI membaca daftar instance, mengelompokkan `running`, `stopped`, `other`, dan menghitung `total`. Snapshot dianggap stale setelah 180 detik; tampilan web tidak langsung menjalankan `incus list` pada setiap polling.

```php
    /** @return array<string, mixed> */
    public function containerInventory(): array
    {
        return app(IncusInventoryMonitoringService::class)->summary();
    }
```

```blade
            <section class="card min-w-0 border border-base-content/10 shadow-sm">
                <div class="card-body gap-3 p-4">
                    <div>
                        <h3 class="card-title text-base">Container State</h3>
                        <p class="text-xs text-base-content/60">Incus inventory · LAB-ENV + LAB-ATK</p>
                    </div>
                    <div wire:ignore data-incus-donut style="height:240px"></div>
                    <div class="grid grid-cols-3 gap-2 text-center text-xs">
                        @foreach (['running' => 'Running', 'stopped' => 'Stopped', 'other' => 'Other'] as $key => $label)
                            <div>
                                <div class="text-lg font-semibold tabular-nums">{{ $inventory['available'] ? ($inventory[$key] ?? 0) : 'n/a' }}</div>
```

<sub>Sumber kode asli: [Monitoring.php — containerInventory](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Monitoring.php#L67) · [monitoring.blade.php — Container State](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/monitoring.blade.php#L444) · [IncusInventoryMonitoringService.php](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/IncusInventoryMonitoringService.php) · [RefreshIncusMonitoring.php](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Console/Commands/RefreshIncusMonitoring.php)</sub>

### 2.5 Telemetry Endpoints — Kesehatan Backend Monitoring

Panel **Telemetry Endpoints** mengambil daftar target dari `backends()` (`MonitoringService::backends()`) dan hasil pengecekan dari `health()` (`InfrastructureStatusService::summary()`). Blade mencocokkan setiap `$backend['key']` dengan `$health` untuk menampilkan status dan informasi backend. Status health endpoint berbeda dari nilai CPU/RAM/Storage; autentikasi Wazuh atau backend yang belum dikonfigurasi dapat menyebabkan peringatan.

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

```blade
                <div class="card-body gap-3 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="card-title text-base">Telemetry Endpoints</h3>
                        <span class="badge badge-soft badge-info badge-sm">Service Health</span>
                    </div>
                    <div class="divide-y divide-base-content/10">
                        @foreach ($backends as $backend)
                            @php
                                $probe = $health[$backend['key']] ?? [];
```

<sub>Sumber kode asli: [Monitoring.php — health/backends](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Monitoring.php#L53) · [monitoring.blade.php — Telemetry Endpoints](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/monitoring.blade.php#L480) · [MonitoringService.php](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/MonitoringService.php) · [InfrastructureStatusService.php](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/InfrastructureStatusService.php)</sub>

### 2.6 Live Data Integrity — Freshness, Timestamp, dan Ketersediaan Data

**Live Data Integrity** menyajikan waktu sampel dan kesehatan data secara terpisah untuk host, VM, dan inventaris container. Halaman menggunakan polling Livewire **10 detik**, tetapi data cache atau sampel Prometheus punya usia berbeda. `refreshedAt()` membaca waktu pemeriksaan health terbaru; `monitoring.blade.php` menghitung freshness serta menampilkan keadaan unavailable/stale daripada memperkirakan nilai yang tidak ada.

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

```blade
            <section class="card min-w-0 border border-base-content/10 shadow-sm" aria-label="Live Data Integrity">
                <div class="card-body gap-3 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="card-title text-base">Live Data Integrity</h3>
                        <span class="text-xs text-base-content/60">Sample freshness · dashboard 10s</span>
                    </div>
```

<sub>Sumber kode asli: [Monitoring.php — refreshedAt](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Monitoring.php#L83) · [monitoring.blade.php — Live Data Integrity](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/monitoring.blade.php#L513) · [IncusInventoryMonitoringService.php](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/IncusInventoryMonitoringService.php)</sub>

## 3. Alur penggunaan

1. Administrator masuk ke panel **Admin** dengan akun yang memiliki izin.
2. Halaman Filament memuat data yang diperlukan dari service atau model.
3. Blade menampilkan nilai/status; tombol dan filter mengirim event Livewire jika tersedia.
4. Server memverifikasi permintaan dan mengembalikan hasil; status operasi harus diperiksa melalui data aktual.

## 4. Screenshot yang dibutuhkan

Upload ke folder `jobdesc/Portal-Developer/images/03-admin/04-monitoring/`:

![Gambar 1 — Monitoring](../../images/03-admin/04-monitoring/01-monitoring-overview.png)

*Gambar 1. Monitoring: monitoring overview.*

![Gambar 2 — Monitoring](../../images/03-admin/04-monitoring/02-physical-host.png)

*Gambar 2. Monitoring: physical host.*

![Gambar 3 — Monitoring](../../images/03-admin/04-monitoring/03-vm-metrics.png)

*Gambar 3. Monitoring: vm metrics.*

![Gambar 4 — Monitoring](../../images/03-admin/04-monitoring/04-telemetry-endpoints.png)

*Gambar 4. Monitoring: telemetry endpoints.*

## 5. Pengujian dan batasan

### Tujuan dan Lingkungan Pengujian

Memastikan implementasi modul dapat ditelusuri dari route Laravel/Filament ke class PHP, tampilan Blade, serta metode/aksi backend yang digunakan. Pengujian berlangsung di **IAAS-MGMT** pada **23 November 2026** menggunakan aplikasi `/home/iaas/projects/webportal-iaas`. Metode berupa skrip **read-only** yang melakukan bootstrap Laravel, inspeksi method/source, dan membaca database bila relevan.

### Tabel Hasil Pengujian

| ID | Skenario pemeriksaan | Kriteria keberhasilan | Hasil aktual dari terminal | Status |
|---|---|---|---|---|
| AD-MN-01 | Halaman Monitoring | GET `/admin/monitoring` dan Blade tersedia | Route, class dan Blade ditemukan | PASS |
| AD-MN-02 | Monitoring kesehatan | Method health tersedia | `health()` ditemukan; referensi service terdeteksi | PASS |
| AD-MN-03 | Monitoring resource dan tren | Method resources dan trends tersedia | Kedua method dan sinyal service ditemukan | PASS |
| AD-MN-04 | Inventory dan backend | Method backends dan containerInventory tersedia | Kedua method terdeteksi di PHP | PASS |
| AD-MN-05 | Akses panel | Method canAccess tersedia | `canAccess()` dengan penanda pengecekan akses ditemukan | PASS |

**Interpretasi status:** **PASS** berarti pemeriksaan implementasi yang tercantum benar-benar lolos pada terminal. Ini **bukan** hasil klik dan eksekusi operasi produksi.

### Bukti dan Pembahasan

**Rekap Admin Panel V2:** 10 modul **PASS**, 146 pemeriksaan **PASS**, 0 FAIL; angka 146 adalah akumulasi seluruh Admin, bukan jumlah khusus modul ini. Waktu output terminal **05:04:41** (waktu server). Bukti terstruktur: **[Transkrip ringkas pengujian IAAS-MGMT](../evidence/2026-11-23-iaas-mgmt-verification.md)**. File bukti mengutip keluaran hasil terminal yang diberikan operator, termasuk route, method, dan binding yang terdeteksi. Tautan source PHP/Blade terdapat pada bagian implementasi dan referensi dokumen ini.

**Analisis:** seluruh baris yang diuji memenuhi kriteria berupa ketersediaan route, file/class, dan keterhubungan UI–handler sebagaimana cakupan script. Tidak ditemukan kegagalan di dalam pemeriksaan tersebut.

### Batasan dan Tindak Lanjut

Pengujian ini **tidak** menekan tombol pada browser, menjalankan perubahan data, membuka sesi terminal, mengubah environment, atau memvalidasi seluruh output service secara end-to-end. Karena itu, aksi nyata tersebut tidak diklaim PASS. Bukti screenshot terminal lengkap yang disensor dapat dilampirkan saat penyusunan laporan akhir.


## 6. Kesimpulan

Struktur dan alur utama **Monitoring** telah dijelaskan dengan 6 cuplikan source tertaut. Hasil verifikasi implementasi di IAAS-MGMT sudah tercatat PASS; bukti screenshot dan uji fungsional browser merupakan kategori bukti terpisah.


---


---

## Audit kelengkapan UI dan sumber kode — 30 November 2026

> Addendum ini melengkapi screenshot dan pemetaan komponen terhadap source GitHub `main`. Dokumen audit 23 November di atas dipertahankan sebagai bukti historis. Screenshot baru adalah **rencana bukti**, bukan bukti yang sudah diunggah. UI produksi dapat berbeda apabila server memiliki patch lokal yang belum dipush.

### Pemetaan fitur dan implementasi

Physical Host berasal dari MonitoringHostService::summary() + MonitoringHostDetailsService::summary(); tiga VM/grafik berasal dari MonitoringVmSeriesService::series(); Container State berasal dari IncusInventoryMonitoringService::summary() (snapshot cache hasil CLI incus list untuk LAB-ENV dan LAB-ATK, stale >180 detik); endpoint dari MonitoringService::backends() dan InfrastructureStatusService::summary(). Tombol CPU/Memory/Storage memilih dataset grafik, bukan mengubah metrik server. Halaman polling 10 detik; missing/stale ditampilkan No Data.

**Source terkait:**

- [`app/Filament/Pages/Monitoring.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Monitoring.php)
- [`resources/views/filament/pages/monitoring.blade.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/monitoring.blade.php)
- [`app/Services/MonitoringHostService.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/MonitoringHostService.php)
- [`app/Services/MonitoringHostDetailsService.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/MonitoringHostDetailsService.php)
- [`app/Services/MonitoringVmSeriesService.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/MonitoringVmSeriesService.php)
- [`app/Services/IncusInventoryMonitoringService.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/IncusInventoryMonitoringService.php)
- [`app/Services/InfrastructureStatusService.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/InfrastructureStatusService.php)
- [`app/Services/MonitoringService.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/MonitoringService.php)

### Checklist screenshot lengkap

Simpan pada `jobdesc/Portal-Developer/images/03-admin/04-monitoring/`. Nama di bawah sudah dibuat sebagai tautan gambar agar otomatis termuat jika berkas diunggah pada path yang tepat.

**1. Ringkasan halaman Monitoring** — `01-monitoring-overview.png`

![ Ringkasan halaman Monitoring ](../../images/03-admin/04-monitoring/01-monitoring-overview.png)

**2. Physical Host: CPU/RAM/Storage, uptime dan storage/swap health** — `02-physical-host.png`

![ Physical Host: CPU/RAM/Storage, uptime dan storage/swap health ](../../images/03-admin/04-monitoring/02-physical-host.png)

**3. Tiga kartu Virtual Machines: IAAS-MGMT, LAB-ENV, LAB-ATK** — `03-vm-metrics.png`

![ Tiga kartu Virtual Machines: IAAS-MGMT, LAB-ENV, LAB-ATK ](../../images/03-admin/04-monitoring/03-vm-metrics.png)

**4. Telemetry Endpoints dan status service health** — `04-telemetry-endpoints.png`

![ Telemetry Endpoints dan status service health ](../../images/03-admin/04-monitoring/04-telemetry-endpoints.png)

**5. Container State: Running/Stopped/Other dari LAB-ENV dan LAB-ATK** — `05-container-state.png`

![ Container State: Running/Stopped/Other dari LAB-ENV dan LAB-ATK ](../../images/03-admin/04-monitoring/05-container-state.png)

**6. Infrastructure Performance: grafik CPU/Memory/Storage untuk tiga VM** — `06-infrastructure-performance.png`

![ Infrastructure Performance: grafik CPU/Memory/Storage untuk tiga VM ](../../images/03-admin/04-monitoring/06-infrastructure-performance.png)

**7. Live Data Integrity: timestamp, freshness, validitas telemetri** — `07-live-data-integrity.png`

![ Live Data Integrity: timestamp, freshness, validitas telemetri ](../../images/03-admin/04-monitoring/07-live-data-integrity.png)

**8. Detail Physical Storage & Swap Health** — `08-physical-storage-swap.png`

![ Detail Physical Storage & Swap Health ](../../images/03-admin/04-monitoring/08-physical-storage-swap.png)

**Batasan:** Screenshot wajib berasal dari UI asli yang sesuai, bukan rekayasa; sensor data sensitif. Ketersediaan handler/source tidak otomatis membuktikan eksekusi end-to-end.

### Cuplikan kode asli: asal data Container State

Dari `Monitoring.php`:

```php
public function containerInventory(): array
{
    return app(IncusInventoryMonitoringService::class)->summary();
}
```

Dari `IncusInventoryMonitoringService.php`, pembacaan halaman bersifat read-only:

```php
public function summary(): array
{
    $snapshot = Cache::get(self::CACHE_KEY);
    if (! is_array($snapshot) || ! isset($snapshot['updated_at'])) {
        return $this->unavailable('missing');
    }
```

Refresh CLI menghitung status setiap instance dari `incus list <remote>: --format=json`, lalu menyimpan jumlah `running`, `stopped`, `other`, dan `total` ke cache. Grafik Container State menggunakan hasil snapshot ini; polling browser tidak menjalankan perintah Incus langsung. Rentang freshness snapshot 180 detik, sedangkan polling UI 10 detik. Bila stale/partial, UI mengindikasikan keterbatasan data.

### Pemetaan lengkap komponen Monitoring

| Section UI | Method halaman | Backend sumber | Screenshot |
|---|---|---|---|
| Physical Host (CPU, RAM, Storage) | `physicalHost()`, `hostDetails()` | `MonitoringHostService`, `MonitoringHostDetailsService` | `02-physical-host.png` |
| Physical Storage & Swap Health | `hostDetails()` dan status telemetri | `MonitoringHostDetailsService` | `08-physical-storage-swap.png` |
| Virtual Machines (3 kartu) | `vmSeries()` | `MonitoringVmSeriesService` | `03-vm-metrics.png` |
| Infrastructure Performance (CPU/Memory/Storage graph) | `vmSeries()` | `MonitoringVmSeriesService` + ApexCharts Blade/JS | `06-infrastructure-performance.png` |
| Container State (Running/Stopped/Other) | `containerInventory()` | `IncusInventoryMonitoringService` (cache inventaris CLI) | `05-container-state.png` |
| Telemetry Endpoints | `backends()`, `health()` | `MonitoringService`, `InfrastructureStatusService` | `04-telemetry-endpoints.png` |
| Live Data Integrity | Timestamp host, VM, inventaris, endpoint | Perhitungan freshness pada Blade + service di atas | `07-live-data-integrity.png` |

**Penjelasan aksi:** Pilihan CPU/Memory/Storage pada grafik mengganti dataset yang ditampilkan; itu bukan perintah perubahan resource VM. Telemetry Endpoints dan Live Data Integrity menandai data unavailable/stale alih-alih mengarang nilai. Bukti screenshot sebaiknya menangkap seluruh section tanpa memotong judul dan satuan.


---

## Lampiran teknis: pembacaan kode PHP asli dan hubungan UI (30 November 2026)

**Metodologi:** setiap cuplikan PHP di bawah disalin langsung dari sumber `main` pada saat audit. Cuplikan adalah awal method (bukan keseluruhan implementasi); tautan **kode asli lengkap** berada tepat setelah penjelasan dan di indeks terakhir. Jangan menyamakan temuan kode dengan hasil uji end-to-end.

### 1. Metrik Physical Host: CPU, RAM dan Storage

<sub>Method PHP: `physicalHost()` · [Buka kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Monitoring.php)</sub>

`physicalHost()` mengembalikan pemakaian CPU, RAM dan Storage host fisik. Blade menampilkan bar, persentase, serta status data segar/tidak tersedia.

**Cuplikan awal kode asli:**

```php

    public function physicalHost(): array

    {

        return app(\App\Services\MonitoringHostService::class)->summary();

    }



    public function resources(): array
    {
```

**[Buka implementasi method dan kode lengkap di GitHub](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Monitoring.php#L27)**. Baca lanjutan body method untuk nilai return, dependency dan pengendalian error.

### 2. Uptime, Physical Storage dan Swap Health

<sub>Method PHP: `hostDetails()` · [Buka kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Monitoring.php)</sub>

`hostDetails()` melengkapi kartu fisik dengan detail seperti uptime serta status storage/swap dari backend host.

**Cuplikan awal kode asli:**

```php
     */
    public function hostDetails(): array
    {
        return app(\App\Services\MonitoringHostDetailsService::class)->summary();
    }

    public function physicalHost(): array

    {

        return app(\App\Services\MonitoringHostService::class)->summary();

    }
```

**[Buka implementasi method dan kode lengkap di GitHub](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Monitoring.php#L22)**. Baca lanjutan body method untuk nilai return, dependency dan pengendalian error.

### 3. Metrik dan Grafik Tiga VM dari Prometheus

<sub>Method PHP: `vmSeries()` · [Buka kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Monitoring.php)</sub>

`vmSeries()` menyuplai sampel tiga VM IAAS-MGMT, LAB-ENV dan LAB-ATK; kartu Virtual Machines dan grafik Infrastructure Performance mengambil data ini.

**Cuplikan awal kode asli:**

```php
    /** @return array<string, mixed> */
    public function vmSeries(): array
    {
        return app(MonitoringVmSeriesService::class)->series();
    }

    public function isPolling(): bool
    {
        return true;
    }

    public function refreshedAt(): ?Carbon
    {
```

**[Buka implementasi method dan kode lengkap di GitHub](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Monitoring.php#L73)**. Baca lanjutan body method untuk nilai return, dependency dan pengendalian error.

### 4. Container State: Ringkasan Status Incus

<sub>Method PHP: `containerInventory()` · [Buka kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Monitoring.php)</sub>

`containerInventory()` mengambil ringkasan cached Incus untuk LAB-ENV/LAB-ATK. Source service menghitung Running/Stopped/Other, total, freshness, serta plane yang tersedia. Web **tidak** memanggil incus list langsung.

**Cuplikan awal kode asli:**

```php
    /** @return array<string, mixed> */
    public function containerInventory(): array
    {
        return app(IncusInventoryMonitoringService::class)->summary();
    }

    /** @return array<string, mixed> */
    public function vmSeries(): array
    {
        return app(MonitoringVmSeriesService::class)->series();
    }

    public function isPolling(): bool
```

**[Buka implementasi method dan kode lengkap di GitHub](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Monitoring.php#L67)**. Baca lanjutan body method untuk nilai return, dependency dan pengendalian error.

### 5. Daftar Telemetry Endpoints

<sub>Method PHP: `backends()` · [Buka kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Monitoring.php)</sub>

`backends()` menentukan daftar Telemetry Endpoints; tidak sama dengan metrics CPU/RAM dan tidak membuktikan target sehat tanpa probe.

**Cuplikan awal kode asli:**

```php
     */
    public function backends(): array
    {
        return app(MonitoringService::class)->backends();
    }

    /** @return array<string, mixed> */
    public function containerInventory(): array
    {
        return app(IncusInventoryMonitoringService::class)->summary();
    }

    /** @return array<string, mixed> */
```

**[Buka implementasi method dan kode lengkap di GitHub](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Monitoring.php#L61)**. Baca lanjutan body method untuk nilai return, dependency dan pengendalian error.

### 6. Status Health Backend Monitoring

<sub>Method PHP: `health()` · [Buka kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Monitoring.php)</sub>

`health()` membaca status probe backend dari InfrastructureStatusService; badge health terkait hasil pemeriksaan service.

**Cuplikan awal kode asli:**

```php
     */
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

**[Buka implementasi method dan kode lengkap di GitHub](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Monitoring.php#L53)**. Baca lanjutan body method untuk nilai return, dependency dan pengendalian error.

### 7. Timestamp dan Live Data Integrity

<sub>Method PHP: `refreshedAt()` · [Buka kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Monitoring.php)</sub>

`refreshedAt()` memilih waktu health check terbaru, dan harus dibedakan dari timestamp sampel VM, fisik, dan inventaris.

**Cuplikan awal kode asli:**

```php

    public function refreshedAt(): ?Carbon
    {
        try {
            $checked = collect($this->health())->max('checked_at');

            return is_string($checked) ? Carbon::parse($checked) : null;
        } catch (Throwable) {
            return null;
        }
    }

    public static function canAccess(): bool
```

**[Buka implementasi method dan kode lengkap di GitHub](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Monitoring.php#L83)**. Baca lanjutan body method untuk nilai return, dependency dan pengendalian error.

### Alur antarlapisan dan validasi

1. **Halaman PHP/Filament** memperoleh data atau menerima action dan memeriksa akses pada server.
2. **Service/model** melakukan query atau operasi yang memang diperlukan; UI tidak boleh dianggap sumber kebenaran status.
3. **Blade/Livewire atau widget** menampilkan data, binding aksi dan status loading; perhatikan bahwa refresh UI tidak selalu berarti refresh backend langsung.
4. **Pembuktian fitur** memerlukan pemeriksaan output aktual dan screenshot; jangan memakai cuplikan metode sebagai bukti operasi sukses.

### Tautan kode asli lengkap (bukan contoh ringkas)

**File utama yang diaudit:** [`webportal/app/Filament/Pages/Monitoring.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Monitoring.php).

- **[Buka kode asli lengkap: `webportal/resources/views/filament/pages/monitoring.blade.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/monitoring.blade.php)**
- **[Buka kode asli lengkap: `webportal/app/Services/MonitoringHostService.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/MonitoringHostService.php)**
- **[Buka kode asli lengkap: `webportal/app/Services/MonitoringHostDetailsService.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/MonitoringHostDetailsService.php)**
- **[Buka kode asli lengkap: `webportal/app/Services/MonitoringVmSeriesService.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/MonitoringVmSeriesService.php)**
- **[Buka kode asli lengkap: `webportal/app/Services/IncusInventoryMonitoringService.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/IncusInventoryMonitoringService.php)**
- **[Buka kode asli lengkap: `webportal/app/Services/MonitoringService.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/MonitoringService.php)**
- **[Buka kode asli lengkap: `webportal/app/Services/InfrastructureStatusService.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/InfrastructureStatusService.php)**

