# 03.06 — Admin Environments

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot e6f327d](https://github.com/Alief1150/imnehnet-iac/commit/e6f327d9926a576282cdadd3ac0b51d0cdd7b011)  
**Rute:** `/admin/environments`

## 1. Fungsi dan alur

Environments adalah inventaris dan control surface lifecycle container. Resource Filament mendelegasikan konfigurasi tabel, form, dan aksi ke class khusus. OpenTofu mengelola resource serta desired power, Ansible mengonfigurasi guest, Incus menjalankan container; queue backend menangani pekerjaan panjang. Status lifecycle, sesi dan observed runtime tidak boleh disamakan.

## 2. Implementasi per komponen UI

Cuplikan kode merujuk pada source aplikasi; screenshot mengikuti urutan komponen yang dibahas.

### 2.1 Overview dan pengelompokan

![Tabel inventory, identitas container dan Create Lab.](../../images/03-admin/06-environments/01-environments-overview.png)

*Bukti: `01-environments-overview.png` — Tabel inventory, identitas container dan Create Lab.*

![Pengelompokan Admin Pair dan Student Pair.](../../images/03-admin/06-environments/11-admin-student-pair-grouping.png)

*Bukti: `11-admin-student-pair-grouping.png` — Pengelompokan Admin Pair dan Student Pair.*

EnvironmentResource menghubungkan resource dengan tabel dan infolist. Row menampilkan container_name, user_identity, IP, image, limit CPU/RAM, lifecycle/runtime dan workspace. Pair identity berasal dari relasi record; Admin Pair dan Student Pair memiliki handler berbeda. Satu row tidak berarti satu sesi.

**Cuplikan source** — [EnvironmentResource.php · 37–40](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Environments/EnvironmentResource.php#L37-L40)

```php
public static function table(Table $table): Table
{
    return EnvironmentsTable::configure($table);
}
```

**Source pendukung:** [EnvironmentsTable.php · 37-169](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php#L37-L169) · [EnvironmentResource.php · 85-99](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Environments/EnvironmentResource.php#L85-L99) · [LabEnvironment.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Models/LabEnvironment.php) · [AdminEnvironmentPair.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Models/AdminEnvironmentPair.php).

### 2.2 Create Lab: jenis dan input

![Dialog pemilihan Lab Type.](../../images/03-admin/06-environments/05-create-lab-modal.png)

*Bukti: `05-create-lab-modal.png` — Dialog pemilihan Lab Type.*

![For Admin: Pair Name dan konfigurasi resource.](../../images/03-admin/06-environments/06-create-admin-pair.png)

*Bukti: `06-create-admin-pair.png` — For Admin: Pair Name dan konfigurasi resource.*

![For Student: Student Account dan konfigurasi resource.](../../images/03-admin/06-environments/07-create-student-lab.png)

*Bukti: `07-create-student-lab.png` — For Student: Student Account dan konfigurasi resource.*

Select target_type live membuat form berubah sesuai tipe. Pair Name tampil dan required hanya untuk admin, regex membatasi identitas; student_id mengambil eligibleStudents dari provisioner, bukan seluruh akun. Resource attacker/victim ditampilkan disabled dan dehydrated(false), sehingga tidak dianggap nilai konfigurasi dari browser. Create Lab memvalidasi admin dan memilih creator/provisioner sesuai tipe; provisioning tetap asynchronous.

**Cuplikan source** — [ListEnvironments.php · 46–55](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Environments/Pages/ListEnvironments.php#L46-L55)

```php
Select::make('target_type')
    ->label('Lab Type')
    ->options([
        'admin' => 'For Admin',
        'student' => 'For Student',
    ])
    ->default('admin')
    ->required()
    ->native(false)
    ->live(),
```

**Cuplikan source** — [ListEnvironments.php · 57–66](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Environments/Pages/ListEnvironments.php#L57-L66)

```php
TextInput::make('pair_name')
    ->label('Pair Name')
    ->placeholder('admin-001')
    ->required(fn (Get $get): bool =>
        $get('target_type') === 'admin'
    )
    ->regex('/^[a-z][a-z0-9-]{2,38}$/')
    ->visible(fn (Get $get): bool =>
        $get('target_type') === 'admin'
    ),
```

**Source pendukung:** [ListEnvironments.php · 68-190](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Environments/Pages/ListEnvironments.php#L68-L190) · [AdminEnvironmentPairCreator.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/AdminEnvironmentPairCreator.php) · [AdminStudentLabProvisioner.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/GuidedCtf/AdminStudentLabProvisioner.php).

### 2.3 Filter dan detail

![Filter provisioning/runtime dan state mismatch.](../../images/03-admin/06-environments/02-environments-filters.png)

*Bukti: `02-environments-filters.png` — Filter provisioning/runtime dan state mismatch.*

![Detail identity, CPU/RAM, image, IP, remote, project, workspace.](../../images/03-admin/06-environments/04-environment-details.png)

*Bukti: `04-environment-details.png` — Detail identity, CPU/RAM, image, IP, remote, project, workspace.*

Filter lifecycle dan runtime menggunakan field berbeda; mismatch menyeleksi record dengan kondisi tidak sejalan. Infolist menampilkan state dari LabEnvironment, termasuk workspace/remote/project untuk penelusuran provider. Detail tidak mengarang alamat jika belum diketahui.


**Cuplikan source** — [EnvironmentsTable.php · 311–331](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php#L311-L331)

```php
SelectFilter::make('status')
    ->label('Provisioning status')
    ->options(collect(EnvironmentStatus::cases())
        ->mapWithKeys(fn (EnvironmentStatus $case): array => [$case->value => $case->label()])
        ->all()),
SelectFilter::make('runtime_status')
    ->label('Runtime status')
    ->options(collect(RuntimeStatus::cases())
        ->mapWithKeys(fn (RuntimeStatus $case): array => [$case->value => $case->label()])
        ->all()),
Filter::make('mismatch')
    ->label('State mismatch only')
    ->query(fn (Builder $query): Builder => $query
        ->where(function (Builder $query): void {
            $query
                ->where(fn (Builder $q): Builder => $q
                    ->where('status', EnvironmentStatus::Ready->value)
                    ->where('runtime_status', '!=', RuntimeStatus::Running->value))
                ->orWhere(fn (Builder $q): Builder => $q
                    ->where('status', EnvironmentStatus::Stopped->value)
                    ->where('runtime_status', RuntimeStatus::Running->value));
```

**Source pendukung:** [EnvironmentsTable.php · 311-333](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php#L311-L333) · [EnvironmentInfolist.php · 14-89](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Environments/Schemas/EnvironmentInfolist.php#L14-L89) · [EnvironmentResource.php · 42-45](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Environments/EnvironmentResource.php#L42-L45).

### 2.4 Provisioning, Runtime dan polling

![Badge Provisioning dan Runtime pada tabel.](../../images/03-admin/06-environments/10-environments-status-runtime.png)

*Bukti: `10-environments-status-runtime.png` — Badge Provisioning dan Runtime pada tabel.*

Lifecycle STOPPED dirender sebagai Ready karena resource telah diprovisioning; runtime tetap Stopped. hasStateMismatch menambah tooltip perbedaan. Poll 4 detik saat in-flight dan 5 detik saat settled. Collector membaca Incus dua plane melalui CLI, menghitung status dan merekonsiliasi runtime DB pada record READY/STOPPED dengan identity dan optimistic guard; tidak mengubah status lifecycle, LabSession atau objective. Saat outage, DB bisa menyimpan observasi lama. Guard mengurangi race, bukan jaminan atomik.

**Cuplikan source** — [EnvironmentsTable.php · 201–209](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php#L201-L209)

```php
TextColumn::make('status')
    ->label('Provisioning')
    ->badge()
    ->formatStateUsing(
        fn (EnvironmentStatus $state): string =>
            $state === EnvironmentStatus::Stopped
                ? EnvironmentStatus::Ready->label()
                : $state->label()
    )
```

**Cuplikan source** — [EnvironmentsTable.php · 229–237](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php#L229-L237)

```php
TextColumn::make('runtime_status')
    ->label('Runtime')
    ->badge()
    ->formatStateUsing(fn (RuntimeStatus $state): string => $state->label())
    ->color(fn (RuntimeStatus $state): string => $state->color())
    ->icon(fn (RuntimeStatus $state): ?Htmlable => $state->icon())
    ->extraAttributes(fn (LabEnvironment $record): array => $record->hasStateMismatch()
        ? ['title' => 'State mismatch: the record and the container disagree']
        : []),
```

**Cuplikan source** — [EnvironmentsTable.php · 731](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php#L731)

```php
->poll(fn (): string => self::shouldPoll() ? '4s' : '5s')
```

**Source pendukung:** [IncusInventoryMonitoringService.php · 53-182](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/IncusInventoryMonitoringService.php#L53-L182) · [EnvironmentsTable.php · 738-751](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php#L738-L751).

### 2.5 Actions dan power Student Pair

![Aksi yang tersedia pada row environment.](../../images/03-admin/06-environments/03-environments-actions.png)

*Bukti: `03-environments-actions.png` — Aksi yang tersedia pada row environment.*

![Kontrol Start/Stop pair Student.](../../images/03-admin/06-environments/08-student-pair-runtime-actions.png)

*Bukti: `08-student-pair-runtime-actions.png` — Kontrol Start/Stop pair Student.*

Start dan Stop memakai pairRuntimeVisible serta pairRuntimeAction; backend memeriksa hak akses, pasangan dan state sebelum power. Refresh status hanya mengambil observed runtime. Untuk Admin Pair, Stop Pair meminta konfirmasi dan mendelegasikan ke AdminPairRuntimeManager. Notifikasi queued berarti pekerjaan dijadwalkan, bukan kedua container telah berubah.

**Cuplikan source** — [EnvironmentActions.php · 412–422](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Environments/Tables/EnvironmentActions.php#L412-L422)

```php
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

**Cuplikan source** — [EnvironmentActions.php · 424–434](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Environments/Tables/EnvironmentActions.php#L424-L434)

```php
private static function stop(): Action
{
    return Action::make('stop')
        ->iconButton()
        ->label('Stop')
        ->icon(Lucide::icon('square'))
        ->color('gray')
        ->tooltip('Converge the container onto stopped')
        ->visible(fn (LabEnvironment $record): bool => self::pairRuntimeVisible($record, 'stop'))
        ->action(fn (LabEnvironment $record) => self::pairRuntimeAction($record, 'stop'));
}
```

**Source pendukung:** [EnvironmentActions.php · 459-478](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Environments/Tables/EnvironmentActions.php#L459-L478) · [EnvironmentsTable.php · 417-500](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php#L417-L500) · [StudentPairRuntimeManager.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/GuidedCtf/StudentPairRuntimeManager.php) · [AdminPairRuntimeManager.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/AdminPairRuntimeManager.php).

### 2.6 Reset dan Delete confirmation

![Dialog Reset Admin Pair sebelum submit.](../../images/03-admin/06-environments/09-admin-reset-confirmation.png)

*Bukti: `09-admin-reset-confirmation.png` — Dialog Reset Admin Pair sebelum submit.*

![Dialog Delete Pair sebelum submit.](../../images/03-admin/06-environments/12-delete-pair-confirmation.png)

*Bukti: `12-delete-pair-confirmation.png` — Dialog Delete Pair sebelum submit.*

Reset dapat rebuild container dan menghilangkan data; Delete menghapus resource melalui deleter. requiresConfirmation adalah perlindungan UI, bukan security boundary. Service harus memeriksa ulang actor, membership, status dan workspace. Gunakan Cancel untuk screenshot; tidak perlu reset/delete lab riil.

**Cuplikan source** — [EnvironmentActions.php · 436–452](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Environments/Tables/EnvironmentActions.php#L436-L452)

```php
private static function reset(): Action
{
    return Action::make('reset')
        ->iconButton()
        ->label('Reset')
        ->icon(Lucide::icon('rotate-ccw'))
        ->color('warning')
        // Reset destroys the container and builds it again, so the address it
        // returns with is not the one an operator may have written down.
        // That has to be said before the button is pressed.
        ->requiresConfirmation()
        ->modalHeading('Reset environment / Student Pair?')
        ->modalDescription('For Student Pairs, both Attacker and Victim will be rebuilt through the existing LabSession reset workflow. Lab data may be lost. For independent environments, only the selected container is reset.')
        ->modalSubmitActionLabel('Reset environment')
        ->visible(fn (LabEnvironment $record): bool => self::studentResetVisible($record))
        ->action(fn (LabEnvironment $record) => self::safeReset($record));
}
```

**Source pendukung:** [EnvironmentsTable.php · 614-694](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php#L614-L694) · [EnvironmentsTable.php · 695-730](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php#L695-L730) · [AdminPairResetManager.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/AdminPairResetManager.php) · [AdminEnvironmentPairDeleter.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/AdminEnvironmentPairDeleter.php) · [EnvironmentActions.php · 652-870](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Environments/Tables/EnvironmentActions.php#L652-L870).

## Hasil Pengujian

**Pengujian fungsional bersama tim: PASS.** Modul pengelolaan environment dapat digunakan.

### Rincian pemeriksaan per fitur

| ID | Skenario | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|
| ADM-ENV-01 | Akses dan tabel inventory | Route serta konfigurasi tabel tersedia. | GET dan configure() lolos audit. | PASS — implementasi |
| ADM-ENV-02 | Create Admin/Student Lab | Form membedakan jenis dan field yang diperlukan. | Binding tipe dan handler provisioning tersedia. | PASS — implementasi |
| ADM-ENV-03 | Filter dan detail | Filter lifecycle/runtime dan infolist tersedia. | Deklarasi filter dan detail terverifikasi pada source. | PASS — implementasi |
| ADM-ENV-04 | Start/Stop Pair | Aksi power dideklarasikan dan terhubung ke service. | Action Start/Stop Admin dan handler pair tersedia. | PASS — implementasi |
| ADM-ENV-05 | Recovery pasangan | Target recovery kembali konsisten. | 14/14 pasangan target dipulihkan; 28 instance diatur autostart=false. | PASS — runtime |
| ADM-ENV-06 | Provisioning dan Runtime | Observed runtime cocok dengan Incus. | 34/34 record cocok, 0 mismatch. | PASS — runtime |
| ADM-ENV-07 | Reset/Delete | Dialog dan handler lifecycle tersedia. | Deklarasi resetAdminPair/deleteAdminPair terverifikasi; tidak menjalankan penghapusan pada audit. | PASS — implementasi |

PASS — implementasi: pemeriksaan route, binding, handler atau source. PASS — runtime: hasil eksekusi yang tercatat. [Rekap pengujian tim dan bukti teknis](../evidence/2026-12-07-portal-source-audit.md).

## Pembaruan source production — 7 Desember 2026

EnvironmentsTable telah disinkronkan ke [891d542](https://github.com/Alief1150/imnehnet-iac/commit/891d54256e4e6a687b16a769d81687e14a42a281). Referensi lama di atas merupakan audit historis. Polling tabel menggunakan closure 4 detik ketika shouldPoll bernilai true, selain itu 5 detik. [Source terbaru](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php#L743-L766). Environments resource, actions dan beberapa job terkait masih berbeda di inventory tetapi belum tersedia source production; jangan mengklaim seluruh modul identik.
