# 03 — Admin Activity Logs: Dokumentasi Implementasi

**Proyek:** IMNEHNET  
**Penanggung jawab:** Septihadi Malik — Portal Developer  
**Source audit:** `Alief1150/imnehnet-iac`, branch `main`, 23 November 2026  
**Status:** Dokumentasi source; screenshot dan pengujian fungsional masih perlu bukti.

> Kode di bawah merupakan cuplikan **source asli** yang ditambahkan komentar penjelasan. Cuplikan parsial tidak selalu merupakan fungsi lengkap yang siap dieksekusi. Tautan setelah blok membuka baris sumber langsung di GitHub. Tidak ada perubahan source aplikasi.

## 1. Ruang lingkup dan fungsi

Halaman log aktivitas untuk audit event akun, user dan infrastruktur. Filament Table menghasilkan kolom dan aksi View/Export tanpa harus membuat file Blade khusus.

## 2. Alur implementasi

1. Pengguna mengakses halaman melalui panel Admin yang telah diautentikasi.
2. Class PHP Filament menyiapkan state, model, query atau service backend.
3. Komponen Blade atau tabel Filament menampilkan data, form dan tombol aksi.
4. Interaksi diteruskan ke method PHP melalui Livewire/Filament.
5. Operasi yang memengaruhi data harus diverifikasi hasil dan otorisasinya di sisi server.

## 3. Penjelasan Fungsi Halaman dan Implementasi Kode

### 3.1 Resource Audit Trail Aktivitas

