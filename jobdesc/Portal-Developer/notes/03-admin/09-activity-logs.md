# 03.09 — Admin Activity Logs

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot e6f327d](https://github.com/Alief1150/imnehnet-iac/commit/e6f327d9926a576282cdadd3ac0b51d0cdd7b011)  
**Rute:** `/admin/activity-logs`

## 1. Fungsi dan alur

Activity Logs menyajikan audit aplikasi: waktu, actor, action, status, resource dan metadata. Audit aplikasi berbeda dari log OS atau telemetry Wazuh. ActivityLogService membentuk log, resource Filament menyediakan query, view, filter dan export.

## 2. Implementasi per komponen UI

Cuplikan kode merujuk pada source aplikasi; screenshot mengikuti urutan komponen yang dibahas.

### 2.1 Overview dan status resource

![Tabel log lengkap.](../../images/03-admin/09-activity-logs/01-activity-logs-overview.png)

*Bukti: `01-activity-logs-overview.png` — Tabel log lengkap.*

![Kolom waktu, actor, action, status dan resource.](../../images/03-admin/09-activity-logs/05-logs-status-resource.png)

*Bukti: `05-logs-status-resource.png` — Kolom waktu, actor, action, status dan resource.*

Kolom berasal dari record ActivityLog, actor dari relasi (fallback System). Badge status menyatakan hasil yang dicatat, bukan probe live. ActivityLogService memakai allowlist dan blocked keys saat sanitasi metadata; tidak menjamin setiap description atau jalur logging lain bebas data sensitif.


**Cuplikan source** — [ActivityLogsTable.php · 16–27](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/ActivityLogs/Tables/ActivityLogsTable.php#L16-L27)

```php
TextColumn::make('created_at')
    ->label('When')
    ->since()
    ->dateTooltip()
    ->sortable(),

TextColumn::make('action')
    ->label('Action')
    ->badge()
    ->sortable()
    ->searchable()
    ->color(fn (string $state): string => str_ends_with($state, '_RESULT') ? 'success' : 'gray'),
```

**Source pendukung:** [ActivityLogsTable.php · 16-63](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/ActivityLogs/Tables/ActivityLogsTable.php#L16-L63) · [ActivityLogService.php · 87-152](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/ActivityLogService.php#L87-L152) · [ActivityLog.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Models/ActivityLog.php).

### 2.2 Pencarian, filter dan detail

![Kolom pencarian dan filter status.](../../images/03-admin/09-activity-logs/02-logs-search-filters.png)

*Bukti: `02-logs-search-filters.png` — Kolom pencarian dan filter status.*

![Infolist detail log, metadata dan resource.](../../images/03-admin/09-activity-logs/03-logs-view-detail.png)

*Bukti: `03-logs-view-detail.png` — Infolist detail log, metadata dan resource.*

Filter status membatasi record; ViewAction membuka infolist yang memuat actor, resource, IP/user agent dan metadata. Policy mengatur akses. Jangan menampilkan informasi mahasiswa atau metadata sensitif.

**Cuplikan source** — [ActivityLogsTable.php · 82](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/ActivityLogs/Tables/ActivityLogsTable.php#L82)

```php
ViewAction::make(),
```

**Source pendukung:** [ActivityLogsTable.php · 71-82](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/ActivityLogs/Tables/ActivityLogsTable.php#L71-L82) · [ActivityLogInfolist.php · 19-81](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/ActivityLogs/Schemas/ActivityLogInfolist.php#L19-L81) · [ActivityLogPolicy.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Policies/ActivityLogPolicy.php).

### 2.3 Export CSV/XLSX

![Dialog pilihan format export sebelum submit.](../../images/03-admin/09-activity-logs/04-logs-export.png)

*Bukti: `04-logs-export.png` — Dialog pilihan format export sebelum submit.*

Export memeriksa Admin dan allowlist format. Query menggunakan search dan filter status aktif, diurutkan created_at, kemudian ActivityLogExcelWriter membuat file; aktivitas ekspor dicatat. Response download memakai deleteFileAfterSend. Route download terpisah juga memeriksa role/pola nama. File hasil ekspor tidak diunggah ke repo.

**Cuplikan source** — [ListActivityLogs.php · 43–46](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/ActivityLogs/Pages/ListActivityLogs.php#L43-L46)

```php
abort_unless(auth()->user()?->isAdmin() === true, 403);

$format = $data['format'] ?? 'xlsx';
abort_unless(in_array($format, ['xlsx', 'csv'], true), 422);
```

**Cuplikan source** — [ListActivityLogs.php · 91](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/ActivityLogs/Pages/ListActivityLogs.php#L91)

```php
return response()->download($filePath, $fileName)->deleteFileAfterSend(true);
```

**Source pendukung:** [ListActivityLogs.php · 27-95](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/ActivityLogs/Pages/ListActivityLogs.php#L27-L95) · [web.php · 28-68](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/routes/web.php#L28-L68) · [ActivityLogExcelWriter.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/ActivityLogExcelWriter.php).

## Hasil Pengujian

**Pengujian fungsional bersama tim: PASS.** Riwayat aktivitas portal berhasil ditampilkan.

### Rincian pemeriksaan per fitur

| ID | Skenario | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|
| ADM-LOG-01 | Akses Activity Logs | Route dan konfigurasi tabel tersedia. | GET dan configure() lolos audit. | PASS — implementasi |
| ADM-LOG-02 | Kolom audit | Actor, action, status dan resource dipetakan. | Deklarasi kolom tersedia pada source. | PASS — implementasi |
| ADM-LOG-03 | Search dan filter | Kontrol pencarian dan status tersedia. | Konfigurasi tabel/filter terverifikasi. | PASS — implementasi |
| ADM-LOG-04 | View Detail | Infolist dan ViewAction tersedia. | Deklarasi detail tersedia pada source. | PASS — implementasi |
| ADM-LOG-05 | Export | Handler mendukung format CSV/XLSX dan guard. | Source export dan validasi format tersedia. | PASS — implementasi |

PASS — implementasi: pemeriksaan route, binding, handler atau source. PASS — runtime: hasil eksekusi yang tercatat. [Rekap pengujian tim dan bukti teknis](../evidence/2026-12-07-portal-source-audit.md).
