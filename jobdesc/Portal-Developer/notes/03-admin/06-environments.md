# 03 — Admin Environments: Dokumentasi Implementasi IMNEHNET

**PIC:** Septihadi Malik — Portal Developer  
**Source:** `Alief1150/imnehnet-iac` / `main`, audit 23 November 2026  
**Status:** Audit source selesai; bukti screenshot dan pengujian perlu dilengkapi

> Cuplikan berasal dari source asli dan diberi **komentar tambahan**. Potongan baris bukan file lengkap siap tempel. Source GitHub dan deployment server dapat berbeda jika ada patch lokal yang belum dipush.

## 1. Tujuan halaman

Resource Filament untuk inventaris, provisioning/runtime status, filter, dan lifecycle container. Table/Actions dideklarasikan lewat PHP sehingga tidak perlu satu Blade untuk setiap tombol.

## 2. Arsitektur dan fungsi komponen

Filament Resource/Page mendefinisikan data dan action di PHP; Blade (untuk halaman kustom) menampilkan markup dan event UI. Login dan pemeriksaan hak akses tetap harus dilakukan di server. Variabel state Livewire menghubungkan form/filter dengan method backend.

## 3. Penjelasan Fungsi Halaman dan Implementasi Kode

### 3.1 Resource dan Navigasi Environments