<sub>Implementasi: `ActivityLogResource.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/ActivityLogs/ActivityLogResource.php#L23-L35)</sub>

```php
// Penjelasan: Role Admin menjadi syarat akses resource.

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() === true;
    }

    public static function form(Schema $schema): Schema
    {
        return ActivityLogForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
```

<sub>Kode asli:</sub> [ActivityLogResource.php — baris 23–35](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/ActivityLogs/ActivityLogResource.php#L23-L35).

**Pembahasan:** Role Admin menjadi syarat akses resource. Method/properti PHP menerima state, melakukan pemeriksaan dan mengolah data sesuai kebutuhan modul. Validasi backend tetap diperlukan walaupun UI menyediakan indikator visual.

### 3.2 Tabel Waktu, Actor, Action dan Status

<sub>Implementasi: `ActivityLogsTable.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/ActivityLogs/Tables/ActivityLogsTable.php#L15-L27)</sub>

```php
// Penjelasan: Kolom waktu ditampilkan relatif dan memiliki tooltip tanggal.
            ->columns([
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

<sub>Kode asli:</sub> [ActivityLogsTable.php — baris 15–27](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/ActivityLogs/Tables/ActivityLogsTable.php#L15-L27).

**Pembahasan:** Kolom waktu ditampilkan relatif dan memiliki tooltip tanggal. Method/properti PHP menerima state, melakukan pemeriksaan dan mengolah data sesuai kebutuhan modul. Validasi backend tetap diperlukan walaupun UI menyediakan indikator visual.

### 3.3 Filter Status serta Pencarian Log

<sub>Implementasi: `ActivityLogsTable.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/ActivityLogs/Tables/ActivityLogsTable.php#L28-L40)</sub>

```php
// Penjelasan: Nama pelaku berasal dari relasi actor; fallback System.

                TextColumn::make('actor.name')
                    ->label('Actor')
                    ->placeholder('System')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('description')
                    ->label('Description')
                    ->wrap()
                    ->searchable()
                    ->sortable(),

```

<sub>Kode asli:</sub> [ActivityLogsTable.php — baris 28–40](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/ActivityLogs/Tables/ActivityLogsTable.php#L28-L40).

**Pembahasan:** Nama pelaku berasal dari relasi actor; fallback System. Method/properti PHP menerima state, melakukan pemeriksaan dan mengolah data sesuai kebutuhan modul. Validasi backend tetap diperlukan walaupun UI menyediakan indikator visual.

### 3.4 Halaman Daftar Log Aktivitas

<sub>Implementasi: `ListActivityLogs.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/ActivityLogs/Pages/ListActivityLogs.php#L26-L38)</sub>

```php
// Penjelasan: Export memakai Filament Action dengan pilihan format.
        return [
            Action::make('export')
                ->label('Export')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->button()
                ->schema([
                    Select::make('format')
                        ->label('Format file')
                        ->options([
                            'xlsx' => 'Excel (.xlsx)',
                            'csv' => 'CSV (.csv)',
                        ])
```

<sub>Kode asli:</sub> [ListActivityLogs.php — baris 26–38](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/ActivityLogs/Pages/ListActivityLogs.php#L26-L38).

**Pembahasan:** Export memakai Filament Action dengan pilihan format. Method/properti PHP menerima state, melakukan pemeriksaan dan mengolah data sesuai kebutuhan modul. Validasi backend tetap diperlukan walaupun UI menyediakan indikator visual.

### 3.5 Detail Riwayat Aktivitas dan Metadata

<sub>Implementasi: `ListActivityLogs.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/ActivityLogs/Pages/ListActivityLogs.php#L44-L56)</sub>

```php
// Penjelasan: Pilihan XLSX atau CSV dibaca oleh handler PHP.

                    $format = $data['format'] ?? 'xlsx';
                    abort_unless(in_array($format, ['xlsx', 'csv'], true), 422);

                    $query = ActivityLog::query()
                        ->with('actor')
                        ->when(filled($this->tableSearch ?? null), function (Builder $query): void {
                            $search = $this->tableSearch;

                            $query->where(function (Builder $query) use ($search): void {
                                $query
                                    ->where('action', 'like', "%{$search}%")
                                    ->orWhere('description', 'like', "%{$search}%")
```

<sub>Kode asli:</sub> [ListActivityLogs.php — baris 44–56](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/ActivityLogs/Pages/ListActivityLogs.php#L44-L56).

**Pembahasan:** Pilihan XLSX atau CSV dibaca oleh handler PHP. Method/properti PHP menerima state, melakukan pemeriksaan dan mengolah data sesuai kebutuhan modul. Validasi backend tetap diperlukan walaupun UI menyediakan indikator visual.

## 4. Nama screenshot dan lokasi penyimpanan

Folder: `jobdesc/Portal-Developer/images/03-admin/09-activity-logs/`

![Gambar 1 — Activity Logs](../../images/03-admin/09-activity-logs/01-activity-logs-overview.png)

*Gambar 1. Activity Logs — activity logs overview.*

![Gambar 2 — Activity Logs](../../images/03-admin/09-activity-logs/02-logs-search-filters.png)

*Gambar 2. Activity Logs — logs search filters.*

![Gambar 3 — Activity Logs](../../images/03-admin/09-activity-logs/03-logs-view-detail.png)

*Gambar 3. Activity Logs — logs view detail.*

![Gambar 4 — Activity Logs](../../images/03-admin/09-activity-logs/04-logs-export.png)

*Gambar 4. Activity Logs — logs export.*

## 5. Pemeriksaan dan pengujian

### Tujuan dan Metode Pengujian

Pengujian bertujuan memverifikasi kesesuaian route, class PHP, antarmuka Blade, dan interaksi/handler yang dapat diperiksa di source modul. Lingkungan pengujian: server **IAAS-MGMT**, proyek `/home/iaas/projects/webportal-iaas`, **23 November 2026**. Metode: skrip PHP CLI Laravel **read-only** tanpa mutasi database atau infrastruktur.

### Tabel Hasil Pengujian

| ID | Skenario pemeriksaan | Kriteria keberhasilan | Hasil aktual dari terminal | Status |
|---|---|---|---|---|
| AD-LOG-01 | Route Activity Logs | Route resource terdaftar | GET `/admin/activity-logs` ditemukan | PASS |
| AD-LOG-02 | Resource dan class | Resource dapat dimuat | `ActivityLogResource` tersedia | PASS |
| AD-LOG-03 | Daftar aktivitas | Method `table()` tersedia | Method terdeteksi dari class resource | PASS |
| AD-LOG-04 | Detail dan navigasi | Method `infolist()` dan `getPages()` ada | Kedua method terdeteksi | PASS |
| AD-LOG-05 | Table dan akses | Konfigurasi tabel dan pemeriksaan akses ditemukan | `ActivityLogsTable::configure()` dan `canAccess()` tersedia | PASS |

### Bukti dan Analisis

**Rekap Admin V2:** 10/10 modul PASS, 146 pemeriksaan PASS, 0 FAIL, pada 23 November 2026 pukul 05:04:41 menurut output terminal. Angka 146 merupakan total lintas Admin, bukan hanya modul ini.

**Bukti terminal:** [Ringkasan transkrip hasil pengujian IAAS-MGMT](../evidence/2026-11-23-iaas-mgmt-verification.md). Cuplikan bukti berasal dari output yang diserahkan operator dan dikaitkan dengan source modul pada bagian implementasi dokumen ini.

**Analisis:** pada skenario yang diuji, route, class, method dan/atau hubungan binding yang relevan berhasil ditemukan. Status **PASS** pada tabel menyatakan *verifikasi implementasi*, bukan kepastian setiap operasi tombol berhasil dieksekusi secara runtime.

### Batasan Pengujian

Pengujian belum mengklik kontrol browser secara nyata, mengeksekusi aksi infrastruktur, membuka sesi terminal, memodifikasi course/user/settings, atau menguji seluruh kebijakan akses dengan akun berbeda. Hasil operasi tersebut harus dicatat melalui skenario end-to-end tersendiri. Untuk laporan akhir, tambahkan screenshot terminal asli yang telah disensor jika disyaratkan dosen.


## 6. Kesimpulan dan tindak lanjut

Source modul Activity Logs telah diaudit dan terdokumentasi menggunakan 5 cuplikan kode dengan tautan ke baris aslinya. Verifikasi source dan hubungan handler di server `iaas-mgmt` telah lulus pengujian implementasi; uji interaksi langsung dan screenshot tetap dibedakan.


---


---

## Audit kelengkapan UI dan sumber kode — 30 November 2026

> Addendum ini melengkapi screenshot dan pemetaan komponen terhadap source GitHub `main`. Dokumen audit 23 November di atas dipertahankan sebagai bukti historis. Screenshot baru adalah **rencana bukti**, bukan bukti yang sudah diunggah. UI produksi dapat berbeda apabila server memiliki patch lokal yang belum dipush.

### Pemetaan fitur dan implementasi

Kolom created_at, action, actor.name, description, status, resource_type dan ip_address ada pada ActivityLogsTable. Jangan klaim export tanpa bukti tombol UI.

**Source terkait:**

- [`app/Filament/Resources/ActivityLogs/Tables/ActivityLogsTable.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/ActivityLogs/Tables/ActivityLogsTable.php)
- [`app/Filament/Resources/ActivityLogs/Pages/ViewActivityLog.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/ActivityLogs/Pages/ViewActivityLog.php)
- [`app/Filament/Resources/ActivityLogs/Schemas/ActivityLogInfolist.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/ActivityLogs/Schemas/ActivityLogInfolist.php)

### Checklist screenshot lengkap

Simpan pada `jobdesc/Portal-Developer/images/03-admin/09-activity-logs/`. Nama di bawah sudah dibuat sebagai tautan gambar agar otomatis termuat jika berkas diunggah pada path yang tepat.

**1. Tabel activity log** — `01-activity-logs-overview.png`

![ Tabel activity log ](../../images/03-admin/09-activity-logs/01-activity-logs-overview.png)

**2. Search dan filter** — `02-logs-search-filters.png`

![ Search dan filter ](../../images/03-admin/09-activity-logs/02-logs-search-filters.png)

**3. Detail log** — `03-logs-view-detail.png`

![ Detail log ](../../images/03-admin/09-activity-logs/03-logs-view-detail.png)

**4. Ekspor log hanya jika benar-benar tersedia** — `04-logs-export.png`

![ Ekspor log hanya jika benar-benar tersedia ](../../images/03-admin/09-activity-logs/04-logs-export.png)

**5. Kolom status dan jenis resource** — `05-logs-status-resource.png`

![ Kolom status dan jenis resource ](../../images/03-admin/09-activity-logs/05-logs-status-resource.png)

**Batasan:** Screenshot wajib berasal dari UI asli yang sesuai, bukan rekayasa; sensor data sensitif. Ketersediaan handler/source tidak otomatis membuktikan eksekusi end-to-end.


---

## Lampiran teknis: pembacaan kode PHP asli dan hubungan UI (30 November 2026)

Cuplikan berasal dari sumber `main`, menunjukkan awal method dan dipakai untuk menjelaskan variabel serta dependency. **Bukan pengganti file lengkap**: tautan ke source asli ditempatkan setelah setiap cuplikan. Status server yang hanya dipatch lokal belum otomatis ada pada GitHub.

### 1. Kolom Audit Trail, Filter dan View Detail

<sub>Method PHP: `configure()` · [Buka kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/ActivityLogs/Tables/ActivityLogsTable.php)</sub>

`configure()` menampilkan created_at, action, actor.name, description, status, resource_type, ip_address, pencarian pada kolom tertentu, filter status dan ViewAction. Read-only audit trail harus dibedakan dari perubahan yang dilakukan oleh actor. Kode yang diperiksa tidak membuktikan adanya tombol ekspor sehingga `04-logs-export.png` hanya berlaku jika fitur itu benar-benar terlihat.

```php
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('When')
                    ->since()
                    ->dateTooltip()
                    ->sortable(),

                TextColumn::make('action')
                    ->label('Action')
```

**[Baca method dalam file kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/ActivityLogs/Tables/ActivityLogsTable.php#L12)** — lanjutkan hingga penutupan method untuk seluruh cabang kondisi, error handling dan penulisan data.

### Hubungan UI, backend dan verifikasi

1. **PHP Filament** menentukan query, action, validasi dan otorisasi berdasarkan aktor yang masuk.
2. **Table/Form atau Blade** mengikat state, event, dan tampilan, tetapi tidak boleh dipakai sebagai satu-satunya guard keamanan.
3. **Model, service, job dan queue** menyimpan perubahan/menjalankan tugas; status backend dan hasil kerja tidak selalu sinkron dalam satu request.
4. **Pengujian end-to-end** memerlukan data uji, hasil job, serta screenshot yang sesuai. Method yang tersedia tidak otomatis berarti operasi sukses.

### Link kode asli lengkap semua komponen

- **[Kode utama: `webportal/app/Filament/Resources/ActivityLogs/Tables/ActivityLogsTable.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/ActivityLogs/Tables/ActivityLogsTable.php)**
- **[Buka file asli lengkap: `webportal/app/Filament/Resources/ActivityLogs/Pages/ListActivityLogs.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/ActivityLogs/Pages/ListActivityLogs.php)**
- **[Buka file asli lengkap: `webportal/app/Filament/Resources/ActivityLogs/Pages/ViewActivityLog.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/ActivityLogs/Pages/ViewActivityLog.php)**
- **[Buka file asli lengkap: `webportal/app/Filament/Resources/ActivityLogs/Schemas/ActivityLogInfolist.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/ActivityLogs/Schemas/ActivityLogInfolist.php)**

