# 03.01 — Pengembangan Admin Dashboard Webportal IMNEHNET

**Proyek:** IMNEHNET — Webportal IaaS untuk Praktikum Keamanan Siber  
**Bidang:** Portal Developer  
**Penanggung jawab:** Malik  
**Modul:** Admin Panel → Dashboard  
**Status:** Source diaudit, dokumentasi implementasi tersedia; screenshot dan uji fungsional perlu dilengkapi  
**Acuan:** Repository `Alief1150/imnehnet-iac`, branch `main`, diperiksa 23 November 2026

> Dokumen ini menjelaskan kode yang ditemukan pada repository dan mengacu pada pembaruan server yang telah disinkronkan ke GitHub melalui commit `b3370b5`. Contoh kode diberi komentar tambahan untuk pembelajaran; komentar tersebut tidak harus sudah ada dalam source. Tidak ada kode aplikasi yang diubah oleh dokumen ini.

## 1. Deskripsi Pekerjaan

Pengerjaan halaman **Admin Dashboard** ditujukan untuk memberikan ringkasan kondisi Webportal dan aktivitas laboratorium kepada administrator. Pengguna tidak harus membuka satu per satu menu untuk memeriksa jumlah container, jumlah akun, kondisi layanan, aktivitas lab, perkembangan course, dan aktivitas sistem terbaru.

Halaman menggunakan **Filament Dashboard** untuk struktur panel, **widget PHP** untuk menyiapkan data, dan **Blade** untuk menampilkan kartu statistik, grafik, serta tabel. Komponen grafik menerima data dari PHP dan dirender oleh JavaScript.

## 2. Penjelasan Fungsi Halaman dan Implementasi Kode

| File | Tanggung jawab |
|---|---|
| [`app/Filament/Pages/Dashboard.php`](../../../../webportal/app/Filament/Pages/Dashboard.php) | Menentukan halaman dashboard, judul, serta widget berdasarkan role |
| [`app/Filament/Widgets/AdminDashboardOverview.php`](../../../../webportal/app/Filament/Widgets/AdminDashboardOverview.php) | Menyiapkan statistik, data grafik, system health, dan aktivitas terbaru |
| [`resources/views/filament/widgets/admin-dashboard-overview.blade.php`](../../../../webportal/resources/views/filament/widgets/admin-dashboard-overview.blade.php) | Menampilkan kartu KPI, grafik, filter periode, dan Recent Activity |
| [`app/Services/IncusInventoryMonitoringService.php`](../../../../webportal/app/Services/IncusInventoryMonitoringService.php) | Sumber ringkasan container/monitoring inventaris |
| [`app/Services/InfrastructureStatusService.php`](../../../../webportal/app/Services/InfrastructureStatusService.php) | Menyediakan hasil probe kesehatan layanan |
| [`app/Models/User.php`](../../../../webportal/app/Models/User.php) | Model akun pengguna |
| [`app/Models/LabSession.php`](../../../../webportal/app/Models/LabSession.php) | Model sesi lab untuk grafik aktivitas |
| [`app/Models/ActivityLog.php`](../../../../webportal/app/Models/ActivityLog.php) | Model riwayat aktivitas |

## 3. Alur Menampilkan Dashboard

1. Administrator berhasil masuk ke panel `/admin`.
2. Filament memuat class `Dashboard`.
3. Class tersebut memeriksa role melalui `auth()->user()?->isAdmin()`.
4. Untuk Admin, widget `AdminDashboardOverview` dipilih.
5. Method `getViewData()` menyiapkan data dari layanan monitoring, database, sesi lab, dan log aktivitas.
6. Blade menerima variabel dan merender kartu ringkasan, grafik, dan tabel.
7. Pemilihan periode grafik melalui Livewire memicu pembaruan data.

### 3.1 Menentukan Kartu KPI dan Widget Dashboard