<sub>Implementasi: `EnvironmentResource.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/Environments/EnvironmentResource.php#L24-L36)</sub>

```php
// Penjelasan: Resource terhubung dengan model LabEnvironment.
{
    protected static ?string $model = LabEnvironment::class;

    protected static ?string $recordTitleAttribute = 'container_name';

    protected static ?string $label = 'Environment';

    protected static ?string $pluralLabel = 'Environments';

    protected static string|\UnitEnum|null $navigationGroup = 'LAB MANAGEMENT';

    protected static ?int $navigationSort = 10;

```

<sub>Kode asli:</sub> [EnvironmentResource.php, baris 24–36](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/Environments/EnvironmentResource.php#L24-L36).

**Fungsi:** Resource terhubung dengan model LabEnvironment. Deklarasi di PHP digunakan Filament/Livewire untuk data dan tindakan. Perhatikan validasi, callback, serta nilai status dari model/service saat menguji.

### 3.2 Tabel Inventaris Container dan Identitas

<sub>Implementasi: `EnvironmentsTable.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php#L36-L48)</sub>

```php
// Penjelasan: Filament menyusun kolom nama container.
            ->columns([
                TextColumn::make('container_name')
                    // IMNEHNET_PAIR_BORDER_V3
                    ->formatStateUsing(function ($state): \Illuminate\Support\HtmlString {
                        $css = <<<'CSS'
tr.imnehnet-pair-admin-attacker > td,
tr.imnehnet-pair-admin-victim > td {
    background-color: rgba(20,184,166,.035);
}
tr.imnehnet-pair-student-attacker > td,
tr.imnehnet-pair-student-victim > td {
    background-color: rgba(96,165,250,.035);
}
```

<sub>Kode asli:</sub> [EnvironmentsTable.php, baris 36–48](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php#L36-L48).

**Fungsi:** Filament menyusun kolom nama container. Deklarasi di PHP digunakan Filament/Livewire untuk data dan tindakan. Perhatikan validasi, callback, serta nilai status dari model/service saat menguji.

### 3.3 Kolom Lifecycle Status dan Runtime

<sub>Implementasi: `EnvironmentsTable.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php#L205-L217)</sub>

```php
// Penjelasan: Runtime dibedakan dari provisioning status agar status tidak rancu.

                TextColumn::make('runtime_status')
                    ->label('Runtime')
                    ->badge()
                    ->formatStateUsing(fn (RuntimeStatus $state): string => $state->label())
                    ->color(fn (RuntimeStatus $state): string => $state->color())
                    ->icon(fn (RuntimeStatus $state): ?Htmlable => $state->icon())
                    ->extraAttributes(fn (LabEnvironment $record): array => $record->hasStateMismatch()
                        ? ['title' => 'State mismatch: the record and the container disagree']
                        : []),

                TextColumn::make('tofu_workspace')
                    ->label('Workspace')
```

<sub>Kode asli:</sub> [EnvironmentsTable.php, baris 205–217](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php#L205-L217).

**Fungsi:** Runtime dibedakan dari provisioning status agar status tidak rancu. Deklarasi di PHP digunakan Filament/Livewire untuk data dan tindakan. Perhatikan validasi, callback, serta nilai status dari model/service saat menguji.

### 3.4 Aksi Start, Stop, Reset, Refresh dan Delete

<sub>Implementasi: `EnvironmentActions.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/Environments/Tables/EnvironmentActions.php#L37-L49)</sub>

```php
// Penjelasan: Daftar aksi lifecycle dideklarasikan terpusat.
     */
    public static function all(): array
    {
        return [
            self::start(),
            self::stop(),
            self::reset(),
            self::refresh(),

            // IMNEHNET_ADMIN_DELETE_PAIR_V8
            self::delete(),
        ];
    }
```

<sub>Kode asli:</sub> [EnvironmentActions.php, baris 37–49](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/Environments/Tables/EnvironmentActions.php#L37-L49).

**Fungsi:** Daftar aksi lifecycle dideklarasikan terpusat. Deklarasi di PHP digunakan Filament/Livewire untuk data dan tindakan. Perhatikan validasi, callback, serta nilai status dari model/service saat menguji.

### 3.5 Kontrol Start untuk Container atau Pair

<sub>Implementasi: `EnvironmentActions.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/Environments/Tables/EnvironmentActions.php#L409-L421)</sub>

```php
// Penjelasan: Tombol Start terikat pada callback dan pemeriksaan yang sesuai.

    private static function start(): Action
    {
        return Action::make('start')
            ->iconButton()
            ->label('Start')
            ->icon(Lucide::icon('play'))
            ->color('success')
            ->tooltip('Converge the container onto running')
            ->visible(fn (LabEnvironment $record): bool => self::pairRuntimeVisible($record, 'start'))
            ->action(fn (LabEnvironment $record) => self::pairRuntimeAction($record, 'start'));
    }

```

<sub>Kode asli:</sub> [EnvironmentActions.php, baris 409–421](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/Environments/Tables/EnvironmentActions.php#L409-L421).

**Fungsi:** Tombol Start terikat pada callback dan pemeriksaan yang sesuai. Deklarasi di PHP digunakan Filament/Livewire untuk data dan tindakan. Perhatikan validasi, callback, serta nilai status dari model/service saat menguji.

### 3.6 Konfirmasi dan Guard Penghapusan Environment

<sub>Implementasi: `EnvironmentActions.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/Environments/Tables/EnvironmentActions.php#L649-L661)</sub>

```php
// Penjelasan: Aksi Delete diproses backend dan memiliki guard sesuai record.
    // Exactly one Delete action for independent and managed environments.
    private static function delete(): Action
    {
        $linkedLab = static function (LabEnvironment $record): ?\App\Models\LabSession {
            return \App\Models\LabSession::query()
                ->where(function ($query) use ($record): void {
                    $query
                        ->where('attacker_environment_id', $record->getKey())
                        ->orWhere('victim_environment_id', $record->getKey());
                })
                ->latest('id')
                ->first();
        };
```

<sub>Kode asli:</sub> [EnvironmentActions.php, baris 649–661](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/Environments/Tables/EnvironmentActions.php#L649-L661).

**Fungsi:** Aksi Delete diproses backend dan memiliki guard sesuai record. Deklarasi di PHP digunakan Filament/Livewire untuk data dan tindakan. Perhatikan validasi, callback, serta nilai status dari model/service saat menguji.

## 4. Logika tombol, filter, dan data

- **Sumber data:** diambil dari model dan service melalui PHP; HTML/Blade hanya menerima hasil untuk ditampilkan.
- **Tombol/aksi:** konfigurasi Filament `Action::make(...)` atau direktif Livewire memanggil callback/method, termasuk pemeriksaan izin dan kondisi record.
- **Filter/state:** input atau select mengganti nilai state yang diproses pada query/method backend.
- **Hasil:** keberhasilan proses harus diperiksa pada status dan catatan sebenarnya; bukan hanya perubahan warna badge.

## 5. Screenshot dokumentasi

Upload ke `jobdesc/Portal-Developer/images/03-admin/06-environments/`. Nama file di bawah harus sama persis:

![Gambar 1 — Environments](../../images/03-admin/06-environments/01-environments-overview.png)

*Gambar 1. Environments — environments overview.*

![Gambar 2 — Environments](../../images/03-admin/06-environments/02-environments-filters.png)

*Gambar 2. Environments — environments filters.*

![Gambar 3 — Environments](../../images/03-admin/06-environments/03-environments-actions.png)

*Gambar 3. Environments — environments actions.*

![Gambar 4 — Environments](../../images/03-admin/06-environments/04-environment-details.png)

*Gambar 4. Environments — environment details.*

## 6. Pengujian dan evaluasi

### Tujuan dan Lingkungan Pengujian

Memastikan implementasi modul dapat ditelusuri dari route Laravel/Filament ke class PHP, tampilan Blade, serta metode/aksi backend yang digunakan. Pengujian berlangsung di **IAAS-MGMT** pada **23 November 2026** menggunakan aplikasi `/home/iaas/projects/webportal-iaas`. Metode berupa skrip **read-only** yang melakukan bootstrap Laravel, inspeksi method/source, dan membaca database bila relevan.

### Tabel Hasil Pengujian

| ID | Skenario pemeriksaan | Kriteria keberhasilan | Hasil aktual dari terminal | Status |
|---|---|---|---|---|
| AD-EN-01 | Resource Environments | GET `/admin/environments` dan class Resource tersedia | Route `filament.admin.resources.environments.index` terdaftar | PASS |
| AD-EN-02 | Tabel dan form | Method table/form/infolist/getPages tersedia | Method resource terdeteksi | PASS |
| AD-EN-03 | Source action Filament | Tabel resource menyediakan konfigurasi aksi | `EnvironmentsTable::configure()` ditemukan | PASS |
| AD-EN-04 | Start/Stop environment | Deklarasi aksi start/stop tersedia | `startAdminPairV2` dan `stopAdminPairV2` tercatat di output | PASS |
| AD-EN-05 | Reset/Delete dan terminal | Deklarasi aksi terkait tersedia | `resetAdminPair`, `deleteAdminPair`, `adminStandalonePairTerminal` ditemukan | PASS |

**Interpretasi status:** **PASS** berarti pemeriksaan implementasi yang tercantum benar-benar lolos pada terminal. Ini **bukan** hasil klik dan eksekusi operasi produksi.

### Bukti dan Pembahasan

**Rekap Admin Panel V2:** 10 modul **PASS**, 146 pemeriksaan **PASS**, 0 FAIL; angka 146 adalah akumulasi seluruh Admin, bukan jumlah khusus modul ini. Waktu output terminal **05:04:41** (waktu server). Bukti terstruktur: **[Transkrip ringkas pengujian IAAS-MGMT](../evidence/2026-11-23-iaas-mgmt-verification.md)**. File bukti mengutip keluaran hasil terminal yang diberikan operator, termasuk route, method, dan binding yang terdeteksi. Tautan source PHP/Blade terdapat pada bagian implementasi dan referensi dokumen ini.

**Analisis:** seluruh baris yang diuji memenuhi kriteria berupa ketersediaan route, file/class, dan keterhubungan UI–handler sebagaimana cakupan script. Tidak ditemukan kegagalan di dalam pemeriksaan tersebut.

### Batasan dan Tindak Lanjut

Pengujian ini **tidak** menekan tombol pada browser, menjalankan perubahan data, membuka sesi terminal, mengubah environment, atau memvalidasi seluruh output service secara end-to-end. Karena itu, aksi nyata tersebut tidak diklaim PASS. Bukti screenshot terminal lengkap yang disensor dapat dilampirkan saat penyusunan laporan akhir.


## 7. Kesimpulan

Source Environments telah diaudit dan dapat ditelusuri melalui 6 tautan langsung. Verifikasi implementasi pada server IAAS-MGMT telah PASS; pengujian runtime interaktif dan screenshot tetap dipisahkan.


---

## 8. Pembaruan fitur — 30 November 2026

Bagian ini memperbarui dokumentasi audit 23 November tanpa mengubah bukti pengujian historis.

### 8.1 Create Lab untuk Admin dan Student

Pada halaman **Admin → Environments**, action **Create Lab** didefinisikan di `ListEnvironments::getHeaderActions()` dan menawarkan dua tipe:

| Tipe | Input utama | Backend | Hasil yang diharapkan |
|---|---|---|---|
| **For Admin** | `Pair Name` (format nama tervalidasi) | `AdminEnvironmentPairCreator::create()` | Admin Pair dijadwalkan untuk provisioning |
| **For Student** | `Student Account` | `AdminStudentLabProvisioner::create()` | `LabSession` milik student dibuat dan `ProvisionLabSession` masuk queue |

Form memperlihatkan resource Attacker di LAB-ATK dan Victim di LAB-ENV sebagai informasi read-only. Pilihan mahasiswa dibatasi ke akun **Student aktif** yang belum mempunyai lab atau environment teralokasi. Aksi create tidak berarti container langsung siap; status aktual harus diverifikasi pada worker, session, kedua environment, dan Incus.

Referensi: [ListEnvironments.php](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/Environments/Pages/ListEnvironments.php), [AdminStudentLabProvisioner.php](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/GuidedCtf/AdminStudentLabProvisioner.php).

### 8.2 Urutan tabel dan operasi Student Pair

Tabel Environments membedakan **Admin Pair**, **Student Pair**, dan environment independen; urutan tampilannya memprioritaskan Admin Pair, lalu Student yang masih provisioning, kemudian record lain berdasarkan waktu. Status lifecycle dan status runtime merupakan dua kolom yang berbeda.

Pada Student Pair, action **Start/Stop** dimaksudkan bekerja pada **kedua container Attacker dan Victim** dari satu sesi, dengan pemeriksaan kepemilikan dan keanggotaan pasangan. Pembaruan source repository pada 29 November sudah mengizinkan status `COMPLETED` untuk operasi power. Verifikasi sinkronisasi `LabSession` dan `LabEnvironment` setelah operasi tetap menjadi bagian pengujian runtime.

Referensi: [EnvironmentsTable.php](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php), [EnvironmentActions.php](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/Environments/Tables/EnvironmentActions.php).

### 8.3 Reset dari Admin: perilaku sebenarnya

Reset Student Pair dipilih melalui record **Attacker** dan diarahkan ke `ResetLabSession` milik Student terkait. Berdasarkan source job, operasi ini menginisialisasi ulang evidence Attacker, menerapkan ulang skenario Victim, dan mengatur progres objective ke awal. **Ini bukan full rebuild/factory reset kedua container.** Reset memerlukan kondisi runtime dan firewall yang siap; jangan menyatakan operasi berhasil hanya karena job berstatus DONE tanpa memeriksa hasil sesi dan skenario.

Pada server IAAS-MGMT, operator melaporkan pengujian Session #125 / Student #67 pada 29 November: `READY`, progres `0/6`, kedua container `RUNNING`, job Reset #912 `DONE` (~15 detik). Bukti tersebut khusus satu sesi, bukan pengujian seluruh Student Pair. Patch lokal notifikasi reset Admin telah dipasang dan berhasil dikompilasi Blade, tetapi **belum tersinkron ke source GitHub main** pada saat addendum ini disusun. Jangan mengutip baris kode patch lokal sebagai bagian dari repository.

### 8.4 Screenshot tambahan untuk versi baru

Simpan screenshot baru di folder yang sama, tanpa mengganti keempat tautan gambar lama:

- `05-create-lab-modal.png` — modal pilihan **For Admin / For Student**
- `06-create-admin-pair.png` — form Admin Pair dengan Pair Name
- `07-create-student-lab.png` — pilihan Student aktif dan spesifikasi Attacker/Victim
- `08-student-pair-runtime-actions.png` — baris pair dan aksi Start/Stop/Reset
- `09-admin-reset-confirmation.png` — konfirmasi Reset Student Pair dan penjelasan pemulihan skenario

Setiap gambar harus berasal dari tampilan nyata; sensor email mahasiswa, alamat sensitif, token, IP internal jika diperlukan, serta informasi pribadi.


---

## Audit kelengkapan UI dan sumber kode — 30 November 2026

> Addendum ini melengkapi screenshot dan pemetaan komponen terhadap source GitHub `main`. Dokumen audit 23 November di atas dipertahankan sebagai bukti historis. Screenshot baru adalah **rencana bukti**, bukan bukti yang sudah diunggah. UI produksi dapat berbeda apabila server memiliki patch lokal yang belum dipush.

### Pemetaan fitur dan implementasi

Create Lab: Admin Pair via AdminEnvironmentPairCreator, Student via AdminStudentLabProvisioner dan ProvisionLabSession. Source lifecycle Start/Stop/Refresh/Reset/Delete ada pada EnvironmentActions; status desired dan runtime perlu diperiksa terpisah. Reset Student Pair di repo memulihkan evidence/skenario, BUKAN full rebuild. Patch sinkronisasi serta banner reset yang terpasang di server belum semuanya tercommit ke main.

**Source terkait:**

- [`app/Filament/Resources/Environments/Pages/ListEnvironments.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/Environments/Pages/ListEnvironments.php)
- [`app/Filament/Resources/Environments/Tables/EnvironmentsTable.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php)
- [`app/Filament/Resources/Environments/Tables/EnvironmentActions.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/Environments/Tables/EnvironmentActions.php)
- [`app/Services/AdminEnvironmentPairCreator.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/AdminEnvironmentPairCreator.php)
- [`app/Services/GuidedCtf/AdminStudentLabProvisioner.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/GuidedCtf/AdminStudentLabProvisioner.php)
- [`app/Jobs/ResetLabSession.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Jobs/ResetLabSession.php)

### Checklist screenshot lengkap

Simpan pada `jobdesc/Portal-Developer/images/03-admin/06-environments/`. Nama di bawah sudah dibuat sebagai tautan gambar agar otomatis termuat jika berkas diunggah pada path yang tepat.

**1. Tabel environment dan pembeda pasangan** — `01-environments-overview.png`

![ Tabel environment dan pembeda pasangan ](../../images/03-admin/06-environments/01-environments-overview.png)

**2. Filter dan pencarian** — `02-environments-filters.png`

![ Filter dan pencarian ](../../images/03-admin/06-environments/02-environments-filters.png)

**3. Lifecycle action** — `03-environments-actions.png`

![ Lifecycle action ](../../images/03-admin/06-environments/03-environments-actions.png)

**4. Environment detail/infolist** — `04-environment-details.png`

![ Environment detail/infolist ](../../images/03-admin/06-environments/04-environment-details.png)

**5. Create Lab: For Admin / For Student** — `05-create-lab-modal.png`

![ Create Lab: For Admin / For Student ](../../images/03-admin/06-environments/05-create-lab-modal.png)

**6. Form Pair Name Admin** — `06-create-admin-pair.png`

![ Form Pair Name Admin ](../../images/03-admin/06-environments/06-create-admin-pair.png)

**7. Pemilihan akun Student** — `07-create-student-lab.png`

![ Pemilihan akun Student ](../../images/03-admin/06-environments/07-create-student-lab.png)

**8. Operasi Start/Stop/Reset pair** — `08-student-pair-runtime-actions.png`

![ Operasi Start/Stop/Reset pair ](../../images/03-admin/06-environments/08-student-pair-runtime-actions.png)

**9. Konfirmasi reset skenario CTF** — `09-admin-reset-confirmation.png`

![ Konfirmasi reset skenario CTF ](../../images/03-admin/06-environments/09-admin-reset-confirmation.png)

**10. Status lifecycle vs runtime** — `10-environments-status-runtime.png`

![ Status lifecycle vs runtime ](../../images/03-admin/06-environments/10-environments-status-runtime.png)

**11. Pengelompokan Admin Pair dan Student Pair** — `11-admin-student-pair-grouping.png`

![ Pengelompokan Admin Pair dan Student Pair ](../../images/03-admin/06-environments/11-admin-student-pair-grouping.png)

**12. Konfirmasi delete pair bila tersedia** — `12-delete-pair-confirmation.png`

![ Konfirmasi delete pair bila tersedia ](../../images/03-admin/06-environments/12-delete-pair-confirmation.png)

**Batasan:** Screenshot wajib berasal dari UI asli yang sesuai, bukan rekayasa; sensor data sensitif. Ketersediaan handler/source tidak otomatis membuktikan eksekusi end-to-end.


---

## Lampiran teknis: pembacaan kode PHP asli dan hubungan UI (30 November 2026)

Cuplikan berasal dari sumber `main`, menunjukkan awal method dan dipakai untuk menjelaskan variabel serta dependency. **Bukan pengganti file lengkap**: tautan ke source asli ditempatkan setelah setiap cuplikan. Status server yang hanya dipatch lokal belum otomatis ada pada GitHub.

### 1. Create Lab untuk Admin dan Student

<sub>Method PHP: `getHeaderActions()` · [Buka kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/Environments/Pages/ListEnvironments.php)</sub>

`getHeaderActions()` mendeklarasikan modal Create Lab untuk For Admin dan For Student. State `target_type` mengatur field `pair_name` versus `student_id`; opsi mahasiswa datang dari eligibleStudents(), input resource Attacker dan Victim bersifat read-only.

```php

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createLab')
                ->label('Create Lab')
                ->icon(Lucide::icon('plus'))
                ->color('primary')
                ->modalHeading('Create Lab')
                ->modalDescription(
                    'Create an Admin Pair or assign a Guided CTF lab '
                    .'to an eligible Student.'
                )
```

**[Baca method dalam file kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/Environments/Pages/ListEnvironments.php#L30)** — lanjutkan hingga penutupan method untuk seluruh cabang kondisi, error handling dan penulisan data.

### 2. Polling Otomatis Selama Provisioning dan Lifecycle

<sub>Method PHP: `getPollingInterval()` · [Buka kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/Environments/Pages/ListEnvironments.php)</sub>

`getPollingInterval()` mengaktifkan polling saat environment masih Provisioning, Configuring, Resetting atau Deleting; polling bukan sinyal bahwa operasi benar-benar berhasil.

```php
     */
    protected function getPollingInterval(): ?string
    {
        // Read the flag from the query string the table already sends, so the
        // page does not need its own query.
        $busy = LabEnvironment::query()
            ->whereIn('status', [
                EnvironmentStatus::Provisioning->value,
                EnvironmentStatus::Configuring->value,
                EnvironmentStatus::Resetting->value,
                EnvironmentStatus::Deleting->value,
            ])
            ->exists();
```

**[Baca method dalam file kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/Environments/Pages/ListEnvironments.php#L215)** — lanjutkan hingga penutupan method untuk seluruh cabang kondisi, error handling dan penulisan data.

### Hubungan UI, backend dan verifikasi

1. **PHP Filament** menentukan query, action, validasi dan otorisasi berdasarkan aktor yang masuk.
2. **Table/Form atau Blade** mengikat state, event, dan tampilan, tetapi tidak boleh dipakai sebagai satu-satunya guard keamanan.
3. **Model, service, job dan queue** menyimpan perubahan/menjalankan tugas; status backend dan hasil kerja tidak selalu sinkron dalam satu request.
4. **Pengujian end-to-end** memerlukan data uji, hasil job, serta screenshot yang sesuai. Method yang tersedia tidak otomatis berarti operasi sukses.

### Link kode asli lengkap semua komponen

- **[Kode utama: `webportal/app/Filament/Resources/Environments/Pages/ListEnvironments.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/Environments/Pages/ListEnvironments.php)**
- **[Buka file asli lengkap: `webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php)**
- **[Buka file asli lengkap: `webportal/app/Filament/Resources/Environments/Tables/EnvironmentActions.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/Environments/Tables/EnvironmentActions.php)**
- **[Buka file asli lengkap: `webportal/app/Services/AdminEnvironmentPairCreator.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/AdminEnvironmentPairCreator.php)**
- **[Buka file asli lengkap: `webportal/app/Services/GuidedCtf/AdminStudentLabProvisioner.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/GuidedCtf/AdminStudentLabProvisioner.php)**
- **[Buka file asli lengkap: `webportal/app/Jobs/ResetLabSession.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Jobs/ResetLabSession.php)**

