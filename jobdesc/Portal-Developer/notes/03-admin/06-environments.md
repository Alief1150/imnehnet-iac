# 03 — Admin Environments: Dokumentasi Implementasi IMNEHNET

**PIC:** Septihadi Malik — Portal Developer  
**Source:** `Alief1150/imnehnet-iac` / `main`, audit 23 November 2026  
**Status:** Audit source selesai; bukti screenshot dan pengujian perlu dilengkapi

> Cuplikan berasal dari source asli dan diberi **komentar tambahan**. Potongan baris bukan file lengkap siap tempel. Source GitHub dan deployment server dapat berbeda jika ada patch lokal yang belum dipush.

**Pembaruan terfokus 5 Desember 2026:** runtime inventory dan polling diperbarui pada commit [750b317](https://github.com/Alief1150/imnehnet-iac/commit/750b3174b3b37f09ea7416f2e953d63fb73d4a94). Audit 23 November tetap historis; tidak seluruh fitur diuji ulang.

## 1. Tujuan halaman

Resource Filament untuk inventaris, provisioning/runtime status, filter, dan lifecycle container. Table/Actions dideklarasikan lewat PHP sehingga tidak perlu satu Blade untuk setiap tombol.

## 2. Arsitektur dan fungsi komponen

Filament Resource/Page mendefinisikan data dan action di PHP; Blade (untuk halaman kustom) menampilkan markup dan event UI. Login dan pemeriksaan hak akses tetap harus dilakukan di server. Variabel state Livewire menghubungkan form/filter dengan method backend.

## 3. Penjelasan Fungsi Halaman dan Implementasi Kode

**Bukti tampilan — environments overview**

![Gambar 1 — Environments](../../images/03-admin/06-environments/01-environments-overview.png)

<sub>File: `01-environments-overview.png` · gambaran umum halaman; gambar ditampilkan jika sudah diunggah.</sub>


### 3.1 Resource dan Navigasi Environments

**Bukti tampilan — create lab modal**

![05-create-lab-modal.png](../../images/03-admin/06-environments/05-create-lab-modal.png)

<sub>File: `05-create-lab-modal.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>

**Bukti tampilan — create admin pair**

![06-create-admin-pair.png](../../images/03-admin/06-environments/06-create-admin-pair.png)

<sub>File: `06-create-admin-pair.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>

**Bukti tampilan — create student lab**

![07-create-student-lab.png](../../images/03-admin/06-environments/07-create-student-lab.png)

<sub>File: `07-create-student-lab.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>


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

- **Create Lab untuk Admin dan Student** — `getHeaderActions()` mendeklarasikan modal Create Lab untuk For Admin dan For Student. State `target_type` mengatur field `pair_name` versus `student_id`; opsi mahasiswa datang dari eligibleStudents(), input resource Attacker dan Victim bersifat read-only. <sub>[Source lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/Environments/Pages/ListEnvironments.php)</sub>

Pada halaman **Admin → Environments**, action **Create Lab** didefinisikan di `ListEnvironments::getHeaderActions()` dan menawarkan dua tipe:

| Tipe | Input utama | Backend | Hasil yang diharapkan |
|---|---|---|---|
| **For Admin** | `Pair Name` (format nama tervalidasi) | `AdminEnvironmentPairCreator::create()` | Admin Pair dijadwalkan untuk provisioning |
| **For Student** | `Student Account` | `AdminStudentLabProvisioner::create()` | `LabSession` milik student dibuat dan `ProvisionLabSession` masuk queue |

Form memperlihatkan resource Attacker di LAB-ATK dan Victim di LAB-ENV sebagai informasi read-only. Pilihan mahasiswa dibatasi ke akun **Student aktif** yang belum mempunyai lab atau environment teralokasi. Aksi create tidak berarti container langsung siap; status aktual harus diverifikasi pada worker, session, kedua environment, dan Incus.

Referensi: [ListEnvironments.php](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/Environments/Pages/ListEnvironments.php), [AdminStudentLabProvisioner.php](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/GuidedCtf/AdminStudentLabProvisioner.php).

### 3.2 Tabel Inventaris Container dan Identitas

**Bukti tampilan — environments filters**

![Gambar 2 — Environments](../../images/03-admin/06-environments/02-environments-filters.png)

<sub>File: `02-environments-filters.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>

**Bukti tampilan — environment details**

![Gambar 4 — Environments](../../images/03-admin/06-environments/04-environment-details.png)

<sub>File: `04-environment-details.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>

**Bukti tampilan — admin student pair grouping**

![11-admin-student-pair-grouping.png](../../images/03-admin/06-environments/11-admin-student-pair-grouping.png)

<sub>File: `11-admin-student-pair-grouping.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>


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

**Bukti tampilan — environments status runtime**

![10-environments-status-runtime.png](../../images/03-admin/06-environments/10-environments-status-runtime.png)

<sub>File: `10-environments-status-runtime.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>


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

- **Polling otomatis runtime tabel** — `EnvironmentsTable::configure()` menggunakan 4 detik saat lifecycle in-flight dan 5 detik saat settled. `ListEnvironments::getPollingInterval()` yang terpisah tetap kondisional. Polling bukan bukti sukses operasi.

```php
->poll(fn (): string => self::shouldPoll() ? '4s' : '5s')
```

Runtime dibaca dari database. Collector CLI menangkap record READY/STOPPED sebelum observasi Incus. Jika kedua plane tersedia, status aktual Running/Stopped/Frozen/Unknown diterapkan hanya pada record yang identitas, lifecycle, runtime lama dan timestamp masih cocok. Protected reference dan project non-default dilewati. Tidak mengubah lifecycle, LabSession, objective, ownership atau menjalankan power operation. Optimistic guard mengurangi risiko race tetapi tidak menjamin atomisitas terhadap lifecycle. Pada outage, runtime database terakhir masih dapat terlihat; indikator freshness tabel dan tes race/outage masih diperlukan.

Kolom Provisioning sengaja memformat lifecycle STOPPED sebagai Ready; badge Runtime tetap terpisah. Gunakan filter State mismatch untuk menelaah perbedaan; Ready bukan berarti container pasti Running.

Tabel Environments membedakan **Admin Pair**, **Student Pair**, dan environment independen; urutan tampilannya memprioritaskan Admin Pair, lalu Student yang masih provisioning, kemudian record lain berdasarkan waktu. Status lifecycle dan status runtime merupakan dua kolom yang berbeda.

Pada Student Pair, action **Start/Stop** dimaksudkan bekerja pada **kedua container Attacker dan Victim** dari satu sesi, dengan pemeriksaan kepemilikan dan keanggotaan pasangan. Pembaruan source repository pada 29 November sudah mengizinkan status `COMPLETED` untuk operasi power. Verifikasi sinkronisasi `LabSession` dan `LabEnvironment` setelah operasi tetap menjadi bagian pengujian runtime.

Referensi: [EnvironmentsTable.php](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php), [EnvironmentActions.php](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Resources/Environments/Tables/EnvironmentActions.php).

### 3.4 Aksi Start, Stop, Reset, Refresh dan Delete

**Bukti tampilan — environments actions**

![Gambar 3 — Environments](../../images/03-admin/06-environments/03-environments-actions.png)

<sub>File: `03-environments-actions.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>

**Bukti tampilan — admin reset confirmation**

![09-admin-reset-confirmation.png](../../images/03-admin/06-environments/09-admin-reset-confirmation.png)

<sub>File: `09-admin-reset-confirmation.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>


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

Reset Student Pair dipilih melalui record **Attacker** dan diarahkan ke `ResetLabSession` milik Student terkait. Berdasarkan source job, operasi ini menginisialisasi ulang evidence Attacker, menerapkan ulang skenario Victim, dan mengatur progres objective ke awal. **Ini bukan full rebuild/factory reset kedua container.** Reset memerlukan kondisi runtime dan firewall yang siap; jangan menyatakan operasi berhasil hanya karena job berstatus DONE tanpa memeriksa hasil sesi dan skenario.

Pada server IAAS-MGMT, operator melaporkan pengujian Session #125 / Student #67 pada 29 November: `READY`, progres `0/6`, kedua container `RUNNING`, job Reset #912 `DONE` (~15 detik). Bukti tersebut khusus satu sesi, bukan pengujian seluruh Student Pair. Patch lokal notifikasi reset Admin telah dipasang dan berhasil dikompilasi Blade, tetapi **belum tersinkron ke source GitHub main** pada saat addendum ini disusun. Jangan mengutip baris kode patch lokal sebagai bagian dari repository.

### 3.5 Kontrol Start untuk Container atau Pair

**Bukti tampilan — student pair runtime actions**

![08-student-pair-runtime-actions.png](../../images/03-admin/06-environments/08-student-pair-runtime-actions.png)

<sub>File: `08-student-pair-runtime-actions.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>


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

**Bukti tampilan — delete pair confirmation**

![12-delete-pair-confirmation.png](../../images/03-admin/06-environments/12-delete-pair-confirmation.png)

<sub>File: `12-delete-pair-confirmation.png` · komponen UI yang dibahas; gambar ditampilkan jika sudah diunggah.</sub>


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

### Pemulihan dan validasi runtime — 5 Desember 2026

| Pemeriksaan | Hasil aktual operator | Status |
|---|---|---|
| Recovery student pair | 14/14 victim dihentikan normal; tidak ada Reset/Delete | PASS |
| Autostart existing target | 28/28 nilai false diverifikasi | PASS |
| DB runtime vs Incus | 34/34 cocok, 0 mismatch | PASS |
| Koleksi 2 plane | 35 instance, 6 Running/29 Stopped sekitar 01:26 WIB | PASS |
| Deteksi perubahan berikutnya | Pair sebelumnya stopped menjadi Running dan DB cocok | PASS observasi, bukan tes klik tombol |
| Start/Stop/Reset/Delete melalui UI, reboot, outage | Bukti skenario baru belum lengkap | BELUM DIUJI |

Satu container audit di LAB-ATK tidak mempunyai record Environments; inventory fisik 35 dan record managed 34. Tidak dihapus. [Handoff runtime 5 Desember 2026](../../../../docs/chat-archive/2026-12-05-runtime-inventory-handoff.md).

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

**Interpretasi hasil:** PASS menunjukkan keberhasilan pemeriksaan implementasi sebagaimana tercantum pada tabel. Pengujian penggunaan aplikasi oleh tim juga menjadi bagian evaluasi fitur.

### Bukti dan Pembahasan

**Rekap Admin Panel V2:** 10 modul **PASS**, 146 pemeriksaan **PASS**, 0 FAIL; angka 146 adalah akumulasi seluruh Admin, bukan jumlah khusus modul ini. Waktu output terminal **05:04:41** (waktu server). Bukti terstruktur: **[Transkrip ringkas pengujian IAAS-MGMT](../evidence/2026-11-23-iaas-mgmt-verification.md)**. File bukti mengutip keluaran hasil terminal yang diberikan operator, termasuk route, method, dan binding yang terdeteksi. Tautan source PHP/Blade terdapat pada bagian implementasi dan referensi dokumen ini.

**Analisis:** seluruh baris yang diuji memenuhi kriteria berupa ketersediaan route, file/class, dan keterhubungan UI–handler sebagaimana cakupan script. Tidak ditemukan kegagalan di dalam pemeriksaan tersebut.

### Evaluasi Penggunaan

Selain pemeriksaan kode, webportal juga telah digunakan dan diuji melalui antarmuka oleh tim pengembang, sebagaimana disampaikan operator. Hasil audit otomatis tercantum pada tabel di atas; bukti penggunaan aplikasi dilengkapi melalui screenshot dan catatan pengujian fitur terkait.


## 7. Kesimpulan

Source Environments telah diaudit dan dapat ditelusuri melalui 6 tautan langsung. Verifikasi implementasi pada server IAAS-MGMT telah PASS; penggunaan webportal dan screenshot melengkapi evaluasi fitur.


---
