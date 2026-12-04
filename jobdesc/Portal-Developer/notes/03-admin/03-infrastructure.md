# Admin Infrastructure — Dokumentasi Implementasi Webportal IMNEHNET

**Penanggung jawab:** Septihadi Malik — Portal Developer  
**Tahap:** 03 — Admin Panel  
**Sumber:** Repository `Alief1150/imnehnet-iac`, branch `main` (audit 23 November 2026)  
**Status: Implementasi terverifikasi pada source final; bukti end-to-end dan screenshot menyusul.

## 1. Deskripsi dan fungsi modul

Admin Infrastructure menampilkan topologi management/compute/attacker plane, daftar host dan VM, network segments, provisioning stack, serta service probes.

Modul dibuat dengan **Filament/Livewire PHP** untuk state, pengambilan data, otorisasi dan aksi backend, serta **Blade** untuk presentasi dan interaksi `wire:click`/`wire:poll`. Kode di bawah merupakan baris dari source asli dengan **komentar tambahan untuk penjelasan**, bukan file lengkap yang dapat langsung ditempel.

## 2. Penjelasan Fungsi Halaman dan Implementasi Kode

**Bukti tampilan — infrastructure overview**

![Gambar 1 — Infrastructure](../../images/03-admin/03-infrastructure/01-infrastructure-overview.png)

<sub>File: `01-infrastructure-overview.png` · gambaran umum halaman; gambar ditampilkan jika sudah diunggah.</sub>


### 2.1 Ringkasan Status Infrastruktur

