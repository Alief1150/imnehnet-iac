# 04.04 — Student History

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot e6f327d](https://github.com/Alief1150/imnehnet-iac/commit/e6f327d9926a576282cdadd3ac0b51d0cdd7b011)  
**Rute:** `/student/history`

## 1. Fungsi dan alur

History menyajikan riwayat lab milik akun Student. Pada snapshot ini, query dan pemetaan status masih berada pada student-history.blade.php. Page menyediakan view dan guard panel aktif; view memuat record dengan scope kepemilikan. Jangan mendeskripsikan filter sebagai handler Livewire jika implementasinya form GET.

## 2. Implementasi per komponen UI

Cuplikan kode merujuk pada source aplikasi; screenshot mengikuti urutan komponen yang dibahas.

### 2.1 Overview dan riwayat record

![Halaman Lab History.](../../images/04-student/04-history/01-history-overview.png)

*Bukti: `01-history-overview.png` — Halaman Lab History.*

![Detail kolom Course, Status, Started At, Duration.](../../images/04-student/04-history/03-history-details.png)

*Bukti: `03-history-details.png` — Detail kolom Course, Status, Started At, Duration.*

![Daftar record sesi aktual.](../../images/04-student/04-history/06-history-records.png)

*Bukti: `06-history-records.png` — Daftar record sesi aktual.*

Blade memilih kolom kepemilikan dari schema (user_id/owner_id/student_id); jika user atau kolom tidak ditemukan, menampilkan pesan error, bukan query tanpa scope. Query membatasi pemilik pada getAuthIdentifier, eager load course jika kolom ada, sort berdasarkan started_at/created_at/id yang tersedia dan limit 300. Jadi riwayat yang terlihat bukan seluruh database.

**Cuplikan source** — [student-history.blade.php · 98–108](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/student-history.blade.php#L98-L108)

```php
$query = \App\Models\LabSession::query()

    ->where($owner, $user->getAuthIdentifier());



if ($schema->hasColumn($table, 'course_id')) {

    $query->with('course');

}
```

**Source pendukung:** [student-history.blade.php · 55-140](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/student-history.blade.php#L55-L140) · [student-history.blade.php · 300-395](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/student-history.blade.php#L300-L395) · [StudentHistory.php · 57-65](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/StudentHistory.php#L57-L65).

### 2.2 Status dan filter

![Badge status dan durasi.](../../images/04-student/04-history/02-history-status.png)

*Bukti: `02-history-status.png` — Badge status dan durasi.*

![Pilihan All Status, Completed, In Progress, Stopped, Failed.](../../images/04-student/04-history/05-history-status-filter.png)

*Bukti: `05-history-status-filter.png` — Pilihan All Status, Completed, In Progress, Stopped, Failed.*

Filter membaca query status, allowlist all/completed/running/stopped/failed. Status enum/string dinormalisasi: completed/finished/success menjadi completed; ready/running/active/in_progress menjadi running; stopped/deleted/terminated/cancelled menjadi stopped; failed/error menjadi failed; lainnya other. Ini kategori tampilan riwayat, bukan runtime Incus. Select onchange submit form GET.

**Cuplikan source** — [student-history.blade.php · 58–62](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/student-history.blade.php#L58-L62)

```php
$filter = request()->query('status', 'all');

$allowed = ['all','completed','running','stopped','failed'];

if (!in_array($filter, $allowed, true)) $filter = 'all';
```

**Cuplikan source** — [student-history.blade.php · 156–168](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/student-history.blade.php#L156-L168)

```php
return match(strtolower((string)($statusValue ?? ''))) {

    'completed','finished','success' => 'completed',

    'running','active','ready','in_progress' => 'running',

    'stopped','deleted','terminated','cancelled' => 'stopped',

    'failed','error' => 'failed',

    default => 'other'

};
```

**Source pendukung:** [student-history.blade.php · 141-177](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/student-history.blade.php#L141-L177) · [student-history.blade.php · 260-290](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/student-history.blade.php#L260-L290).

### 2.3 Pagination

![Kontrol navigasi/pagination riwayat.](../../images/04-student/04-history/04-history-action.png)

*Bukti: `04-history-action.png` — Kontrol navigasi/pagination riwayat.*

Setelah filter, total dihitung dari collection; perPage=8, last minimal 1, current dibatasi 1..last. slice mengambil halaman yang diminta. Navigasi tidak memodifikasi sesi. Karena query dibatasi 300 record, pagination hanya mencakup data yang dimuat.

**Cuplikan source** — [student-history.blade.php · 182–190](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/student-history.blade.php#L182-L190)

```php
$total = $rows->count();

$perPage = 8;

$last = max(1, (int)ceil($total / $perPage));

$current = min($last, max(1, (int)request()->query('page',1)));

$items = $rows->slice(($current-1)*$perPage, $perPage);
```

**Source pendukung:** [student-history.blade.php · 175-198](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/student-history.blade.php#L175-L198).

## Hasil Pengujian

**Pengujian fungsional bersama tim: PASS.** Riwayat praktikum berhasil ditampilkan.

### Rincian pemeriksaan per fitur

| ID | Skenario | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|
| STD-HIST-01 | Akses History | Route tersedia. | GET /student/history terverifikasi. | PASS — implementasi |
| STD-HIST-02 | Riwayat pribadi | Query membatasi pemilik sesi. | Owner scope tersedia pada source. | PASS — implementasi |
| STD-HIST-03 | Status sesi | Badge mengikuti kategori status yang dipetakan. | Referensi status lolos pemeriksaan. | PASS — implementasi |
| STD-HIST-04 | Filter | Pilihan status memengaruhi daftar. | Allowlist dan filter query tersedia. | PASS — implementasi |
| STD-HIST-05 | Pagination | Nomor halaman dibatasi dan record dibagi per halaman. | Referensi page dan mekanisme pagination terverifikasi. | PASS — implementasi |

PASS — implementasi: pemeriksaan route, binding, handler atau source. PASS — runtime: hasil eksekusi yang tercatat. [Rekap pengujian tim dan bukti teknis](../evidence/2026-12-07-portal-source-audit.md).
