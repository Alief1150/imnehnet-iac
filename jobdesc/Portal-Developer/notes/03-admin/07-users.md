# 03.07 — Admin Users

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot source 891d542](https://github.com/Alief1150/imnehnet-iac/commit/891d54256e4e6a687b16a769d81687e14a42a281) · uraian per gambar terbaru  
**Rute:** `/admin/users`

## 1. Fungsi dan alur

Users mengelola identitas, role, status, presence dan resource yang dimiliki akun. UserResource menghubungkan form, tabel dan infolist dengan model User serta policy; perubahan akun diaudit.

## 2. Implementasi per gambar dan action

Cuplikan diambil dari source GitHub, bukan rekonstruksi. Setiap gambar memiliki penjelasan fungsi, alur, validasi dan dampak tersendiri.

### 2.1 Users overview

![Tabel daftar akun.](../../images/03-admin/07-users/01-users-overview.png)

*Bukti: `01-users-overview.png` — Tabel daftar akun.*

**Fungsi dan mekanisme implementasi**

Tabel User merender avatar, nama, email, role, status, ownership environment dan presence. Badge role/status berasal dari nilai model, bukan kondisi container. View/Edit merupakan action terpisah dan policy membatasi hak akses. Pencarian dan sorting bekerja atas kolom tabel, bukan mengubah akun.

**Cuplikan source — [UsersTable.php · 20–67](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Users/Tables/UsersTable.php#L20-L67)**

```php
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('avatar')

                    ->label('Avatar')

                    ->state(fn (User $record): string => \Filament\Facades\Filament::getUserAvatarUrl($record))

                    ->circular()

                    ->size(36),



                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('role')
                    ->badge()
                    // The column is cast to a UserRole enum, so the value is
                    // unwrapped explicitly rather than assumed to be a string.
                    ->formatStateUsing(fn (mixed $state): string => self::asString($state))
                    ->color(fn (User $record): string => $record->isAdmin() ? 'teal' : 'gray')
                    ->sortable(),

                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => self::asString($state))
                    ->color(fn (User $record): string => $record->isActive() ? 'success' : 'danger')
                    ->sortable(),
                // A computed column, so it is deliberately not sortable or
                // searchable: there is no matching database column to query.
                TextColumn::make('environments_summary')
                    ->label('Environments')
                    ->state(fn (User $record): string => $record->environments()->count() === 0
                        ? 'None'
                        : (string) $record->environments()->count())
                    ->badge()
                    ->color(fn (User $record): string => $record->environments()->count() === 0 ? 'warning' : 'success')
                    ->toggleable(),
```

**Cuplikan source — [UsersTable.php · 128–153](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Users/Tables/UsersTable.php#L128-L153)**

```php
                TextColumn::make('last_login_at')
                    ->label('Last login')
                    ->since()
                    ->placeholder('Never signed in')
                    ->sortable()
                    ->toggleable(),

            ])
            ->defaultSort('name')
            ->filters([
                SelectFilter::make('role')
                    ->label('Role')
                    ->options([
                        UserRole::Admin->value => 'Administrator',
                        UserRole::Student->value => 'Student',
                    ]),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        UserStatus::Active->value => 'Active',
                        UserStatus::Disabled->value => 'Disabled',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
```

### 2.2 Presence dan Last Seen

![Presence badge dan Last Seen.](../../images/03-admin/07-users/02-users-presence-last-seen.png)

*Bukti: `02-users-presence-last-seen.png` — Presence badge dan Last Seen.*

**Fungsi dan mekanisme implementasi**

UserPresence menggunakan cache online; heartbeat yang dilaporkan berjalan 60 detik dan TTL 3 menit. UsersTable membentuk HTML label presence dan Last Seen dari nilai yang ada; escaping mencegah label dianggap HTML bebas. Last seen adalah aktivitas terakhir, berbeda dari last_login_at. Offline bisa berarti heartbeat berhenti, bukan logout terkonfirmasi.

**Cuplikan source — [UserPresence.php · 8–25](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Support/UserPresence.php#L8-L25)**

```php
    public static function online(int $id): bool
    {
        return Cache::has('imnehnet:user:online:'.$id);
    }

    public static function heartbeat(int $id): void
    {
        // Online presence expires after three minutes without a heartbeat.
        Cache::put(
            'imnehnet:user:online:'.$id,
            true,
            now()->addMinutes(3)
        );

        // Last Seen persists after the online cache expires.
        // Query Builder prevents unnecessary model observer events.
        try {
            \Illuminate\Support\Facades\DB::table('users')
```

**Cuplikan source — [UsersTable.php · 72–119](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Users/Tables/UsersTable.php#L72-L119)**

```php
                    ->state(function (User $record): HtmlString {
                        $online = \App\Support\UserPresence::online(
                            (int) $record->getKey()
                        );

                        $lastSeen = $record->last_seen_at;

                        $badge = $online ? 'Online' : 'Offline';

                        $time = $online
                            ? 'Now'
                            : ($lastSeen
                                ? $lastSeen->diffForHumans(
                                    null, null, true
                                )
                                : 'Never');

                        $tooltip = $lastSeen
                            ? 'Last seen: '.$lastSeen->format('d M Y, H:i:s T')
                            : 'No activity recorded';

                        $style = $online
                            ? 'background:rgba(34,197,94,.12);'
                                .'color:#22c55e;'
                                .'border:1px solid rgba(34,197,94,.3);'
                            : 'background:rgba(148,163,184,.12);'
                                .'color:#94a3b8;'
                                .'border:1px solid rgba(148,163,184,.25);';

                        return new HtmlString(
                            '<div style="display:flex;'
                            .'flex-direction:column;'
                            .'align-items:center;'
                            .'gap:3px;">'

                            .'<span style="display:inline-flex;'
                            .'padding:2px 7px;'
                            .'border-radius:5px;'
                            .'font-size:11px;'
                            .'font-weight:600;'
                            .$style.'">'
                            .e($badge)
                            .'</span>'

                            .'<span title="'.e($tooltip).'" '
                            .'style="font-size:10px;'
                            .'color:#94a3b8;'
                            .'white-space:nowrap;">'
```

### 2.3 Filter Role dan Status

![Filter role dan status.](../../images/03-admin/07-users/03-users-filter.png)

*Bukti: `03-users-filter.png` — Filter role dan status.*

**Fungsi dan mekanisme implementasi**

SelectFilter role dan status memetakan pilihan ke field model, sehingga daftar dapat dibatasi role/status. Badge tidak berubah oleh filter dan tidak memberi hak tambahan. Record action View/Edit masih mengikuti policy; pengguna harus melihat filter sebagai penyempit query.

**Cuplikan source — [UsersTable.php · 138–153](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Users/Tables/UsersTable.php#L138-L153)**

```php
                SelectFilter::make('role')
                    ->label('Role')
                    ->options([
                        UserRole::Admin->value => 'Administrator',
                        UserRole::Student->value => 'Student',
                    ]),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        UserStatus::Active->value => 'Active',
                        UserStatus::Disabled->value => 'Disabled',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
```

**Cuplikan source — [UsersTable.php · 45–59](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Users/Tables/UsersTable.php#L45-L59)**

```php
                TextColumn::make('role')
                    ->badge()
                    // The column is cast to a UserRole enum, so the value is
                    // unwrapped explicitly rather than assumed to be a string.
                    ->formatStateUsing(fn (mixed $state): string => self::asString($state))
                    ->color(fn (User $record): string => $record->isAdmin() ? 'teal' : 'gray')
                    ->sortable(),

                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => self::asString($state))
                    ->color(fn (User $record): string => $record->isActive() ? 'success' : 'danger')
                    ->sortable(),
                // A computed column, so it is deliberately not sortable or
                // searchable: there is no matching database column to query.
```

### 2.4 View dan Edit User

![Detail atau Edit User.](../../images/03-admin/07-users/04-users-detail-edit.png)

*Bukti: `04-users-detail-edit.png` — Detail atau Edit User.*

**Fungsi dan mekanisme implementasi**

UserForm mengatur nama/email/role/status dan validasi termasuk unique email. EditUser membuang field password, remember_token dan flag password dari jalur edit generik; perubahan credential dilakukan melalui handler khusus. Policy membatasi target yang dapat diedit. Form sebelum save bukan bukti perubahan akun.

**Cuplikan source — [UserForm.php · 20–52](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Users/Schemas/UserForm.php#L20-L52)**

```php
                TextInput::make('name')
                    ->required()
                    ->maxLength(120),

                TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    ->autocomplete('off')
                    ->default('')
                    ->required()
                    ->unique(ignoreRecord: true),

                Select::make('role')
                    ->label('Role')
                    ->options([
                        UserRole::Admin->value => 'Administrator',
                        UserRole::Student->value => 'Student',
                    ])
                    ->required()
                    ->native(false)
                    ->live()
                    ->helperText('Administrators may provision labs, view every lab and change infrastructure settings.'),

                Select::make('status')
                    ->label('Status')
                    ->options([
                        UserStatus::Active->value => 'Active',
                        UserStatus::Disabled->value => 'Disabled',
                    ])
                    ->required()
                    ->native(false)
                    ->default(UserStatus::Active->value)
                    ->helperText('A disabled account cannot sign in and cannot be provisioned a lab.'),
```

**Cuplikan source — [EditUser.php · 49–83](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Users/Pages/EditUser.php#L49-L83)**

```php
    protected function mutateFormDataBeforeFill(array $data): array

    {

        unset($data['password'], $data['remember_token']);



        return $data;

    }



    protected function handleRecordUpdate(Model $record, array $data): Model

    {

        $record->refresh();

        Gate::authorize('update', $record);



        // Perubahan password hanya melalui dua aksi khusus.

        unset($data['password'], $data['remember_token'], $data['must_change_password']);



        return parent::handleRecordUpdate($record, $data);

    }


```

### 2.5 Create User

![Form Create User sebelum submit, tanpa password asli.](../../images/03-admin/07-users/05-users-create.png)

*Bukti: `05-users-create.png` — Form Create User sebelum submit, tanpa password asli.*

**Fungsi dan mekanisme implementasi**

Schema password memuat ketentuan panjang, mixedCase, angka dan simbol untuk input manual. CreateUser menyiapkan password sementara jika kosong dan menandai must_change_password; penyimpanan mengikuti hashed cast User. Notifikasi temporary password hanya bagi operator dan harus disensor. Flag saja tidak membuktikan semua route enforce perubahan pertama.

**Cuplikan source — [UserForm.php · 54–75](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Users/Schemas/UserForm.php#L54-L75)**

```php
                TextInput::make('password')
                    ->label('Password')
                    ->password()
                    ->autocomplete('new-password')
                    ->default('')
                    ->revealable()
                    // Never required by itself. On create, leaving it blank
                    // makes the page generate a first-time password, so the
                    // only way this field is mandatory is when an operator has
                    // actually typed one and it fails validation.
                    ->visibleOn('create')
                    ->dehydrated(fn (?string $state, string $operation): bool => $operation === 'create' && filled($state))
                    ->helperText('Leave blank on create to generate a one-time password. It is shown once and never stored in plaintext.')
                    ->live(debounce: 350)
                    ->rules([Password::min(8)->mixedCase()->numbers()->symbols()])
                    ->belowContent(fn (Get $get) => new HtmlString(
                        view('filament.pages.partials.admin-password-rules', [
                            'password' => (string) ($get('password') ?? ''),
                        ])->render()
                    )),
            ]);
    }
```

**Cuplikan source — [CreateUser.php · 22–74](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Users/Pages/CreateUser.php#L22-L74)**

```php
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (blank($data['password'] ?? null)) {
            $this->generatedPassword = $this->generatePassword();

            $data['password'] = $this->generatedPassword;
            $data['must_change_password'] = true;
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        app(ActivityLogService::class)->record(
            actor: auth()->user(),
            action: 'CREATE_USER',
            resource: $this->record,
            status: 'completed',
            description: sprintf(
                'Created the %s account %s with no lab assigned.',
                $this->record->role->value,
                $this->record->email,
            ),
            metadata: [
                'previous_status' => 'none',
                'new_status' => $this->record->status->value,
            ],
        );

        if ($this->generatedPassword !== null) {
            Notification::make()
                ->title('Account created')
                ->body('First-time password: '.$this->generatedPassword.' — share it securely. It is not stored in plaintext and the account must change it at first login.')
                ->warning()
                ->persistent()
                ->send();
        }
    }

    private function generatePassword(): string
    {
        do {
            $password = Str::password(16, symbols: true);
        } while (
            ! preg_match('/[A-Z]/', $password)
            || ! preg_match('/[a-z]/', $password)
            || ! preg_match('/[0-9]/', $password)
            || ! preg_match('/[^A-Za-z0-9]/', $password)
        );

        return $password;
    }
```

**Cuplikan source — [User.php · 53–65](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Models/User.php#L53-L65)**

```php
            'password' => 'hashed',
            'role' => UserRole::class,
            'status' => UserStatus::class,
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    /**
     * The environments this account owns.
     *
     * A student may own more than one: the inventory keys ownership on a
```

### 2.6 Environments summary

![Jumlah environment yang dimiliki user.](../../images/03-admin/07-users/06-users-environments-summary.png)

*Bukti: `06-users-environments-summary.png` — Jumlah environment yang dimiliki user.*

**Fungsi dan mekanisme implementasi**

Kolom environments_summary menggabungkan hitungan relasi yang dimiliki User. Angka ini adalah ownership berdasarkan database, bukan total fisik Incus atau jumlah sesi aktif. Detail infolist menyediakan referensi terkait user; perbedaan dengan inventory global perlu dicek terpisah.

**Cuplikan source — [UsersTable.php · 60–67](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Users/Tables/UsersTable.php#L60-L67)**

```php
                TextColumn::make('environments_summary')
                    ->label('Environments')
                    ->state(fn (User $record): string => $record->environments()->count() === 0
                        ? 'None'
                        : (string) $record->environments()->count())
                    ->badge()
                    ->color(fn (User $record): string => $record->environments()->count() === 0 ? 'warning' : 'success')
                    ->toggleable(),
```

**Cuplikan source — [UserInfolist.php · 56–71](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Users/Schemas/UserInfolist.php#L56-L71)**

```php
                        TextEntry::make('environments_count')
                            ->label('Environments')
                            ->state(fn (User $record): string => (string) $record->environments()->count())
                            ->badge(),
                        TextEntry::make('environments_summary')
                            ->label('Containers')
                            ->state(fn (User $record): string => $record->environments()->count() === 0
                                ? 'None provisioned'
                                : $record->environments()->pluck('container_name')->implode(', '))
                            ->fontFamily('mono')
                            ->columnSpanFull(),
                    ]),

                Section::make('Timestamps')
                    ->columns(2)
                    ->schema([
```

### 2.7 Delete account confirmation dan credential actions

![Dialog Delete akun uji, Cancel setelah SS.](../../images/03-admin/07-users/07-users-delete-confirmation.png)

*Bukti: `07-users-delete-confirmation.png` — Dialog Delete akun uji, Cancel setelah SS.*

**Fungsi dan mekanisme implementasi**

Delete menggunakan requiresConfirmation dan pemeriksaan mayDelete, lalu mendelegasikan ke service penghapusan akun; bukan sekadar menghilangkan tabel. Pada EditUser, Change Student password dan Reset password memiliki verifikasi berbeda, Gate/role target, rate-limit, Hash::check dan larangan menggunakan password lama sebagai password baru. Reset menandai must_change_password; perubahan password bukan bagian dari Delete. Screenshot dialog Delete harus diakhiri Cancel, terutama jika akun memiliki resource.

**Cuplikan source — [UsersTable.php · 164–183](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Users/Tables/UsersTable.php#L164-L183)**

```php
                Action::make('delete')
                    ->label('Delete')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->visible(fn (User $record): bool => ListUsers::mayDelete($record->getKey()))
                    ->requiresConfirmation()
                    ->modalHeading('Delete user and all owned labs?')
                    ->modalDescription('Account access will be disabled immediately. Attacker/Victim and standalone environments are queued for verified teardown. The account is deleted only after cleanup succeeds. This may take time.')
                    ->action(function (User $record): void {
                        try {
                            app(\App\Services\UserAccountDeletionService::class)->request(auth()->user(), $record);
                            \Filament\Notifications\Notification::make()->title('Cleanup queued')
                                ->body('User disabled. Lab teardown and final account removal are processing.')
                                ->success()->send();
                        } catch (\Throwable $e) {
                            \Filament\Notifications\Notification::make()->title('Delete blocked')
                                ->body($e->getMessage())->danger()->send();
                        }
                    }),
            ])
```

**Cuplikan source — [EditUser.php · 129–157](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Users/Pages/EditUser.php#L129-L157)**

```php
            ->schema([

                TextInput::make('verification_password')

                    ->label($reset ? 'Password admin saat ini' : 'Password lama student')

                    ->password()->revealable()->required()->maxLength(1024),

                TextInput::make('new_password')

                    ->label('Password baru student')

                    ->password()->revealable()->required()->maxLength(72)

                    ->rules([Password::min(8)->mixedCase()->numbers()->symbols()])

                    ->helperText('Minimal 8 karakter: huruf besar, huruf kecil, angka, dan simbol.'),

                TextInput::make('new_password_confirmation')

                    ->label('Konfirmasi password baru')

                    ->password()->revealable()->required()

                    ->same('new_password'),

            ])

            ->action(function (array $data, Action $action) use ($reset): void {
```

**Cuplikan source — [EditUser.php · 175–191](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Users/Pages/EditUser.php#L175-L191)**

```php
                if (RateLimiter::tooManyAttempts($key, 5)) {

                    Notification::make()->danger()

                        ->title('Terlalu banyak percobaan')

                        ->body('Coba lagi dalam '.RateLimiter::availableIn($key).' detik.')

                        ->send();

                    $action->halt();

                }



                RateLimiter::hit($key, 60);
```

**Cuplikan source — [EditUser.php · 223–269](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Resources/Users/Pages/EditUser.php#L223-L269)**

```php
                    function () use ($actor, $subject, $data, $reset): ?string {

                        $target = User::query()->whereKey($subject->getKey())

                            ->lockForUpdate()->firstOrFail();

                        $operator = User::query()->findOrFail($actor->getKey());



                        Gate::forUser($operator)->authorize('update', $target);

                        abort_unless($target->role === UserRole::Student, 403);



                        $hash = $reset ? $operator->password : $target->password;



                        if (! Hash::check($data['verification_password'], $hash)) {

                            return $reset

                                ? 'Password admin salah.'

                                : 'Password lama student salah.';

                        }



                        if (Hash::check($data['new_password'], $target->password)) {

                            return 'Password baru harus berbeda dari password lama.';

                        }



                        $target->password = $data['new_password'];

                        $target->remember_token = Str::random(60);

                        $target->must_change_password = $reset;

                        $target->save();
```

## Hasil Pengujian

**Pengujian fungsional bersama tim: PASS.** Modul pengelolaan akun dapat digunakan.

### Rincian pemeriksaan per fitur

| ID | Skenario | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|
| ADM-USR-01 | Akses Users | Route dan tabel tersedia. | GET dan configure() lolos audit. | PASS — implementasi |
| ADM-USR-02 | Role dan status | Kolom serta filter akun tersedia. | Deklarasi badge dan filter tersedia pada source. | PASS — implementasi |
| ADM-USR-03 | Presence dan Last Seen | Status kehadiran menggunakan cache dan waktu terakhir. | Handler presence dan pemetaan tabel tersedia. | PASS — implementasi |
| ADM-USR-04 | Create/Edit User | Form dan validasi akun tersedia. | UserForm dan handler create/edit terverifikasi. | PASS — implementasi |
| ADM-USR-05 | Password akun | Assignment password menggunakan hashing. | Cast hashed dan validasi password terverifikasi. | PASS — implementasi |
| ADM-USR-06 | Reset/Delete User | Handler memiliki guard dan delegasi service. | Source reset dan deletion tersedia. | PASS — implementasi |

PASS — implementasi: pemeriksaan route, binding, handler atau source. PASS — runtime: hasil eksekusi yang tercatat. [Rekap pengujian tim dan bukti teknis](../evidence/2026-12-07-portal-source-audit.md).