```php
// Dashboard.php — cuplikan dari method getWidgets().
// Hanya akun Admin yang mendapatkan widget ringkasan khusus Admin.
public function getWidgets(): array
{
    if (auth()->user()?->isAdmin() === true) {
        return [
            AdminDashboardOverview::class,
        ];
    }

    // Widget yang disediakan untuk konteks non-Admin
    // pada halaman Dashboard generik.
    return [
        EnvironmentStatsOverview::class,
        NeedsAttention::class,
        RecentEnvironments::class,
    ];
}
```

<sub>Kode asli:</sub> [Dashboard.php — getWidgets()](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Dashboard.php).

**Penjelasan:** `auth()->user()` mengambil akun yang login, `?->` menghindari error jika tidak ada user, dan `isAdmin()` menguji role. Daftar class widget memberi tahu Filament komponen yang harus ditampilkan. Pada Student Panel, halaman dashboard aktual didaftarkan terpisah melalui `StudentPanelProvider` dan `StudentDashboard`, sehingga percabangan ini tidak boleh dianggap sebagai keseluruhan implementasi dashboard Student.

## 4. Sumber Data KPI: Running Containers, Total Users dan Aktivitas Lab

### 4.1 Statistik Running Containers dan Total Users

```php
// getViewData() — bagian yang relevan dari source.
// summary() mengembalikan hasil monitoring inventaris Incus.
$inventory = app(IncusInventoryMonitoringService::class)->summary();

// Data container dipakai hanya bila kedua sumber monitoring
// tersedia dan freshness menyatakan data masih baru.
$containersAvailable =
    ($inventory['freshness'] ?? null) === 'fresh'
    && (int) ($inventory['available'] ?? 0) === 2;

// Jika belum terverifikasi, nilainya null dan UI menampilkan "—".
$runningContainers = $containersAvailable
    ? (int) ($inventory['running'] ?? 0)
    : null;

// Eloquent menghitung akun yang tersimpan pada tabel users.
$totalUsers = User::query()->count();
```

