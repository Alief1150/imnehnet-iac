# Admin Monitoring — Dokumentasi Implementasi Webportal IMNEHNET

**Penanggung jawab:** Septihadi Malik — Portal Developer  
**Tahap:** 03 — Admin Panel  
**Sumber:** Repository `Alief1150/imnehnet-iac`, branch `main` (audit 23 November 2026)  
**Status: Implementasi terverifikasi pada source final; bukti end-to-end dan screenshot menyusul.

**Pembaruan terfokus 5 Desember 2026:** runtime inventory dan polling diperbarui pada commit [750b317](https://github.com/Alief1150/imnehnet-iac/commit/750b3174b3b37f09ea7416f2e953d63fb73d4a94). Audit 23 November tetap historis; tidak seluruh fitur diuji ulang.

## 1. Deskripsi dan fungsi modul

Admin Monitoring memperlihatkan telemetry host fisik, VM IAAS-MGMT/LAB-ENV/LAB-ATK, CPU, memory, storage, container, dan status endpoint monitoring.

Modul dibuat dengan **Filament/Livewire PHP** untuk state, pengambilan data, otorisasi dan aksi backend, serta **Blade** untuk presentasi dan interaksi `wire:click`/`wire:poll`. Kode di bawah merupakan baris dari source asli dengan **komentar tambahan untuk penjelasan**, bukan file lengkap yang dapat langsung ditempel.

## 2. Implementasi berdasarkan komponen yang terlihat di halaman Monitoring

**Bukti tampilan — monitoring overview**

![Gambar 1 — Monitoring](../../images/03-admin/04-monitoring/01-monitoring-overview.png)

<sub>File: `01-monitoring-overview.png` · gambaran umum halaman; gambar ditampilkan jika sudah diunggah.</sub>


> Setiap judul berikut memakai nama fitur di web, bukan nama file PHP. Cuplikan kode berasal dari source repository; nama file, lokasi baris, dan link **kode lengkap** disajikan kecil di bawah pembahasan. Gambar untuk tiap komponen tersedia pada daftar screenshot berikutnya.

### 2.1 Physical Host IMNEHNET — CPU, RAM, Storage, Uptime, dan Storage/Swap Health

**Bukti tampilan — physical host**

![Gambar 2 — Monitoring](../../images/03-admin/04-monitoring/02-physical-host.png)

<sub>File: `02-physical-host.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>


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

**Bukti tampilan — vm metrics**

![Gambar 3 — Monitoring](../../images/03-admin/04-monitoring/03-vm-metrics.png)

<sub>File: `03-vm-metrics.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>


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

**Bukti tampilan — infrastructure performance**

![06-infrastructure-performance.png](../../images/03-admin/04-monitoring/06-infrastructure-performance.png)

<sub>File: `06-infrastructure-performance.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>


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

**Bukti tampilan — container state**

![05-container-state.png](../../images/03-admin/04-monitoring/05-container-state.png)

<sub>File: `05-container-state.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>


**Container State** adalah grafik donat inventaris Incus dari LAB-ENV dan LAB-ATK, bukan metrik VM. Handler `containerInventory()` memanggil `IncusInventoryMonitoringService::summary()` untuk membaca snapshot cache. Proses pembaruan terpisah melalui CLI membaca daftar instance, mengelompokkan `running`, `stopped`, `other`, dan menghitung `total`. Snapshot dianggap stale setelah 45 detik. Collector CLI systemd menjalankan `monitoring:refresh-incus` 10 detik setelah koleksi sebelumnya selesai, dengan cache lock 60 detik. Web tidak menjalankan `incus list` pada setiap polling.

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

#### Pembaruan collector dan donut — 5 Desember 2026

| Komponen | Implementasi | Fungsi |
|---|---|---|
| Collector | `IncusInventoryMonitoringService::refresh()` | CLI-only; lock membatasi refresh bersamaan |
| Runtime | `collectInventory()` | Agregasi status dan rekonsiliasi runtime record settled ketika kedua plane tersedia |
| Blade | `wire:poll.10s` | Memperbarui angka, waktu dan peringatan |
| ApexCharts | `setInterval(refreshIncus, 5000)` | Snapshot cache setiap 5 detik pada tab terlihat; busy guard |
| Freshness | `STALE_AFTER_SECONDS = 45` | Snapshot lewat batas dinyatakan stale |

```javascript
const counts = [
    inventory.running,
    inventory.stopped,
    inventory.other,
].map(Number);
const valid = counts.every(value => Number.isFinite(value) && value >= 0);

if (!valid || Number(inventory.total) !==
    counts.reduce((sum, value) => sum + value, 0)) {
    donut.updateSeries([]);
    return;
}
donut.updateSeries(counts.some(value => value > 0) ? counts : []);
```

Sebelum bagian tersebut, handler mengosongkan seri jika snapshot tidak fresh atau bukan 2/2 plane; catch juga mengosongkan seri. Inventory lengkap berjumlah nol menggunakan seri kosong dan pesan no-data; angka Blade menunjukkan nol. Inventory parsial dapat menampilkan angka parsial dengan peringatan. Donut dan angka Blade punya interval berbeda sehingga transisi sementara mungkin terjadi. Uji visual stale/partial/empty masih pending.

Collector: [service](../../../../webportal/scripts/systemd/imnehnet-incus-inventory.service), [timer](../../../../webportal/scripts/systemd/imnehnet-incus-inventory.timer). [Runbook](../../../../docs/runbook.md#2026-12-05--runtime-inventory-collector).

Bukti operator: sebelum recovery 20 Running/15 Stopped; 01:19 WIB 4/31, kemudian sekitar 01:26 WIB 6/29. Total tetap 35; database cocok 34/34. [Handoff runtime 5 Desember 2026](../../../../docs/chat-archive/2026-12-05-runtime-inventory-handoff.md).

### 2.5 Telemetry Endpoints — Kesehatan Backend Monitoring

**Bukti tampilan — telemetry endpoints**

![Gambar 4 — Monitoring](../../images/03-admin/04-monitoring/04-telemetry-endpoints.png)

<sub>File: `04-telemetry-endpoints.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>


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

**Bukti tampilan — live data integrity**

![07-live-data-integrity.png](../../images/03-admin/04-monitoring/07-live-data-integrity.png)

<sub>File: `07-live-data-integrity.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>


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

**Interpretasi hasil:** PASS menunjukkan keberhasilan pemeriksaan implementasi sebagaimana tercantum pada tabel. Pengujian penggunaan aplikasi oleh tim juga menjadi bagian evaluasi fitur.

### Bukti dan Pembahasan

**Rekap Admin Panel V2:** 10 modul **PASS**, 146 pemeriksaan **PASS**, 0 FAIL; angka 146 adalah akumulasi seluruh Admin, bukan jumlah khusus modul ini. Waktu output terminal **05:04:41** (waktu server). Bukti terstruktur: **[Transkrip ringkas pengujian IAAS-MGMT](../evidence/2026-11-23-iaas-mgmt-verification.md)**. File bukti mengutip keluaran hasil terminal yang diberikan operator, termasuk route, method, dan binding yang terdeteksi. Tautan source PHP/Blade terdapat pada bagian implementasi dan referensi dokumen ini.

**Analisis:** seluruh baris yang diuji memenuhi kriteria berupa ketersediaan route, file/class, dan keterhubungan UI–handler sebagaimana cakupan script. Tidak ditemukan kegagalan di dalam pemeriksaan tersebut.

### Evaluasi Penggunaan

Selain pemeriksaan kode, webportal juga telah digunakan dan diuji melalui antarmuka oleh tim pengembang, sebagaimana disampaikan operator. Hasil audit otomatis tercantum pada tabel di atas; bukti penggunaan aplikasi dilengkapi melalui screenshot dan catatan pengujian fitur terkait.


## 6. Kesimpulan

Struktur dan alur utama **Monitoring** telah dijelaskan dengan 6 cuplikan source tertaut. Hasil verifikasi implementasi di IAAS-MGMT sudah tercatat PASS; bukti screenshot dan uji fungsional browser merupakan kategori bukti terpisah.
