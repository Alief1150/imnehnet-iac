# 04.04 — Student History

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot e6f327d](https://github.com/Alief1150/imnehnet-iac/commit/e6f327d9926a576282cdadd3ac0b51d0cdd7b011)  
**Rute:** `/student/history`

## 1. Fungsi dan alur

History menyajikan riwayat lab milik akun Student. Pada snapshot ini, query dan pemetaan status masih berada pada student-history.blade.php. Page menyediakan view dan guard panel aktif; view memuat record dengan scope kepemilikan. Jangan mendeskripsikan filter sebagai handler Livewire jika implementasinya form GET.

## 2. Implementasi per komponen UI

Nama screenshot mengikuti manifest. Tautan yang belum berisi PNG adalah slot bukti. Cuplikan adalah bagian source pada snapshot, dengan indentasi diringkas; bukan file siap tempel. Penjelasan ditulis di luar kode.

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

## Verifikasi dan batasan

| Bukti | Hasil |
|---|---|
| Audit source | Pemetaan UI, handler dan source pada snapshot di atas. |
| Bukti operator | 23 November: route, referensi status dan pagination PASS read-only. Belum ada hasil uji terbaru seluruh filter/riwayat antar-user. |
| Regression yang perlu dibuktikan | Owner scope, status unknown, empty/error, status filter, page bounds, duration. |

[Laporan verifikasi IAAS-MGMT 23 November](../evidence/2026-11-23-iaas-mgmt-verification.md). Penggunaan web bersama dilaporkan operator; bukan bukti semua skenario telah diuji. Lihat [ringkasan audit dan status pengujian](../evidence/2026-12-07-portal-source-audit.md). Gunakan akun/lab uji; sensor secret dan data pribadi; jangan confirm tindakan destruktif untuk screenshot.