<sub>Kode asli:</sub> [AdminDashboardOverview.php — getViewData()](https://github.com/Alief1150/imnehnet-iac/tree/main/webportal/app/Filament/WidgetsAdminDashboardOverview.php).

| Variabel | Fungsi |
|---|---|
| `$inventory` | Menampung ringkasan data container dari service monitoring |
| `$containersAvailable` | Menandai apakah hasil monitoring memenuhi syarat kelayakan |
| `$runningContainers` | Jumlah container berjalan; `null` jika data tidak dapat dipercaya |
| `$totalUsers` | Total akun terdaftar berdasarkan Eloquent |
| `$containerPercentage` | Persentase container berjalan dibanding total container terpantau |

Ketika data monitoring belum tersedia, dashboard tidak mengisi nilai perkiraan. Ini penting agar ringkasan tidak memberikan kesan kondisi infrastruktur telah diperiksa padahal belum.

### 4.2 Menyalurkan data PHP ke Blade

```php
// getViewData() mengembalikan array asosiatif.
// Key menjadi nama variabel yang dapat dibaca Blade.
return [
    'runningContainers' => $runningContainers,
    'containerPercentage' => $containerPercentage,
    'totalUsers' => $totalUsers,
    'systemHealth' => $systemHealth,
    'labActivity' => $labActivity,
    'courseProgress' => $this->courseProgress(),
    'labActivityTrend' => $this->labActivityTrend(),
    'userGrowthTrend' => $this->userGrowthTrend(),
    // Kode asli juga mengirim recentActivity dari ActivityLog.
];
```

<sub>Kode asli:</sub> [AdminDashboardOverview.php — return view data](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Widgets/AdminDashboardOverview.php).

Contohnya, key `'totalUsers'` membuat variabel `$totalUsers` tersedia pada file Blade widget. Blade tidak perlu melakukan query MySQL sendiri untuk menampilkan jumlah pengguna.

## 5. Tampilan Dashboard: KPI, Grafik Aktivitas dan Course Status

### 5.1 Kartu Running Containers

```blade
{{-- Kartu KPI menggunakan class layout dari stylesheet aplikasi. --}}
<section class="card min-w-0 border border-base-content/10 border-b-4 shadow-sm">
    <div class="card-body gap-3 p-5">
        <p>Running Containers</p>

        {{-- Ternary: tampilkan "—" jika monitoring belum tersedia;
             selain itu format nilai bilangan dari PHP. --}}
        <p class="mt-2 text-3xl font-semibold">
            {{ $runningContainers === null
                ? '—'
                : number_format($runningContainers) }}
        </p>

        {{-- @if menentukan apakah persentase dapat ditampilkan. --}}
        @if ($containerPercentage !== null)
            <span>{{ number_format($containerPercentage, 1) }}%</span>
        @else
            <span>Inventory unavailable</span>
        @endif
    </div>
</section>
```

<sub>Kode asli:</sub> [admin-dashboard-overview.blade.php — KPI Running Containers](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/widgets/admin-dashboard-overview.blade.php).

Cuplikan di atas disederhanakan dari markup lengkap agar logika mudah dipahami. **`{{ ... }}` melakukan output ter-escape**, sedangkan `@if` merupakan percabangan kondisional pada Blade. Nilai berasal dari widget PHP, bukan dari perhitungan browser.

### 5.2 Kartu Total Users dan tren pertumbuhan

Kartu **Total Users** menampilkan `number_format($totalUsers)`. Di bagian bawah, Blade membaca `$userGrowthTrend['direction']` dan `$userGrowthTrend['value']` untuk menampilkan tren naik, turun, datar, atau keterangan tidak ada baseline sebelumnya. Tren dihitung dari selisih jumlah akun baru dalam periode berjalan dibanding periode sebelumnya.

### 5.3 Grafik Lab Activity dan filter periode

```blade
{{-- wire:model.live menyinkronkan pilihan periode ke properti
     public int $activityDays = 30 pada widget Livewire. --}}
<select wire:model.live="activityDays"
        class="select select-sm w-36"
        aria-label="Lab activity period">
    <option value="7">Last 7 Days</option>
    <option value="30">Last 30 Days</option>
    <option value="90">Last 90 Days</option>
</select>

{{-- @js mengubah array PHP menjadi data JavaScript secara aman.
     x-init memanggil fungsi pembuat grafik dari frontend aplikasi. --}}
<div
    wire:key="lab-activity-chart-{{ $activityDays }}"
    x-data
    x-init="
        const instance = window.createImnehnetLabChart(
            $refs.chart,
            @js($labActivity['labels']),
            @js($labActivity['values'])
        );
        $cleanup(() => instance?.destroy());
    "
>
    <div wire:ignore x-ref="chart"
         class="min-h-[260px] w-full"></div>
</div>
```

<sub>Kode asli:</sub> [admin-dashboard-overview.blade.php — Lab Activity chart/filter](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/widgets/admin-dashboard-overview.blade.php); [AdminDashboardOverview.php — labActivity()](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Widgets/AdminDashboardOverview.php).

**Mengapa ada pilihan Last 7/30/90 Days?** Agar administrator dapat membandingkan aktivitas sesi lab dalam beberapa periode tanpa membuka halaman laporan yang lain. Nilai `activityDays` diperiksa lagi pada backend; hanya `7`, `30`, atau `90` yang diterima. Fungsi `labActivity()` menyusun label tanggal beserta jumlah sesi yang dimulai, lalu JavaScript menggambarkannya.

**Arti direktif:** `wire:model.live` mengirim pembaruan property Livewire, `wire:key` membantu mengidentifikasi ulang elemen ketika periode berubah, `x-init` menjalankan inisialisasi JavaScript dari Alpine, `x-ref` menandai node grafik, dan `wire:ignore` menghindari Livewire menimpa DOM yang dikelola pustaka grafik.

### 5.4 Course Status

Kartu **Course Status** mengambil array dari method `courseProgress()`, dengan empat nilai: `completed`, `inProgress`, `notStarted`, dan `total`. Grafik menggunakan `window.createImnehnetCourseChart()`. Method menghitung status **berdasarkan mahasiswa**, bukan jumlah semua percobaan lab: pengguna dianggap completed jika minimal satu sesinya selesai, in progress jika memiliki sesi tanpa completed, dan not started jika belum memiliki sesi terkait course.


### 5.4.1 Pengambilan Status Course dan Progres Mahasiswa

```php
// Penjelasan: menghitung progres per student, bukan sekadar total sesi.
    private function courseProgress(): array
    {
        $course = Course::webServerBreach();

        $studentIds = User::query()
            ->where('role', 'student')
            ->pluck('id');

        $total = $studentIds->count();

        if ($course === null || $total === 0) {
            return [
                'completed' => 0,
                'inProgress' => 0,
                'notStarted' => $total,
                'total' => $total,
            ];
        }
```

<sub>Kode asli:</sub> [AdminDashboardOverview.php — courseProgress() baris 99–116](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Widgets/AdminDashboardOverview.php#L99-L116).

**Logika:** method `courseProgress()` mengambil course, lalu daftar `user_id` yang berperan sebagai Student. Untuk setiap akun yang mempunyai sesi, status dibedakan menjadi `completed`, `inProgress`, dan `notStarted` berdasarkan riwayat `LabSession`. Variabel `$total` adalah jumlah mahasiswa yang diperiksa; `$sessionsByStudent` berisi sesi yang dikelompokkan berdasarkan pemilik.

### 5.4.2 Kartu dan Visualisasi Course Status

```blade
{{-- Penjelasan: data PHP dikirim ke pembuat grafik Course Status di JavaScript. --}}
                                        $courseProgress['completed'],
                                        $courseProgress['inProgress'],
                                        $courseProgress['notStarted'],
                                    ]),
                                    {{ $courseProgress['total'] }}
                                );

                                $cleanup(() => instance?.destroy());
                            "
                            class="min-w-0"
                        >
                            <div
                                x-ref="chart"
```

<sub>Kode asli:</sub> [admin-dashboard-overview.blade.php — Course Chart baris 184–196](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/widgets/admin-dashboard-overview.blade.php#L184-L196).

**Logika:** `@js(...)` mengirim array kategori untuk grafik, sementara `$courseProgress['total']` menjadi total pembanding. `wire:ignore` menjaga agar elemen grafik tidak rusak saat Livewire memperbarui komponen.

### 5.5 Recent Activity

```php
// Bagian query pada getViewData().
'recentActivity' => ActivityLog::query()
    ->with('actor')        // Eager loading user pelaku aktivitas.
    ->latest('created_at') // Urutkan catatan paling baru.
    ->limit(5)             // Ambil lima aktivitas terbaru.
    ->get(),
```

<sub>Kode asli:</sub> [AdminDashboardOverview.php — recentActivity query](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Widgets/AdminDashboardOverview.php).

```blade
{{-- Source menampilkan data pada tabel lengkap Time, Event,
     Details, User, dan Type. --}}
<div wire:poll.10s class="card">
    {{-- wire:poll.10s memicu refresh komponen Livewire berkala. --}}
    <table class="table">
        <tbody>
            @forelse ($recentActivity as $activity)
                <tr>
                    <td>
                        {{ $activity->created_at?->diffForHumans() ?? '—' }}
                    </td>
                    <td>{{ $activity->description ?: 'Activity recorded' }}</td>
                    <td>{{ $activity->actor?->name ?? 'System' }}</td>
                </tr>
            @empty
                <tr><td>No recent activity recorded.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
```

<sub>Kode asli:</sub> [admin-dashboard-overview.blade.php — Recent Activity](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/widgets/admin-dashboard-overview.blade.php). Cuplikan dokumentasi diringkas.

`@forelse` merupakan perulangan dengan kondisi ketika daftar kosong. `$activity->actor?->name` mengambil nama pelaku dari relasi model, sedangkan `diffForHumans()` mengubah tanggal menjadi relatif (misalnya *3 minutes ago*). Contoh ini disingkat; tabel asli juga membedakan jenis event menggunakan badge dan label yang berasal dari action.

## 6. System Health — Klasifikasi Status Layanan

Cuplikan berikut dibaca dari source pada branch `main`; baris pertama adalah komentar penjelasan yang hanya ditambahkan dalam dokumentasi.

```php
// CATATAN DOKUMENTASI (bukan kode produksi): Prioritas penilaian health: Offline bila layanan core offline; Critical bila masalah core >= 2; Healthy jika semua cek sehat; Unknown jika seluruh pemeriksaan unknown; selain itu Degraded.
            if ($coreOffline) {
                return $result(
                    'Offline',
                    'Core platform services unavailable',
                    '#ef4444'
                );
            }

            if ($coreProblems >= 2) {
                return $result(
                    'Critical',
                    'Major infrastructure disruption',
                    '#f97316'
                );
            }

            if ($unhealthy === 0 && $unknown === 0) {
                return $result(
                    'Healthy',
                    'All monitored services operational',
                    '#22c55e'
                );
            }

            // Unknown checks must never produce Healthy.
            if ($unhealthy === 0 && $unknown === count($summary)) {
                return $result(
                    'Unknown',
                    'Health could not be verified',
                    '#94a3b8'
                );
            }

            return $result(
                'Degraded',
                $unknown > 0
                    ? 'Some services unavailable or unverified'
                    : 'Some services are experiencing issues',
                '#eab308'
            );
        } catch (Throwable) {
            return $result(
                'Unknown',
                'Health checks are unavailable',
                '#94a3b8'
            );
        }
    }

```

**[Buka kode asli — app/Filament/Widgets/AdminDashboardOverview.php (L265–L313)](https://github.com/Alief1150/imnehnet-iac/blob/b3370b58f5cda76e6b982cc788a1cf42ef75ecdf/webportal/app/Filament/Widgets/AdminDashboardOverview.php#L265-L313)**

**Penjelasan teknis:** `InfrastructureStatusService::summary()` menyediakan status pemeriksaan infrastruktur. Logika PHP menetapkan **Offline** saat layanan inti offline, **Critical** untuk setidaknya dua masalah inti, **Healthy** jika tidak ada unhealthy/unknown, **Unknown** saat hasil tidak memadai, dan **Degraded** untuk kondisi penurunan yang tersisa. Ini **lima label status**, bukan empat; jangan mempertahankan narasi skor persentase sebagai indikator utama.

## 7. Dokumentasi Screenshot

Unggah screenshot ke folder `jobdesc/Portal-Developer/images/03-admin/01-dashboard/`. Lokasi gambar di bawah adalah placeholder dan akan tampil setelah file diunggah.

![Gambar 1 — Dashboard Admin keseluruhan](../../images/03-admin/01-dashboard/01-dashboard-overview.png)

*Gambar 1. Tampilan Admin Dashboard yang memperlihatkan ringkasan statistik dan tata letak halaman.*

![Gambar 2 — Kartu KPI](../../images/03-admin/01-dashboard/02-kpi-cards.png)

*Gambar 2. Kartu Running Containers, Total Users, dan System Health.*

![Gambar 3 — Grafik aktivitas lab](../../images/03-admin/01-dashboard/03-lab-activity.png)

*Gambar 3. Grafik Lab Activity dan filter pilihan periode 7, 30, atau 90 hari.*

![Gambar 4 — Course Status](../../images/03-admin/01-dashboard/04-course-status.png)

*Gambar 4. Grafik progres Student pada course.*

![Gambar 5 — Recent Activity](../../images/03-admin/01-dashboard/05-recent-activity.png)

*Gambar 5. Tabel aktivitas terbaru beserta badge event, deskripsi, pelaku, dan waktu.*

## 8. Verifikasi dan Pengujian

### Tujuan dan Lingkungan Pengujian

Memastikan implementasi modul dapat ditelusuri dari route Laravel/Filament ke class PHP, tampilan Blade, serta metode/aksi backend yang digunakan. Pengujian berlangsung di **IAAS-MGMT** pada **23 November 2026** menggunakan aplikasi `/home/iaas/projects/webportal-iaas`. Metode berupa skrip **read-only** yang melakukan bootstrap Laravel, inspeksi method/source, dan membaca database bila relevan.

### Tabel Hasil Pengujian

| ID | Skenario pemeriksaan | Kriteria keberhasilan | Hasil aktual dari terminal | Status |
|---|---|---|---|---|
| AD-DB-01 | Akses route Admin | GET `/admin` terdaftar dan class Dashboard tersedia | `filament.admin.pages.dashboard` dan class ditemukan | PASS |
| AD-DB-02 | Pengelolaan widget | Method getWidgets dan widget Overview tersedia | `getWidgets()`, `getHeaderWidgets()`, `getFooterWidgets()` ditemukan | PASS |
| AD-DB-03 | Indikator System Health | Lima kategori health tercakup dalam logika PHP | `Healthy`, `Degraded`, `Critical`, `Offline`, `Unknown` semuanya ditemukan | PASS |
| AD-DB-04 | Sumber widget | Source `AdminDashboardOverview.php` dapat dibaca | Pemeriksaan file source dan class berhasil | PASS |

**Interpretasi status:** **PASS** berarti pemeriksaan implementasi yang tercantum benar-benar lolos pada terminal. Ini **bukan** hasil klik dan eksekusi operasi produksi.

### Bukti dan Pembahasan

**Rekap Admin Panel V2:** 10 modul **PASS**, 146 pemeriksaan **PASS**, 0 FAIL; angka 146 adalah akumulasi seluruh Admin, bukan jumlah khusus modul ini. Waktu output terminal **05:04:41** (waktu server). Bukti terstruktur: **[Transkrip ringkas pengujian IAAS-MGMT](../evidence/2026-11-23-iaas-mgmt-verification.md)**. File bukti mengutip keluaran hasil terminal yang diberikan operator, termasuk route, method, dan binding yang terdeteksi. Tautan source PHP/Blade terdapat pada bagian implementasi dan referensi dokumen ini.

**Analisis:** seluruh baris yang diuji memenuhi kriteria berupa ketersediaan route, file/class, dan keterhubungan UI–handler sebagaimana cakupan script. Tidak ditemukan kegagalan di dalam pemeriksaan tersebut.

### Batasan dan Tindak Lanjut

Pengujian ini **tidak** menekan tombol pada browser, menjalankan perubahan data, membuka sesi terminal, mengubah environment, atau memvalidasi seluruh output service secara end-to-end. Karena itu, aksi nyata tersebut tidak diklaim PASS. Bukti screenshot terminal lengkap yang disensor dapat dilampirkan saat penyusunan laporan akhir.


## 9. Hasil, Kendala, dan Evaluasi

Berdasarkan inspeksi source, Admin Dashboard telah memiliki struktur KPI, grafik Lab Activity, ringkasan Course Status, dan Recent Activity. Logika pengolahan data berada pada PHP widget; Blade berperan untuk menampilkannya dengan gaya antarmuka IMNEHNET. Pemisahan ini mempermudah perubahan UI tanpa harus menduplikasi query dan perhitungan dalam template.

Hal yang perlu dilanjutkan adalah pengumpulan screenshot aktual, pengujian fungsi filter serta grafik, dan sinkronisasi source versi System Health empat status dari server ke GitHub. Selain itu, klaim *real-time* perlu dipakai hati-hati: Recent Activity menggunakan polling 10 detik, sedangkan kesehatan infrastruktur menggunakan cache/probe yang mempunyai interval sendiri.

## 10. Kesimpulan

Halaman **Admin Dashboard** berfungsi sebagai titik ringkasan aktivitas dan kondisi Webportal IMNEHNET. Komponen utamanya adalah Filament Page, widget PHP, Blade, Eloquent, service monitoring, serta JavaScript grafik. Dokumentasi ini mencatat keterkaitan setiap komponen, variabel utama, cara kerja filter, dan logika pengambilan data, sekaligus menjaga perbedaan antara source yang telah masuk repository dan pembaruan terbaru yang sudah masuk commit `b3370b5`.

**Dokumentasi berikutnya:** `03-admin/02-terminal.md`, setelah screenshot dan verifikasi Dashboard dilengkapi.

---

## Referensi

- [Dashboard.php](../../../../webportal/app/Filament/Pages/Dashboard.php)
- [AdminDashboardOverview.php](../../../../webportal/app/Filament/Widgets/AdminDashboardOverview.php)
- [admin-dashboard-overview.blade.php](../../../../webportal/resources/views/filament/widgets/admin-dashboard-overview.blade.php)
- [InfrastructureStatusService.php](../../../../webportal/app/Services/InfrastructureStatusService.php)


---


---

## Audit kelengkapan UI dan sumber kode — 30 November 2026

> Addendum ini melengkapi screenshot dan pemetaan komponen terhadap source GitHub `main`. Dokumen audit 23 November di atas dipertahankan sebagai bukti historis. Screenshot baru adalah **rencana bukti**, bukan bukti yang sudah diunggah. UI produksi dapat berbeda apabila server memiliki patch lokal yang belum dipush.

### Pemetaan fitur dan implementasi

Widget Filament menyediakan KPI, aktivitas dan ringkasan; telusuri widget aktual sebelum menyatakan metrik telah teruji.

**Source terkait:**

- [`app/Filament/Pages/Dashboard.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Dashboard.php)
- [`app/Filament/Widgets/`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Widgets/)

### Checklist screenshot lengkap

Simpan pada `jobdesc/Portal-Developer/images/03-admin/01-dashboard/`. Nama di bawah sudah dibuat sebagai tautan gambar agar otomatis termuat jika berkas diunggah pada path yang tepat.

**1. Tampilan dashboard** — `01-dashboard-overview.png`

![ Tampilan dashboard ](../../images/03-admin/01-dashboard/01-dashboard-overview.png)

**2. Kartu KPI** — `02-kpi-cards.png`

![ Kartu KPI ](../../images/03-admin/01-dashboard/02-kpi-cards.png)

**3. Aktivitas lab** — `03-lab-activity.png`

![ Aktivitas lab ](../../images/03-admin/01-dashboard/03-lab-activity.png)

**4. Status course** — `04-course-status.png`

![ Status course ](../../images/03-admin/01-dashboard/04-course-status.png)

**5. Aktivitas terakhir** — `05-recent-activity.png`

![ Aktivitas terakhir ](../../images/03-admin/01-dashboard/05-recent-activity.png)

**Batasan:** Screenshot wajib berasal dari UI asli yang sesuai, bukan rekayasa; sensor data sensitif. Ketersediaan handler/source tidak otomatis membuktikan eksekusi end-to-end.


---

## Lampiran teknis: pembacaan kode PHP asli dan hubungan UI (30 November 2026)

**Metodologi:** setiap cuplikan PHP di bawah disalin langsung dari sumber `main` pada saat audit. Cuplikan adalah awal method (bukan keseluruhan implementasi); tautan **kode asli lengkap** berada tepat setelah penjelasan dan di indeks terakhir. Jangan menyamakan temuan kode dengan hasil uji end-to-end.

### 1. Penyusunan Widget Statistik, Aktivitas dan Kebutuhan Tindakan

<sub>Method PHP: `getWidgets()` · [Buka kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Dashboard.php)</sub>

`getWidgets()` merakit kartu dan widget dari kelas Filament; kartu statistik bukan angka hardcoded di Markdown. Buka sumber setiap widget untuk query asli dan format nilai.

**Cuplikan awal kode asli:**

```php
     */
    public function getWidgets(): array
    {
        if (auth()->user()?->isAdmin() === true) {
            return [
                AdminDashboardOverview::class,
            ];
        }

        return [
            EnvironmentStatsOverview::class,
            NeedsAttention::class,
            RecentEnvironments::class,
```

**[Buka implementasi method dan kode lengkap di GitHub](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Dashboard.php#L40)**. Baca lanjutan body method untuk nilai return, dependency dan pengendalian error.

### 2. Kontrol Aksi Dashboard

<sub>Method PHP: `getHeaderActions()` · [Buka kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Dashboard.php)</sub>

`getHeaderActions()` mendefinisikan kontrol bagian atas, bila aktif; cek callback dan kebijakan akses sebelum menyatakan aksi berhasil.

**Cuplikan awal kode asli:**

```php
     */
    protected function getHeaderActions(): array
    {
        // Paired labs are created exclusively through My Labs.
        return [];
    }

    protected function getHeaderWidgets(): array
    {
        return [];
    }

    protected function getFooterWidgets(): array
```

**[Buka implementasi method dan kode lengkap di GitHub](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Dashboard.php#L58)**. Baca lanjutan body method untuk nilai return, dependency dan pengendalian error.

### 3. Susunan Widget Header Dashboard

<sub>Method PHP: `getHeaderWidgets()` · [Buka kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Dashboard.php)</sub>

`getHeaderWidgets()` dan `getFooterWidgets()` menentukan penempatan widget; data dapat memiliki waktu pembaruan yang berbeda.

**Cuplikan awal kode asli:**

```php

    protected function getHeaderWidgets(): array
    {
        return [];
    }

    protected function getFooterWidgets(): array
    {
        return [];
    }
}

```

**[Buka implementasi method dan kode lengkap di GitHub](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Dashboard.php#L64)**. Baca lanjutan body method untuk nilai return, dependency dan pengendalian error.

### 4. Susunan Widget Footer Dashboard

<sub>Method PHP: `getFooterWidgets()` · [Buka kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Dashboard.php)</sub>

undefined

**Cuplikan awal kode asli:**

```php

    protected function getFooterWidgets(): array
    {
        return [];
    }
}

```

**[Buka implementasi method dan kode lengkap di GitHub](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Dashboard.php#L69)**. Baca lanjutan body method untuk nilai return, dependency dan pengendalian error.

### Alur antarlapisan dan validasi

1. **Halaman PHP/Filament** memperoleh data atau menerima action dan memeriksa akses pada server.
2. **Service/model** melakukan query atau operasi yang memang diperlukan; UI tidak boleh dianggap sumber kebenaran status.
3. **Blade/Livewire atau widget** menampilkan data, binding aksi dan status loading; perhatikan bahwa refresh UI tidak selalu berarti refresh backend langsung.
4. **Pembuktian fitur** memerlukan pemeriksaan output aktual dan screenshot; jangan memakai cuplikan metode sebagai bukti operasi sukses.

### Tautan kode asli lengkap (bukan contoh ringkas)

**File utama yang diaudit:** [`webportal/app/Filament/Pages/Dashboard.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Dashboard.php).

- **[Buka kode asli lengkap: `webportal/app/Filament/Widgets/AdminDashboardOverview.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Widgets/AdminDashboardOverview.php)**
- **[Buka kode asli lengkap: `webportal/app/Filament/Widgets/EnvironmentStatsOverview.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Widgets/EnvironmentStatsOverview.php)**
- **[Buka kode asli lengkap: `webportal/app/Filament/Widgets/NeedsAttention.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Widgets/NeedsAttention.php)**
- **[Buka kode asli lengkap: `webportal/app/Filament/Widgets/RecentEnvironments.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Widgets/RecentEnvironments.php)**

