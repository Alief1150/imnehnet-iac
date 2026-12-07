# 03.03 — Admin Infrastructure

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot e6f327d](https://github.com/Alief1150/imnehnet-iac/commit/e6f327d9926a576282cdadd3ac0b51d0cdd7b011)  
**Rute:** `/admin/infrastructure`

## 1. Fungsi dan alur

Infrastructure menjelaskan management/compute/attacker plane, host, jaringan dan stack. Service membentuk snapshot topologi dan health; Blade menampilkan snapshot. Cache topologi 30 detik dan polling 15 detik, sehingga bukan hard real-time.

## 2. Implementasi per komponen UI

Cuplikan kode merujuk pada source aplikasi; screenshot mengikuti urutan komponen yang dibahas.

### 2.1 Overview

![Overview halaman dan ringkasan plane.](../../images/03-admin/03-infrastructure/01-infrastructure-overview.png)

*Bukti: `01-infrastructure-overview.png` — Overview halaman dan ringkasan plane.*

statusSummary mendelegasikan health ke service bersama; topology mengambil snapshot cache yang berisi planes, publishedAccess, hosts, segments, stack, collectedAt. Blade tidak membuat verdict sendiri.

**Cuplikan source** — [Infrastructure.php · 55–58](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/Infrastructure.php#L55-L58)

```php
public function statusSummary(): array
{
    return app(InfrastructureStatusService::class)->summary();
}
```

**Cuplikan source** — [infrastructure.blade.php · 38–45](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/infrastructure.blade.php#L38-L45)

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

**Source pendukung:** [InfrastructureTopologyService.php · 46-75](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/InfrastructureTopologyService.php#L46-L75).

### 2.2 Host and VM Overview

![Tiga kartu IAAS-MGMT, LAB-ENV, LAB-ATK, role, IP, Tailscale dan health.](../../images/03-admin/03-infrastructure/02-host-topology.png)

*Bukti: `02-host-topology.png` — Tiga kartu IAAS-MGMT, LAB-ENV, LAB-ATK, role, IP, Tailscale dan health.*

Page mendelegasikan topology ke service. hosts() membangun management host dari mesin lokal; compute plane dari remoteAddress/configuredPlaneAddress; healthKey mengikat hasil probe. healthLabel memetakan Healthy/Offline/Degraded/Unverified, addressKnown menentukan fallback. Blade foreach hosts menampilkan nama, hostname, role, alamat dan badge berwarna berdasarkan health. Jadi screenshot dan kode render langsung saling terhubung.

**Cuplikan source** — [Infrastructure.php · 71–74](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/Infrastructure.php#L71-L74)

```php
public function topology(): array
{
    return app(InfrastructureTopologyService::class)->topology();
}
```

**Cuplikan source** — [InfrastructureTopologyService.php · 222–237](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/InfrastructureTopologyService.php#L222-L237)

```php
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

**Cuplikan source** — [infrastructure.blade.php · 180–183](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/infrastructure.blade.php#L180-L183)

```blade
<h3 class="text-sm font-semibold">{{ $host['name'] }}</h3>
<p class="font-mono text-xs text-base-content/55">
    {{ $host['hostname'] }}
</p>
```

**Source pendukung:** [InfrastructureTopologyService.php · 199-220](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/InfrastructureTopologyService.php#L199-L220) · [InfrastructureTopologyService.php · 239-272](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/InfrastructureTopologyService.php#L239-L272) · [infrastructure.blade.php · 153-231](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/infrastructure.blade.php#L153-L231).

### 2.3 Network Segments

![Daftar network dan CIDR.](../../images/03-admin/03-infrastructure/03-network-segments.png)

*Bukti: `03-network-segments.png` — Daftar network dan CIDR.*

segments() membaca management network dan network remote yang memiliki IPv4; bukan hasil simulasi. Bridge address/CIDR tidak membuktikan ACL diterapkan atau isolation PASS.

**Cuplikan source** — [InfrastructureTopologyService.php · 307–312](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/InfrastructureTopologyService.php#L307-L312)

```php
foreach ($this->remoteNetworks($remote) as $network) {
    $address = $network['ipv4'] ?? null;

    if ($address === null) {
        continue;
    }
```

**Source pendukung:** [InfrastructureTopologyService.php · 284-331](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/InfrastructureTopologyService.php#L284-L331) · [infrastructure.blade.php · 240-329](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/infrastructure.blade.php#L240-L329).

### 2.4 Provisioning Stack

![Daftar teknologi provisioning yang tampil.](../../images/03-admin/03-infrastructure/05-provisioning-stack.png)

*Bukti: `05-provisioning-stack.png` — Daftar teknologi provisioning yang tampil.*

stack() menyusun data teknologi yang dapat dideteksi pada management plane. Software yang tidak tersedia di VM tidak membuktikan software tidak ada di physical host. OpenTofu menangani resource dan desired power; Ansible konfigurasi guest. Auto-start modul diubah ke false pada 5 Desember; tidak ada global apply atau reboot test.

**Cuplikan source** — [infrastructure.blade.php · 44](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/infrastructure.blade.php#L44)

```php
$stack = $topology['stack'] ?? [];
```

**Source pendukung:** [InfrastructureTopologyService.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/InfrastructureTopologyService.php) · [infrastructure.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/config/infrastructure.php) · [tofu/main.tf](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/tofu/main.tf).

### 2.5 Service Probes

![Daftar probe dan verdict layanan.](../../images/03-admin/03-infrastructure/04-service-probes.png)

*Bukti: `04-service-probes.png` — Daftar probe dan verdict layanan.*

InfrastructureStatusService menghitung verdict; probeIcon hanya pemetaan key ke ikon. Label Healthy tidak otomatis membuktikan seluruh lab berjalan. Perhatikan sumber dan waktu pengecekan.

**Cuplikan source** — [Infrastructure.php · 55–58](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/Infrastructure.php#L55-L58)

```php
public function statusSummary(): array
{
    return app(InfrastructureStatusService::class)->summary();
}
```

**Source pendukung:** [Infrastructure.php · 138-154](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/Infrastructure.php#L138-L154) · [InfrastructureStatusService.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/InfrastructureStatusService.php).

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
