# 03.05 — Admin Security

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot e6f327d](https://github.com/Alief1150/imnehnet-iac/commit/e6f327d9926a576282cdadd3ac0b51d0cdd7b011)  
**Rute:** `/admin/security`

## 1. Fungsi dan alur

Security menyajikan telemetry Wazuh/collector, alert trend, severity, coverage dan integrasi. Portal mengolah observasi, tidak menggantikan SIEM atau pengujian micro-segmentation.

## 2. Implementasi per komponen UI

Cuplikan kode merujuk pada source aplikasi; screenshot mengikuti urutan komponen yang dibahas.

### 2.1 Overview

![Ringkasan Security dan KPI.](../../images/03-admin/05-security/01-security-overview.png)

*Bukti: `01-security-overview.png` — Ringkasan Security dan KPI.*

kpis memakai memoTelemetry dan isolationHistory dari SecurityTelemetryCollector. toggleDetail membuka detail key yang diizinkan (alerts, agents, failed, isolation). Poll Blade 15 detik.

**Cuplikan source** — [Security.php · 143–149](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/Security.php#L143-L149)

```php
public function kpis(): array
{
    return app(SecurityDashboard::class)->kpis(
        $this->memoTelemetry(),
        app(SecurityTelemetryCollector::class)->isolationHistory(),
    );
}
```

**Source pendukung:** [Security.php · 192-207](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/Security.php#L192-L207) · [security.blade.php · 291-342](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/security.blade.php#L291-L342).

### 2.2 Alert Trend dan range

![Grafik tren alert.](../../images/03-admin/05-security/02-security-alert-trend.png)

*Bukti: `02-security-alert-trend.png` — Grafik tren alert.*

![Kontrol periode.](../../images/03-admin/05-security/07-security-time-range.png)

*Bukti: `07-security-time-range.png` — Kontrol periode.*

selectedRange memvalidasi key dengan RANGES, fallback 24h. alertTrend menggunakan hourly untuk 24h/7d jika tersedia, daily untuk range lain atau fallback. Angka berasal dari telemetry.

**Cuplikan source** — [Security.php · 133–138](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/Security.php#L133-L138)

```php
public function selectedRange(): string
{
    return array_key_exists($this->range, SecurityDashboard::RANGES)
        ? $this->range
        : '24h';
}
```

**Source pendukung:** [Security.php · 154-173](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/Security.php#L154-L173) · [SecurityDashboard.php · 247-330](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/SecurityDashboard.php#L247-L330).

### 2.3 Severity dan Recent Alerts

![Kontrol severity.](../../images/03-admin/05-security/03-severity-filter.png)

*Bukti: `03-severity-filter.png` — Kontrol severity.*

![Alert terbaru dan View all alerts.](../../images/03-admin/05-security/06-recent-security-alerts.png)

*Bukti: `06-recent-security-alerts.png` — Alert terbaru dan View all alerts.*

setSev/toggleSev membatasi filter yang diizinkan. recentAlerts menyusun event terbaru per reporter dan mengurutkan timestamp, lalu filter severity. Saat by_agent kosong, fallback raw recent; jangan mengklaim fallback pasti menerapkan filter identik. View all alerts membuka browser alert, bukan aksi mitigasi.

**Cuplikan source** — [Security.php · 210–226](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/Security.php#L210-L226)

```php
public function setSev(string $sev): void
{
    if (! in_array($sev, ['all', 'low', 'medium', 'high'], true)) {
        return;
    }

    $this->sev = $sev;
}

public function toggleSev(string $sev): void
{
    if (! in_array($sev, ['low', 'medium', 'high'], true)) {
        return;
    }

    $this->sev = $this->sev === $sev ? 'all' : $sev;
}
```

**Source pendukung:** [Security.php · 234-267](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/Security.php#L234-L267) · [Security.php · 46-124](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/Security.php#L46-L124) · [security.blade.php · 602-612](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/security.blade.php#L602-L612).

### 2.4 Integrations dan Coverage

![Status integrasi layanan.](../../images/03-admin/05-security/04-security-integrations.png)

*Bukti: `04-security-integrations.png` — Status integrasi layanan.*

![Ringkasan coverage environment.](../../images/03-admin/05-security/05-security-environment-coverage.png)

*Bukti: `05-security-environment-coverage.png` — Ringkasan coverage environment.*

integrations memakai verdict monitoring; coverage menghitung telemetry agent. Jumlah agent terpantau bukan bukti semua container aman, dan tidak ada data bukan berarti tidak ada ancaman. Periksa freshness dan cakupan.

**Cuplikan source** — [Security.php · 370–375](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/Security.php#L370-L375)

```php
public function coverage(): array
{
    return app(SecurityDashboard::class)->coverage(
        $this->memoTelemetry(),
    );
}
```

**Source pendukung:** [Security.php · 274-323](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/Security.php#L274-L323) · [SecurityDashboard.php · 455-527](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/SecurityDashboard.php#L455-L527) · [SecurityTelemetryCollector.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/SecurityTelemetryCollector.php).

## Hasil Pengujian

**Pengujian fungsional bersama tim: PASS.** Halaman pemantauan keamanan dapat digunakan.

### Rincian pemeriksaan per fitur

| ID | Skenario | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|
| ADM-SEC-01 | Akses Security | Route halaman tersedia. | GET /admin/security terverifikasi. | PASS — implementasi |
| ADM-SEC-02 | Kartu detail KPI | Kontrol membuka detail indikator. | Binding toggleDetail() lolos audit. | PASS — implementasi |
| ADM-SEC-03 | Severity filter | Kontrol terhubung ke handler severity. | Binding toggleSev() lolos audit. | PASS — implementasi |
| ADM-SEC-04 | Recent Alerts | Kontrol membuka daftar alert. | Binding openAlerts() lolos audit. | PASS — implementasi |
| ADM-SEC-05 | Trend dan range | Range dibatasi pada pilihan yang diizinkan. | Validasi selectedRange dan agregasi trend tersedia. | PASS — implementasi |
| ADM-SEC-06 | Integrations dan Coverage | Data integrasi dan coverage bersumber dari telemetry. | Pemetaan service tersedia pada source. | PASS — implementasi |

PASS — implementasi: pemeriksaan route, binding, handler atau source. PASS — runtime: hasil eksekusi yang tercatat. [Rekap pengujian tim dan bukti teknis](../evidence/2026-12-07-portal-source-audit.md).
