# 03.06 — Admin Environments

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot source 891d542](https://github.com/Alief1150/imnehnet-iac/commit/891d54256e4e6a687b16a769d81687e14a42a281) · uraian per gambar terbaru  
**Rute:** `/admin/environments`

## 1. Fungsi dan alur

Environments adalah inventaris dan control surface lifecycle container. Resource Filament mendelegasikan konfigurasi tabel, form, dan aksi ke class khusus. OpenTofu mengelola resource serta desired power, Ansible mengonfigurasi guest, Incus menjalankan container; queue backend menangani pekerjaan panjang. Status lifecycle, sesi dan observed runtime tidak boleh disamakan.

## 2. Implementasi per gambar dan action

Cuplikan diambil dari source GitHub, bukan rekonstruksi. EnvironmentsTable telah disinkronkan pada 891d542; beberapa resource/action lain masih berbeda dari production dalam inventory dan belum diekspor. Referensi tersebut menjelaskan implementasi repository, bukan klaim kesamaan seluruh server.

### 2.1 Environments overview

![Tabel inventory, identitas container dan Create Lab.](../../images/03-admin/06-environments/01-environments-overview.png)

*Bukti: `01-environments-overview.png` — Tabel inventory, identitas container dan Create Lab.*

**Fungsi dan mekanisme implementasi**

EnvironmentResource menghubungkan Filament Resource dengan konfigurasi tabel dan infolist. Tabel memetakan container_name, user_identity, IP, image, batas CPU/RAM, provisioning dan runtime; satu row merepresentasikan environment, bukan satu sesi. Action Create Lab membuka form terpisah. UI bukan sumber kebenaran observed Incus; status perlu dikaitkan dengan collector.

**Cuplikan source — [EnvironmentResource.php · 37–45](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Environments/EnvironmentResource.php#L37-L45)**

```php
    public static function table(Table $table): Table
    {
        return EnvironmentsTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return EnvironmentInfolist::configure($schema);
    }
```

**Cuplikan source — [EnvironmentsTable.php · 184–214](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php#L184-L214)**

```php
                TextColumn::make('internal_ip')
                    ->label('IP address')
                    // Never invented. An address that has not been observed is
                    // shown as such rather than left blank, which reads as an
                    // oversight rather than an honest gap.
                    ->placeholder('Not assigned')
                    ->fontFamily('mono')
                    ->color(fn (mixed $state): ?string => filled($state) ? null : 'gray'),

                TextColumn::make('image')
                    ->label('Image')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('cpu_limit')
                    ->label('CPU')
                    ->formatStateUsing(fn (mixed $state): string => $state === null
                        ? '—'
                        : sprintf('%s core%s', $state, (int) $state === 1 ? '' : 's'))
                    ->badge()
                    ->color('gray'),

                TextColumn::make('memory_limit_mb')
                    ->label('Memory')
                    ->formatStateUsing(fn (mixed $state): string => $state === null
                        ? '—'
                        : sprintf('%d MiB', (int) $state))
                    ->badge()
                    ->color('gray'),

                // IMNEHNET_LAB_STATUS_DISPLAY_V1
                // Display-only normalization; preserve actual lifecycle state.
```

**Cuplikan source — [ListEnvironments.php · 30–45](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Environments/Pages/ListEnvironments.php#L30-L45)**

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
                ->modalWidth('3xl')
                ->form([
                    Grid::make(['default' => 1, 'md' => 2])
                        ->schema([
```

### 2.2 Filter provisioning, runtime dan mismatch

![Filter provisioning/runtime dan state mismatch.](../../images/03-admin/06-environments/02-environments-filters.png)

*Bukti: `02-environments-filters.png` — Filter provisioning/runtime dan state mismatch.*

**Fungsi dan mekanisme implementasi**

SelectFilter status dan runtime_status membaca enum berbeda. State mismatch only menambahkan kondisi query yang membandingkan provisioning dan runtime, bukan mengganti status. Filter menampilkan record yang cocok; mismatch dapat muncul sementara karena observasi terlambat. Tidak ada operasi power hanya karena filter dipilih.

**Cuplikan source — [EnvironmentsTable.php · 325–348](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php#L325-L348)**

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
                        })),
            ])

```

### 2.3 Row actions

![Aksi yang tersedia pada row environment.](../../images/03-admin/06-environments/03-environments-actions.png)

*Bukti: `03-environments-actions.png` — Aksi yang tersedia pada row environment.*

**Fungsi dan mekanisme implementasi**

Action pada row bergantung pada jenis pair dan kondisi record. Pair Terminal menggunakan visibility guard; start/stop/reset/delete menggunakan handler yang berbeda. Tombol yang tersembunyi bukan satu-satunya batas otorisasi: server/service tetap memeriksa actor, pasangan, dan state. Aksi panjang dapat dijadwalkan, notifikasi queued bukan bukti pekerjaan selesai.

**Cuplikan source — [EnvironmentsTable.php · 399–429](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php#L399-L429)**

```php
                \Filament\Actions\Action::make('adminStandalonePairTerminal')
                    ->label('Pair Terminal')
                    ->iconButton()
                    ->icon(Lucide::icon('terminal'))
                    ->color('primary')
                    ->tooltip('Open Attacker and Victim terminal')
                    ->visible(function (LabEnvironment $record): bool {
                        $u = auth()->user();
                        if (!$u?->isAdmin() || !$u->isActive()) return false;
                        $p = AdminEnvironmentPair::forEnvironment((int) $record->getKey());
                        return $p !== null
                            && (int) $p->attacker_environment_id === (int) $record->getKey()
                            && $p->status === 'READY'
                            && $record->runtime_status === RuntimeStatus::Running
                            && LabEnvironment::query()
                                ->whereKey($p->victim_environment_id)
                                ->where('runtime_status', RuntimeStatus::Running->value)
                                ->exists();
                    })
                    ->url(fn (LabEnvironment $record): string =>
                        route('admin.standalone-pair.show', [
                            'environment' => $record->getKey(),
                        ])),

                // IMNEHNET_DETAIL_ICON_FINAL


                // IMNEHNET_HYBRID_RUNTIME_V1
                // IMNEHNET_ADMIN_PAIRWIDE_V2
                // All runtime operations originate from Attacker.
                // Both members are operated by AdminPairRuntimeManager.
```

**Cuplikan source — [EnvironmentActions.php · 412–452](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Environments/Tables/EnvironmentActions.php#L412-L452)**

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

**Cuplikan source — [EnvironmentsTable.php · 431–449](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php#L431-L449)**

```php
                Action::make('stopAdminPairV2')
                    ->label('Stop Pair')
                    ->iconButton()
                    ->icon(Lucide::icon('square'))
                    ->color('gray')
                    ->tooltip('Stop both Attacker and Victim')
                    ->requiresConfirmation()
                    ->modalHeading('Stop entire Admin Pair?')
                    ->modalDescription(
                        'Both Attacker and Victim containers will stop.'
                    )
                    ->visible(function (LabEnvironment $record): bool {
                        $user = auth()->user();

                        if (!$user?->isAdmin() || !$user->isActive()) {
                            return false;
                        }

                        $pair = AdminEnvironmentPair::forEnvironment(
```

### 2.4 Environment details

![Detail identity, CPU/RAM, image, IP, remote, project, workspace.](../../images/03-admin/06-environments/04-environment-details.png)

*Bukti: `04-environment-details.png` — Detail identity, CPU/RAM, image, IP, remote, project, workspace.*

**Fungsi dan mekanisme implementasi**

Resource menghubungkan infolist untuk record yang dipilih. Detail memetakan identity, image, limit, IP, remote, project dan workspace sehingga operator dapat menelusuri resource provider. Atribut ini berasal dari LabEnvironment; record yang belum mempunyai nilai tidak boleh ditafsirkan sebagai alamat valid atau kapasitas terukur.

**Cuplikan source — [EnvironmentResource.php · 42–45](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Environments/EnvironmentResource.php#L42-L45)**

```php
    public static function infolist(Schema $schema): Schema
    {
        return EnvironmentInfolist::configure($schema);
    }
```

**Cuplikan source — [EnvironmentInfolist.php · 14–50](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Environments/Schemas/EnvironmentInfolist.php#L14-L50)**

```php
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('General')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('container_name')
                            ->label('Container')
                            ->fontFamily('mono'),
                        TextEntry::make('status')
                            ->label('Lifecycle status')
                            ->badge()
                            ->formatStateUsing(fn (EnvironmentStatus $state): string => $state->label())
                            ->color(fn (EnvironmentStatus $state): string => $state->color()),
                        TextEntry::make('runtime_status')
                            ->label('Runtime status')
                            ->badge()
                            ->formatStateUsing(fn (RuntimeStatus $state): string => $state->label())
                            ->color(fn (RuntimeStatus $state): string => $state->color()),
                        TextEntry::make('created_at')->label('Created')->dateTime(),
                        TextEntry::make('updated_at')->label('Updated')->dateTime(),
                        TextEntry::make('mismatch')
                            ->label('Consistency')
                            ->state(fn (LabEnvironment $record): string => $record->hasStateMismatch()
                                ? 'STATE MISMATCH'
                                : 'Consistent')
                            ->badge()
                            ->color(fn (LabEnvironment $record): string => $record->hasStateMismatch()
                                ? 'warning'
                                : 'success'),
                    ]),

                Section::make('Compute')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('cpu_limit')
```

**Cuplikan source — [EnvironmentInfolist.php · 51–89](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Environments/Schemas/EnvironmentInfolist.php#L51-L89)**

```php
                            ->label('CPU limit')
                            ->formatStateUsing(fn (mixed $state): string => $state === null ? 'Not set' : sprintf('%s core(s)', $state)),
                        TextEntry::make('memory_limit_mb')
                            ->label('Memory limit')
                            ->formatStateUsing(fn (mixed $state): string => $state === null ? 'Not set' : sprintf('%d MiB', (int) $state)),
                        TextEntry::make('disk_limit_gb')
                            ->label('Storage limit')
                            // Not shown as a number unless the infrastructure
                            // actually enforces one. A quota that is accepted
                            // and ignored is worse than an honest gap.
                            ->formatStateUsing(fn (mixed $state): string => $state === null
                                ? 'Not enforced by the infrastructure'
                                : sprintf('%d GB', (int) $state)),
                        TextEntry::make('image')->label('Image')->fontFamily('mono'),
                    ]),

                Section::make('Network')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('internal_ip')
                            ->label('Actual IP address')
                            ->placeholder('Not observed yet')
                            ->fontFamily('mono'),
                        TextEntry::make('incus_remote')->label('Incus remote'),
                        TextEntry::make('incus_project')->label('Incus project'),
                    ]),

                Section::make('Automation')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('tofu_workspace')
                            ->label('OpenTofu workspace')
                            ->placeholder('Not assigned')
                            ->fontFamily('mono'),
                        TextEntry::make('provisioned_at')
                            ->label('Provisioned at')
                            ->placeholder('Never')
                            ->dateTime(),
                        TextEntry::make('last_error')
```

### 2.5 Create Lab: pilihan tipe

![Dialog pemilihan Lab Type.](../../images/03-admin/06-environments/05-create-lab-modal.png)

*Bukti: `05-create-lab-modal.png` — Dialog pemilihan Lab Type.*

**Fungsi dan mekanisme implementasi**

Header action createLab membuka schema form, bukan langsung provisioning. Select target_type bersifat live sehingga pemilihan Admin atau Student mengubah input berikutnya. Action memeriksa akses Admin sebelum proses; parameter resource yang disabled dan dehydrated(false) tidak dijadikan konfigurasi dari browser.

**Cuplikan source — [ListEnvironments.php · 30–57](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Environments/Pages/ListEnvironments.php#L30-L57)**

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
                ->modalWidth('3xl')
                ->form([
                    Grid::make(['default' => 1, 'md' => 2])
                        ->schema([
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

                            TextInput::make('pair_name')
```

**Cuplikan source — [ListEnvironments.php · 88–125](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Environments/Pages/ListEnvironments.php#L88-L125)**

```php
                        ->schema([
                            TextInput::make('attacker_resources')
                                ->label('Attacker - LAB-ATK')
                                ->default(fn (): string =>
                                    config('infrastructure.default_cpu_limit', 2)
                                    .' vCPU | '
                                    .config(
                                        'infrastructure.ctf_attacker_memory_limit_mb',
                                        1024
                                    )
                                    .' MiB | '
                                    .config('infrastructure.attacker_image', 'images:kali')
                                )
                                ->disabled()
                                ->dehydrated(false),

                            TextInput::make('victim_resources')
                                ->label('Victim - LAB-ENV')
                                ->default(fn (): string =>
                                    config('infrastructure.default_cpu_limit', 2)
                                    .' vCPU | '
                                    .config(
                                        'infrastructure.default_memory_limit_mb',
                                        2048
                                    )
                                    .' MiB | '
                                    .config('infrastructure.lab_image', 'images:ubuntu/24.04')
                                )
                                ->disabled()
                                ->dehydrated(false),
                        ]),
                ])
                ->visible(fn (): bool =>
                    auth()->user()?->isAdmin() === true
                )
                ->modalSubmitActionLabel('Create Lab')
                ->modalCancelActionLabel('Cancel')
                ->action(function (array $data): void {
```

### 2.6 Create Admin Pair

![For Admin: Pair Name dan konfigurasi resource.](../../images/03-admin/06-environments/06-create-admin-pair.png)

*Bukti: `06-create-admin-pair.png` — For Admin: Pair Name dan konfigurasi resource.*

**Fungsi dan mekanisme implementasi**

Pair Name hanya muncul untuk target admin, required bersyarat dengan aturan format nama. Field resource attacker/victim ditampilkan dari konfigurasi, bukan arbitrary browser input. Handler memilih jalur Admin pair creator setelah validasi Admin; pekerjaan provider berjalan terpisah dari tampilan form. Popup belum membuktikan kedua container tersedia.

**Cuplikan source — [ListEnvironments.php · 57–67](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Environments/Pages/ListEnvironments.php#L57-L67)**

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

**Cuplikan source — [ListEnvironments.php · 88–119](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Environments/Pages/ListEnvironments.php#L88-L119)**

```php
                        ->schema([
                            TextInput::make('attacker_resources')
                                ->label('Attacker - LAB-ATK')
                                ->default(fn (): string =>
                                    config('infrastructure.default_cpu_limit', 2)
                                    .' vCPU | '
                                    .config(
                                        'infrastructure.ctf_attacker_memory_limit_mb',
                                        1024
                                    )
                                    .' MiB | '
                                    .config('infrastructure.attacker_image', 'images:kali')
                                )
                                ->disabled()
                                ->dehydrated(false),

                            TextInput::make('victim_resources')
                                ->label('Victim - LAB-ENV')
                                ->default(fn (): string =>
                                    config('infrastructure.default_cpu_limit', 2)
                                    .' vCPU | '
                                    .config(
                                        'infrastructure.default_memory_limit_mb',
                                        2048
                                    )
                                    .' MiB | '
                                    .config('infrastructure.lab_image', 'images:ubuntu/24.04')
                                )
                                ->disabled()
                                ->dehydrated(false),
                        ]),
                ])
```

**Cuplikan source — [ListEnvironments.php · 125–164](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Environments/Pages/ListEnvironments.php#L125-L164)**

```php
                ->action(function (array $data): void {
                    $admin = auth()->user();

                    if (
                        ! $admin instanceof User ||
                        ! $admin->isAdmin() ||
                        ! $admin->isActive()
                    ) {
                        Notification::make()
                            ->title('Not authorized')
                            ->danger()
                            ->send();
                        return;
                    }

                    $type = $data['target_type'] ?? null;

                    if (! in_array($type, ['admin', 'student'], true)) {
                        Notification::make()
                            ->title('Invalid lab type')
                            ->danger()
                            ->send();
                        return;
                    }

                    try {
                        if ($type === 'admin') {
                            $pair = app(AdminEnvironmentPairCreator::class)
                                ->create(
                                    $admin,
                                    (string) ($data['pair_name'] ?? '')
                                );

                            Notification::make()
                                ->title('Admin Lab Queued')
                                ->body(
                                    'Admin Pair #'.$pair->getKey()
                                    .' is provisioning.'
                                )
                                ->success()
```

### 2.7 Create Student Lab

![For Student: Student Account dan konfigurasi resource.](../../images/03-admin/06-environments/07-create-student-lab.png)

*Bukti: `07-create-student-lab.png` — For Student: Student Account dan konfigurasi resource.*

**Fungsi dan mekanisme implementasi**

Student Account mengambil daftar eligibleStudents dari provisioner; hanya tampil untuk target student. Pemilihan Student menentukan ownership lab, tidak memakai pair name Admin. Backend memilih jalur Student provisioner dan mengembalikan notifikasi berdasarkan hasil request; actual Ready harus diperiksa di state sesi.

**Cuplikan source — [ListEnvironments.php · 68–85](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Environments/Pages/ListEnvironments.php#L68-L85)**

```php
                            Select::make('student_id')
                                ->label('Student Account')
                                ->placeholder('Select Student')
                                ->options(fn (): array =>
                                    app(AdminStudentLabProvisioner::class)
                                        ->eligibleStudents()
                                )
                                ->searchable()
                                ->native(false)
                                ->required(fn (Get $get): bool =>
                                    $get('target_type') === 'student'
                                )
                                ->visible(fn (Get $get): bool =>
                                    $get('target_type') === 'student'
                                )
                                ->helperText(
                                    'Only active students without an assigned lab.'
                                ),
```

**Cuplikan source — [ListEnvironments.php · 125–190](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Environments/Pages/ListEnvironments.php#L125-L190)**

```php
                ->action(function (array $data): void {
                    $admin = auth()->user();

                    if (
                        ! $admin instanceof User ||
                        ! $admin->isAdmin() ||
                        ! $admin->isActive()
                    ) {
                        Notification::make()
                            ->title('Not authorized')
                            ->danger()
                            ->send();
                        return;
                    }

                    $type = $data['target_type'] ?? null;

                    if (! in_array($type, ['admin', 'student'], true)) {
                        Notification::make()
                            ->title('Invalid lab type')
                            ->danger()
                            ->send();
                        return;
                    }

                    try {
                        if ($type === 'admin') {
                            $pair = app(AdminEnvironmentPairCreator::class)
                                ->create(
                                    $admin,
                                    (string) ($data['pair_name'] ?? '')
                                );

                            Notification::make()
                                ->title('Admin Lab Queued')
                                ->body(
                                    'Admin Pair #'.$pair->getKey()
                                    .' is provisioning.'
                                )
                                ->success()
                                ->send();

                            return;
                        }

                        $session = app(AdminStudentLabProvisioner::class)
                            ->create(
                                $admin,
                                (int) ($data['student_id'] ?? 0)
                            );

                        Notification::make()
                            ->title('Student Lab Queued')
                            ->body(
                                'Session #'.$session->getKey()
                                .' is provisioning. '
                                .'Student can access it from My Labs '
                                .'when READY.'
                            )
                            ->success()
                            ->send();

                    } catch (\Throwable $error) {
                        report($error);

                        Notification::make()
```

### 2.8 Student Pair runtime actions

![Kontrol Start/Stop pair Student.](../../images/03-admin/06-environments/08-student-pair-runtime-actions.png)

*Bukti: `08-student-pair-runtime-actions.png` — Kontrol Start/Stop pair Student.*

**Fungsi dan mekanisme implementasi**

Start/Stop pair Student memakai pairRuntimeVisible dan pairRuntimeAction; handler mengirim permintaan ke manager sesuai jenis pasangan. Scope dan state diperiksa sebelum power; refresh status hanya membaca observed runtime. Status queued berarti request diterima, bukan kedua member sudah berubah. Hindari mengganggu sesi milik peserta lain.

**Cuplikan source — [EnvironmentActions.php · 412–434](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Environments/Tables/EnvironmentActions.php#L412-L434)**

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

**Cuplikan source — [EnvironmentActions.php · 459–478](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Environments/Tables/EnvironmentActions.php#L459-L478)**

```php
    private static function refresh(): Action
    {
        return Action::make('refresh')
            ->iconButton()
            ->label('Refresh status')
            ->icon(Lucide::icon('refresh-cw'))
            ->color('gray')
            ->tooltip('Read the actual state without changing anything')
            ->visible(function (LabEnvironment $record): bool {
                // IMNEHNET_PAIR_REFRESH_UI_V2
                if (! self::allows($record, 'refresh')) {
                    return false;
                }

                $pair = AdminEnvironmentPair::forEnvironment(
                    (int) $record->getKey()
                );

                if ($pair !== null) {
                    return (int) $pair->attacker_environment_id
```

### 2.9 Reset Admin Pair confirmation

![Dialog Reset Admin Pair sebelum submit.](../../images/03-admin/06-environments/09-admin-reset-confirmation.png)

*Bukti: `09-admin-reset-confirmation.png` — Dialog Reset Admin Pair sebelum submit.*

**Fungsi dan mekanisme implementasi**

Reset Pair memakai requiresConfirmation untuk meminta persetujuan operator sebelum action. Visibility memeriksa jenis pair dan kondisi member; backend mendelegasikan reset ke manager. Reset dapat membangun ulang resource dan menghapus data guest. Dialog UI bukan pengganti validasi service; Cancel setelah screenshot.

**Cuplikan source — [EnvironmentsTable.php · 628–657](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php#L628-L657)**

```php
                Action::make('resetAdminPair')
                    ->label('Reset Pair')
                    ->iconButton()
                    ->icon(Lucide::icon('rotate-ccw'))
                    ->color('warning')
                    ->tooltip('Reset both Admin Pair containers')
                    ->requiresConfirmation()
                    ->modalHeading('Reset entire Admin Pair?')
                    ->modalDescription(
                        'Both Attacker and Victim will be recreated from '
                        .'their original images. All changes inside both '
                        .'containers will be permanently lost. '
                        .'Close the pair terminals before continuing.'
                    )
                    ->modalSubmitActionLabel('Reset both containers')
                    ->visible(function (LabEnvironment $record): bool {
                        $user = auth()->user();

                        if (
                            !$user?->isAdmin()
                            || !$user->isActive()
                            || $record->isProtected()
                        ) {
                            return false;
                        }

                        $pair = AdminEnvironmentPair::forEnvironment(
                            (int) $record->getKey()
                        );

```

**Cuplikan source — [EnvironmentsTable.php · 682–707](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php#L682-L707)**

```php
                    ->action(function (LabEnvironment $record): void {
                        try {
                            app(\App\Services\AdminPairResetManager::class)
                                ->request(auth()->user(), $record);

                            Notification::make()
                                ->title('Admin Pair reset queued')
                                ->body(
                                    'Attacker and Victim will be '
                                    .'recreated together.'
                                )
                                ->warning()
                                ->send();
                        } catch (\Throwable $error) {
                            report($error);

                            Notification::make()
                                ->title('Reset Pair rejected')
                                ->body(
                                    substr($error->getMessage(), 0, 180)
                                )
                                ->danger()
                                ->send();
                        }
                    }),

```

### 2.10 Provisioning dan Runtime badges

![Badge Provisioning dan Runtime pada tabel.](../../images/03-admin/06-environments/10-environments-status-runtime.png)

*Bukti: `10-environments-status-runtime.png` — Badge Provisioning dan Runtime pada tabel.*

**Fungsi dan mekanisme implementasi**

Kolom status memberi label Ready pada lifecycle STOPPED karena resource sudah diprovisioning, sementara runtime_status menunjukkan Stopped. Tooltip mismatch membedakan state. Poll 4 detik saat shouldPoll true, 5 detik jika settled. Collector terpisah memperbarui observed runtime, tidak mengubah progres CTF. Status DB dapat tertinggal saat outage.

**Cuplikan source — [EnvironmentsTable.php · 215–251](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php#L215-L251)**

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
                    ->color(
                        fn (EnvironmentStatus $state): string =>
                            $state === EnvironmentStatus::Stopped
                                ? EnvironmentStatus::Ready->color()
                                : $state->color()
                    )
                    ->icon(
                        fn (EnvironmentStatus $state): ?Htmlable =>
                            $state === EnvironmentStatus::Stopped
                                ? EnvironmentStatus::Ready->icon()
                                : $state->icon()
                    )
                    ->extraAttributes(
                        fn (LabEnvironment $record): array =>
                            $record->status === EnvironmentStatus::Stopped
                                ? ['title' => 'Lifecycle: STOPPED. Displayed as Ready; runtime is shown separately.']
                                : []
                    ),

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

**Cuplikan source — [EnvironmentsTable.php · 743–766](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php#L743-L766)**

```php
            // poll() takes a closure rather than a condition, so the interval
            // is returned only while something is in flight and null once every
            // environment has settled. A permanent timer would keep hitting the
            // database and the compute plane for a list that is not changing.
            ->poll(fn (): string => self::shouldPoll() ? '4s' : '5s')
            ->paginated([10, 25, 50]);
    }

    /**
     * True while at least one environment is mid-operation.
     */
    public static function shouldPoll(): bool
    {
        return LabEnvironment::query()
            ->whereIn('status', [
                EnvironmentStatus::Provisioning->value,
                EnvironmentStatus::Configuring->value,
                EnvironmentStatus::Resetting->value,
                EnvironmentStatus::Deleting->value,
            ])
            ->exists();
    }
}

```

### 2.11 Pengelompokan Admin dan Student Pair

![Pengelompokan Admin Pair dan Student Pair.](../../images/03-admin/06-environments/11-admin-student-pair-grouping.png)

*Bukti: `11-admin-student-pair-grouping.png` — Pengelompokan Admin Pair dan Student Pair.*

**Fungsi dan mekanisme implementasi**

Identitas row dirender berdasarkan container_name serta relasi user/pair, bukan hanya nama label. Tabel menggunakan pencarian user_identity dan formatting nama untuk menunjukkan pasangan. Admin Pair dan Student Pair memiliki jalur action berbeda; pengelompokan membantu operator melihat membership dan menghindari salah target.

**Cuplikan source — [EnvironmentsTable.php · 39–70](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php#L39-L70)**

```php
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
tr.imnehnet-pair-admin-attacker > td {
    border-top: 1px solid #14b8a6 !important;
}
tr.imnehnet-pair-admin-victim > td {
    border-bottom: 1px solid #14b8a6 !important;
}
tr.imnehnet-pair-student-attacker > td {
    border-top: 1px solid #60a5fa !important;
}
tr.imnehnet-pair-student-victim > td {
    border-bottom: 1px solid #60a5fa !important;
}
tr.imnehnet-pair-admin-attacker > td:first-child,
tr.imnehnet-pair-admin-victim > td:first-child {
    border-left: 2px solid #14b8a6 !important;
}
tr.imnehnet-pair-admin-attacker > td:last-child,
tr.imnehnet-pair-admin-victim > td:last-child {
    border-right: 2px solid #14b8a6 !important;
}
```

**Cuplikan source — [EnvironmentsTable.php · 123–169](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php#L123-L169)**

```php
                TextColumn::make('user_identity')
                    ->label('User')
                    ->searchable(
                        query: function (
                            \Illuminate\Database\Eloquent\Builder $query,
                            string $search
                        ): \Illuminate\Database\Eloquent\Builder {
                            $userIds = \App\Models\User::query()
                                ->where('name', 'like', '%' . $search . '%')
                                ->pluck('id');

                            return $query->whereIn('user_id', $userIds);
                        }
                    )
                    ->state(
                        fn (LabEnvironment $record): string =>
                            $record->user_id === null
                                ? 'Unassigned'
                                : (
                                    \App\Models\User::query()
                                        ->find($record->user_id)?->name
                                    ?? 'User not found'
                                )
                    )
                    ->formatStateUsing(
                        function (
                            string $state,
                            LabEnvironment $record
                        ): \Illuminate\Support\HtmlString {
                            $owner = $record->user_id === null
                                ? null
                                : \App\Models\User::query()
                                    ->find($record->user_id);

                            $badge = $owner?->isAdmin()
                                ? '<span style="
                                    display:inline-block;
                                    margin-left:8px;
                                    padding:2px 7px;
                                    border-radius:5px;
                                    background:rgba(239,68,68,.14);
                                    border:1px solid rgba(239,68,68,.4);
                                    color:#f87171;
                                    font-size:10px;
                                    font-weight:700;
                                  ">ADMIN</span>'
                                : '';
```

**Cuplikan source — [EnvironmentsTable.php · 349–382](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php#L349-L382)**

```php
            ->recordClasses(function (\App\Models\LabEnvironment $record): ?string {
                $id = (int) $record->getKey();

                $admin = \App\Models\AdminEnvironmentPair::forEnvironment($id);

                if ($admin !== null) {
                    if ((int) $admin->attacker_environment_id === $id) {
                        return 'imnehnet-pair-admin-attacker';
                    }

                    if ((int) $admin->victim_environment_id === $id) {
                        return 'imnehnet-pair-admin-victim';
                    }

                    return null;
                }

                $session = \App\Models\LabSession::query()
                    ->where(function ($query) use ($id): void {
                        $query
                            ->where('attacker_environment_id', $id)
                            ->orWhere('victim_environment_id', $id);
                    })
                    ->where(
                        'status',
                        '!=',
                        \App\Enums\LabSessionStatus::Deleted->value
                    )
                    ->latest('id')
                    ->first();

                if ($session === null) {
                    return null;
                }
```

### 2.12 Delete Pair confirmation

![Dialog Delete Pair sebelum submit.](../../images/03-admin/06-environments/12-delete-pair-confirmation.png)

*Bukti: `12-delete-pair-confirmation.png` — Dialog Delete Pair sebelum submit.*

**Fungsi dan mekanisme implementasi**

Delete Pair adalah Action dengan requiresConfirmation dan guard visibility. Handler memanggil deleter untuk pair yang dipilih, bukan sekadar menghapus row Filament. Cleanup provider dapat berakibat kehilangan data; guard server dan state resource perlu diperiksa. Screenshot popup diambil sebelum confirm dan tidak membuktikan penghapusan berhasil.

**Cuplikan source — [EnvironmentsTable.php · 709–740](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Environments/Tables/EnvironmentsTable.php#L709-L740)**

```php
                Action::make('deleteAdminPair')
                    ->label('Delete Pair')
                    ->iconButton()
                    ->icon(Lucide::icon('trash'))
                    ->color('danger')
                    ->tooltip('Delete both Admin Pair containers')
                    ->requiresConfirmation()
                    ->modalHeading('Delete entire Admin Pair?')
                    ->modalDescription('Attacker, Victim, their files, and OpenTofu workspaces will be permanently deleted. Also available for ERROR pairs. This cannot be undone.')
                    ->modalSubmitActionLabel('Delete both containers')
                    ->visible(function (LabEnvironment $record): bool {
                        $u = auth()->user();
                        if (!$u?->isAdmin() || !$u->isActive()) return false;
                        $p = AdminEnvironmentPair::forEnvironment((int) $record->getKey());
                        return $p !== null
                            && (int) $p->attacker_environment_id === (int) $record->getKey()
                            && in_array($p->status, ['READY', 'ERROR'], true);
                    })
                    ->action(function (LabEnvironment $record): void {
                        try {
                            app(\App\Services\AdminEnvironmentPairDeleter::class)
                                ->request(auth()->user(), $record);
                            Notification::make()
                                ->title('Admin Pair deletion queued')
                                ->warning()->send();
                        } catch (\Throwable $e) {
                            report($e);
                            Notification::make()
                                ->title('Delete Pair rejected')
                                ->body(substr($e->getMessage(), 0, 180))
                                ->danger()->send();
                        }
```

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