<sub>Implementasi: `Infrastructure.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Infrastructure.php#L54-L66)</sub>

```php
// PENJELASAN: Data health memakai InfrastructureStatusService agar hasil konsisten.
     */
    public function statusSummary(): array
    {
        return app(InfrastructureStatusService::class)->summary();
    }

    /**
     * The planes, hosts, network segments and provisioning stack.
     *
     * Collected here rather than passed to the view as data so that the service stays the
     * only place that knows how any of it is measured. The template holds no constants:
     * a page whose job is to describe this installation must not carry its own
     * description of it as a literal, because the installation changes and the literal
```

<sub>Kode asli:</sub> [Infrastructure.php — baris 54–66](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Infrastructure.php#L54-L66).

**Fungsi dan alasan:** Data health memakai InfrastructureStatusService agar hasil konsisten. Method/properti PHP memproses data di server. Nama variabel pada cuplikan perlu dibaca bersama class dan service yang dipanggil.

- **Ringkasan Health Host, VM dan Layanan** — `statusSummary()` membaca ringkasan health infrastruktur dari service, bukan membentuk status perangkat melalui asumsi UI. <sub>[Source lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Infrastructure.php)</sub>

### 2.2 Topologi Host dan VM

**Bukti tampilan — host topology**

![Gambar 2 — Infrastructure](../../images/03-admin/03-infrastructure/02-host-topology.png)

<sub>File: `02-host-topology.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>


<sub>Implementasi: `Infrastructure.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Infrastructure.php#L70-L82)</sub>

```php
// PENJELASAN: Topologi disusun InfrastructureTopologyService.
     */
    public function topology(): array
    {
        return app(InfrastructureTopologyService::class)->topology();
    }

    /**
     * When the figures above were read.
     *
     * Stated rather than implied. A topology page with no timestamp reads as current even
     * though it was assembled from probes that each have their own age, and an operator
     * comparing a plane card to a `ping` needs to know which is older.
     *
```

<sub>Kode asli:</sub> [Infrastructure.php — baris 70–82](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Infrastructure.php#L70-L82).

**Fungsi dan alasan:** Topologi disusun InfrastructureTopologyService. Method/properti PHP memproses data di server. Nama variabel pada cuplikan perlu dibaca bersama class dan service yang dipanggil.

- **Topologi Infrastruktur dan Segmen Jaringan** — `topology()` memasok data topologi yang divisualisasikan Blade: hubungan host, VM dan segmen perlu sesuai service. <sub>[Source lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Infrastructure.php)</sub>

### 2.3 Host and VM Overview

<sub>Implementasi: `infrastructure.blade.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/infrastructure.blade.php#L37-L49)</sub>

```blade
{{-- PENJELASAN: Polling Livewire memperbarui tampilan secara berkala. --}}
    --}}
    <div wire:poll.15s>
    @php
        $topology = $this->topology();
        $planes = $topology['planes'] ?? [];
        $hosts = $topology['hosts'] ?? [];
        $segments = $topology['segments'] ?? [];
        $stack = $topology['stack'] ?? [];
    @endphp

    {{-- ── plane cards ────────────────────────────────────────────────────────
         Four across, always.

```

<sub>Kode asli:</sub> [infrastructure.blade.php — baris 37–49](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/infrastructure.blade.php#L37-L49).

**Fungsi dan alasan:** Polling Livewire memperbarui tampilan secara berkala. Elemen Blade bertanggung jawab menampilkan UI atau mengirim event ke method Livewire; keputusan akses dan efek sistem tetap berada di PHP.

### 2.4 Network Segments

**Bukti tampilan — network segments**

![Gambar 3 — Infrastructure](../../images/03-admin/03-infrastructure/03-network-segments.png)

<sub>File: `03-network-segments.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>


<sub>Implementasi: `infrastructure.blade.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/infrastructure.blade.php#L62-L74)</sub>

```blade
{{-- PENJELASAN: Blade mengulang data untuk kartu plane. --}}
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-4">
        @foreach ($planes as $plane)
            <article class="card border border-base-content/10 shadow-sm">
                {{-- Tighter than the card component's default padding. Four across leaves
                     each card roughly 260 pixels, and the default padding spends a third
                     of that on nothing. --}}
                <div class="card-body gap-2 p-4">
                    {{-- Icon, name, status. That is the whole row in the design, and it is
                         the part a reader scans. --}}
                    <div class="flex items-center gap-2.5">
                        <span @class([
                            'flex size-9 shrink-0 items-center justify-center rounded-lg',
                            'bg-success/15 text-success' => $plane['tone'] === 'success',
```

<sub>Kode asli:</sub> [infrastructure.blade.php — baris 62–74](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/infrastructure.blade.php#L62-L74).

**Fungsi dan alasan:** Blade mengulang data untuk kartu plane. Elemen Blade bertanggung jawab menampilkan UI atau mengirim event ke method Livewire; keputusan akses dan efek sistem tetap berada di PHP.

### 2.5 Provisioning Stack

**Bukti tampilan — provisioning stack**

![05-provisioning-stack.png](../../images/03-admin/03-infrastructure/05-provisioning-stack.png)

<sub>File: `05-provisioning-stack.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>


<sub>Implementasi: `infrastructure.blade.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/infrastructure.blade.php#L392-L404)</sub>

```blade
{{-- PENJELASAN: Hasil probe ditampilkan berdasarkan status yang dikembalikan service. --}}
            <div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                @foreach (collect($this->statusSummary()) as $key => $service)
                    @php
                        $tone = match ($service['status']) {
                            'healthy' => 'success',
                            'degraded' => 'warning',
                            'offline', 'down' => 'error',
                            default => 'muted',
                        };
                    @endphp

                    {{-- Icons are Lucide, resolved from the generated set. The widget this
                         replaced asked for Heroicons, which this project does not ship, so
```

<sub>Kode asli:</sub> [infrastructure.blade.php — baris 392–404](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/infrastructure.blade.php#L392-L404).

**Fungsi dan alasan:** Hasil probe ditampilkan berdasarkan status yang dikembalikan service. Elemen Blade bertanggung jawab menampilkan UI atau mengirim event ke method Livewire; keputusan akses dan efek sistem tetap berada di PHP.

- **Kontrol Refresh dan Aksi Infrastruktur** — `getHeaderActions()` menentukan interaksi pada bagian atas panel; cek handler serta dampak sebelum pengujian. <sub>[Source lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Infrastructure.php)</sub>

#### Integrasi lifecycle dan runtime — 5 Desember 2026

OpenTofu tetap mengelola desired power melalui `running = var.desired_running`. [Modul tofu](../../../../tofu/main.tf) kini menetapkan `boot.autostart=false` untuk mencegah unconditional auto-start. Ini bukan perintah stop atau jaminan recovery lintas versi Incus. Path efektif Laravel terverifikasi `/home/iaas/imnehnet-iac/tofu`, OpenTofu 1.12.6. Tidak ada global apply, perubahan ACL, storage, jaringan atau Ansible dalam patch ini.

Collector CLI mengagregasi dua compute plane dan merekonsiliasi observed runtime Environments; service probes Infrastructure tetap independen. Status Healthy bukan bukti semua lifecycle berjalan. Enam instance existing di luar recovery masih true saat audit, termasuk satu pair stopped. [Handoff runtime 5 Desember 2026](../../../../docs/chat-archive/2026-12-05-runtime-inventory-handoff.md).

### 2.6 Service Probes dan Health Infrastruktur

**Bukti tampilan — service probes**

![Gambar 4 — Infrastructure](../../images/03-admin/03-infrastructure/04-service-probes.png)

<sub>File: `04-service-probes.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>


<sub>Implementasi: `InfrastructureStatusService.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/InfrastructureStatusService.php#L25-L37)</sub>

```php
// PENJELASAN: Cache lima detik mengurangi beban probing berulang.
    {
        return Cache::remember(
            'infrastructure.status.summary',
            now()->addSeconds(5),
            fn (): array => $this->probeSummary(),
        );
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function probeSummary(): array
    {
```

<sub>Kode asli:</sub> [InfrastructureStatusService.php — baris 25–37](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/InfrastructureStatusService.php#L25-L37).

**Fungsi dan alasan:** Cache lima detik mengurangi beban probing berulang. Method/properti PHP memproses data di server. Nama variabel pada cuplikan perlu dibaca bersama class dan service yang dipanggil.

- **Pembatasan Akses Halaman Infrastruktur** — `canAccess()` adalah guard server-side dan tidak bisa digantikan dengan menyembunyikan tombol. <sub>[Source lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Infrastructure.php)</sub>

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
| AD-IF-01 | Halaman Infrastructure | GET `/admin/infrastructure` terdaftar | Route dan class Infrastructure ditemukan | PASS |
| AD-IF-02 | Tampilan infrastruktur | View Blade tersedia dan dapat dibaca | `filament.pages.infrastructure` dapat dibaca | PASS |
| AD-IF-03 | Ringkasan status | Handler sumber status tersedia | `statusSummary()` ditemukan dengan referensi service | PASS |
| AD-IF-04 | Topologi | Handler sumber topologi tersedia | `topology()` ditemukan dengan referensi service | PASS |
| AD-IF-05 | Kontrol akses PHP | Method canAccess tersedia | `canAccess()` dan sinyal authorization-check ditemukan | PASS |

**Interpretasi hasil:** PASS menunjukkan keberhasilan pemeriksaan implementasi sebagaimana tercantum pada tabel. Pengujian penggunaan aplikasi oleh tim juga menjadi bagian evaluasi fitur.

### Bukti dan Pembahasan

**Rekap Admin Panel V2:** 10 modul **PASS**, 146 pemeriksaan **PASS**, 0 FAIL; angka 146 adalah akumulasi seluruh Admin, bukan jumlah khusus modul ini. Waktu output terminal **05:04:41** (waktu server). Bukti terstruktur: **[Transkrip ringkas pengujian IAAS-MGMT](../evidence/2026-11-23-iaas-mgmt-verification.md)**. File bukti mengutip keluaran hasil terminal yang diberikan operator, termasuk route, method, dan binding yang terdeteksi. Tautan source PHP/Blade terdapat pada bagian implementasi dan referensi dokumen ini.

**Analisis:** seluruh baris yang diuji memenuhi kriteria berupa ketersediaan route, file/class, dan keterhubungan UI–handler sebagaimana cakupan script. Tidak ditemukan kegagalan di dalam pemeriksaan tersebut.

### Evaluasi Penggunaan

Selain pemeriksaan kode, webportal juga telah digunakan dan diuji melalui antarmuka oleh tim pengembang, sebagaimana disampaikan operator. Hasil audit otomatis tercantum pada tabel di atas; bukti penggunaan aplikasi dilengkapi melalui screenshot dan catatan pengujian fitur terkait.


## 6. Kesimpulan

Struktur dan alur utama **Infrastructure** telah dijelaskan dengan 6 cuplikan source tertaut. Hasil verifikasi implementasi di IAAS-MGMT sudah tercatat PASS; bukti screenshot dan uji fungsional browser merupakan kategori bukti terpisah.
