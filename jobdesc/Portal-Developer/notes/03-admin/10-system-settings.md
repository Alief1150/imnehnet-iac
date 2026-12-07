# 03.10 — Admin System Settings

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot source cb18197](https://github.com/Alief1150/imnehnet-iac/commit/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4) · uraian per gambar terbaru  
**Rute:** `/admin/system-settings`

## 1. Fungsi dan alur

System Settings menyediakan overview proyek, daftar software, arsitektur, profil Admin dan password. ProjectOverview adalah metadata editable, bukan konfigurasi VM/ACL. Perubahan akun memakai model User yang sama seperti registrasi.

## 2. Implementasi per gambar dan action

Cuplikan di bawah diambil langsung dari source GitHub; setiap gambar memiliki pembahasan fungsi, alur, validasi dan dampak tersendiri.

### 2.1 Overview proyek

![Tampilan Overview.](../../images/03-admin/10-system-settings/01-system-settings-overview.png)

*Bukti: `01-system-settings-overview.png` — Tampilan Overview.*

**Fungsi dan mekanisme implementasi**

getViewData mengambil akun, metadata ProjectOverview, technologyGroups, dan canEditOverview. ProjectOverview::read menggabungkan defaults dan JSON dari SettingsService; Blade membaca release, name, institution dan summary. Tombol Edit hanya muncul bagi Admin. Ini metadata dokumentasi, bukan probe atau konfigurasi infrastruktur.

**Cuplikan source — [SystemSettings.php · 81–91](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Filament/Pages/SystemSettings.php#L81-L91)**

```php
    public function getViewData(): array
    {
        $user = $this->account();

        return [
            'user' => $user,
            'overview' => ProjectOverview::read(),
            'technologyGroups' => $this->getTechnologyGroups(),
            'canEditOverview' => $user->isAdmin(),
        ];
    }
```

**Cuplikan source — [ProjectOverview.php · 57–68](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Support/ProjectOverview.php#L57-L68)**

```php
    public static function read(): array
    {
        $raw = app(SettingsService::class)->get(self::KEY);
        $saved = is_string($raw) ? json_decode($raw, true) : null;

        return array_replace(self::defaults(), is_array($saved) ? $saved : []);
    }

    public static function write(array $data): void
    {
        app(SettingsService::class)->put(self::KEY, json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }
```

**Cuplikan source — [system-settings.blade.php · 51–58](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/resources/views/filament/pages/system-settings.blade.php#L51-L58)**

```blade
                <section class="card im-settings-card im-settings-intro">
                    <div class="im-settings-card-body">
                        <div class="im-settings-intro-top"><span class="im-settings-eyebrow">PLATFORM OVERVIEW</span><span class="badge im-settings-badge">{{ $overview['release'] ?: 'Release belum dicatat' }}</span></div>
                        <div class="im-settings-intro-main"><div><h2>{{ $overview['name'] }}</h2><p class="im-settings-institution">{{ $overview['institution'] }}</p></div>@if ($canEditOverview)<button type="button" class="btn btn-primary im-settings-btn im-settings-btn-primary" wire:click="editOverview" wire:loading.attr="disabled"><span aria-hidden="true">{!! \App\Support\Lucide::icon('pencil') !!}</span> Edit overview</button>@endif</div>
                        <p class="im-settings-prose">{{ $overview['summary'] }}</p>
                        <div class="im-settings-tags"><span>Lab as a Service</span><span>Micro-segmentation</span><span>Infrastructure as Code</span><span>Guided CTF</span></div>
                    </div>
                </section>
```

### 2.2 Edit Overview

![Form Edit Overview sebelum Save.](../../images/03-admin/10-system-settings/02-edit-overview.png)

*Bukti: `02-edit-overview.png` — Form Edit Overview sebelum Save.*

**Fungsi dan mekanisme implementasi**

editOverview memeriksa Admin, menyalin data ke overviewDraft dan membuka editor. wire:model mengikat field ke draft; wire:submit memanggil saveOverview. Server memvalidasi struktur, panjang setiap field, kategori dan jumlah software. ProjectOverview::write menyimpan JSON melalui SettingsService; audit UPDATE_SETTINGS, reset draft dan notifikasi dilakukan setelah penyimpanan. Cancel menghapus draft tanpa menyimpan. Edit versi tidak melakukan upgrade.

**Cuplikan source — [SystemSettings.php · 108–121](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Filament/Pages/SystemSettings.php#L108-L121)**

```php
    public function editOverview(): void
    {
        $this->requireAdmin();
        $this->overviewDraft = ProjectOverview::read();
        $this->editingOverview = true;
        $this->resetValidation();
    }

    public function cancelOverviewChanges(): void
    {
        $this->editingOverview = false;
        $this->overviewDraft = [];
        $this->resetValidation();
    }
```

**Cuplikan source — [system-settings.blade.php · 18–28](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/resources/views/filament/pages/system-settings.blade.php#L18-L28)**

```blade
                <form wire:submit="saveOverview" class="im-settings-stack">
                    <section class="card im-settings-card">
                        <header class="im-settings-card-head"><div><span class="im-settings-eyebrow">PROJECT EDITOR</span><h2>Edit overview</h2><p>Kelola profil proyek dan inventaris teknologi IMNEHNET.</p></div><span class="badge im-settings-badge">Admin only</span></header>
                        <div class="im-settings-card-body im-settings-form-grid">
                            @foreach (['name' => 'Nama platform', 'release' => 'Versi / release proyek', 'institution' => 'Institusi'] as $field => $label)
                                <div class="im-settings-field"><label for="overview-{{ $field }}">{{ $label }}</label><input id="overview-{{ $field }}" class="input im-settings-input" type="text" wire:model="overviewDraft.{{ $field }}" @if ($field !== 'release') required @endif><span class="im-settings-error">@error('overviewDraft.'.$field) {{ $message }} @enderror</span></div>
                            @endforeach
                            <p class="im-settings-help im-settings-wide">Versi proyek adalah label dokumentasi, misalnya 1.0.0. Tidak mengubah versi software yang terpasang.</p>
                            @foreach (['summary' => 'Tentang IMNEHNET', 'objectives' => 'Tujuan proyek', 'architecture' => 'Arsitektur infrastruktur', 'features' => 'Fitur utama', 'team' => 'Tim pengembang'] as $field => $label)
                                <div class="im-settings-field im-settings-wide"><label for="overview-{{ $field }}">{{ $label }}</label><textarea id="overview-{{ $field }}" class="textarea im-settings-input" rows="3" wire:model="overviewDraft.{{ $field }}" @if ($field !== 'team') required @endif></textarea><span class="im-settings-error">@error('overviewDraft.'.$field) {{ $message }} @enderror</span></div>
                            @endforeach
```

**Cuplikan source — [SystemSettings.php · 138–161](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Filament/Pages/SystemSettings.php#L138-L161)**

```php
    public function saveOverview(): void
    {
        $user = $this->requireAdmin();
        $validated = $this->validate([
            'overviewDraft' => ['required', 'array:name,release,summary,objectives,architecture,features,team,institution,software'],
            'overviewDraft.name' => ['required', 'string', 'max:120'],
            'overviewDraft.release' => ['nullable', 'string', 'max:60'],
            'overviewDraft.summary' => ['required', 'string', 'max:4000'],
            'overviewDraft.objectives' => ['required', 'string', 'max:4000'],
            'overviewDraft.architecture' => ['required', 'string', 'max:6000'],
            'overviewDraft.features' => ['required', 'string', 'max:4000'],
            'overviewDraft.team' => ['nullable', 'string', 'max:3000'],
            'overviewDraft.institution' => ['required', 'string', 'max:255'],
            'overviewDraft.software' => ['present', 'array', 'max:50'],
            'overviewDraft.software.*' => ['array:name,group,version,purpose'],
            'overviewDraft.software.*.name' => ['required', 'string', 'max:100', 'distinct:ignore_case'],
            'overviewDraft.software.*.group' => ['required', Rule::in(['Portal', 'Automation / Data', 'Virtualisasi / Lab', 'Monitoring', 'Security / Connectivity'])],
            'overviewDraft.software.*.version' => ['nullable', 'string', 'max:100'],
            'overviewDraft.software.*.purpose' => ['required', 'string', 'max:500'],
        ]);
        ProjectOverview::write($validated['overviewDraft']);
        app(ActivityLogService::class)->record(actor: $user, action: 'UPDATE_SETTINGS', resource: null, status: 'completed', description: 'Memperbarui dokumentasi proyek dan inventaris software IMNEHNET.');
        $this->cancelOverviewChanges();
        Notification::make()->title('Overview disimpan')->body('Informasi proyek dan versi teknologi telah diperbarui.')->success()->send();
```

### 2.3 Account Profile

![Profile details dan pengaturan foto.](../../images/03-admin/10-system-settings/03-account-profile.png)

*Bukti: `03-account-profile.png` — Profile details dan pengaturan foto.*

**Fungsi dan mekanisme implementasi**

Form mengikat nama, email dan photo akun sendiri. updateProfile memvalidasi email unik kecuali ID sendiri serta gambar JPG/JPEG/PNG/WebP maksimum 2 MB. File baru disimpan pada direktori avatar akun; perubahan email mereset verifikasi. Jika save gagal, foto baru dibersihkan; foto lama hanya dihapus dari direktori akun yang dikelola. Remove Photo memiliki handler terpisah dengan audit.

**Cuplikan source — [system-settings.blade.php · 78–85](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/resources/views/filament/pages/system-settings.blade.php#L78-L85)**

```blade
                    <header class="im-settings-card-head"><div><h2>Profile details</h2><p>Kelola identitas dan foto profil Anda.</p></div><span class="im-settings-icon" aria-hidden="true">{!! \App\Support\Lucide::icon('user') !!}</span></header>
                    <form wire:submit="updateProfile" class="im-settings-card-body im-settings-stack">
                        <div class="im-settings-upload" wire:key="photo-input-{{ $photoInputKey }}"><div class="im-settings-avatar im-settings-avatar-small">@if ($photo && ! $errors->has('photo'))<img src="{{ $photo->temporaryUrl() }}" alt="Pratinjau foto baru">@elseif ($user->getFilamentAvatarUrl())<img src="{{ $user->getFilamentAvatarUrl() }}" alt="Foto profil saat ini">@else<span>{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>@endif</div><div class="im-settings-field"><label for="settings-photo">Foto profil</label><input id="settings-photo" type="file" wire:model="photo" accept="image/png,image/jpeg,image/webp" class="im-settings-file"><p class="im-settings-help">JPG, PNG, atau WebP. Maksimal 2 MB.</p><p wire:loading wire:target="photo" class="im-settings-help" role="status">Mengunggah foto…</p></div></div>
                        @error('photo')<p class="im-settings-error">{{ $message }}</p>@enderror
                        @if ($user->avatar_url)<button type="button" class="btn im-settings-btn im-settings-btn-danger" wire:click="removePhoto" wire:confirm="Hapus foto profil Anda?" wire:loading.attr="disabled">Hapus foto profil</button>@endif
                        <div class="im-settings-field"><label for="settings-name">Nama lengkap</label><input id="settings-name" type="text" wire:model="name" autocomplete="name" required maxlength="255" class="input im-settings-input">@error('name')<p class="im-settings-error">{{ $message }}</p>@enderror</div>
                        <div class="im-settings-field"><label for="settings-email">Alamat email</label><input id="settings-email" type="email" wire:model="email" autocomplete="email" required maxlength="255" class="input im-settings-input">@error('email')<p class="im-settings-error">{{ $message }}</p>@enderror</div>
                        <div class="im-settings-actions"><button type="submit" class="btn btn-primary im-settings-btn im-settings-btn-primary" wire:loading.attr="disabled">Simpan profil</button><button type="button" class="btn im-settings-btn im-settings-btn-secondary" wire:click="cancelProfileChanges" wire:loading.attr="disabled">Batal</button></div>
```

**Cuplikan source — [SystemSettings.php · 180–207](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Filament/Pages/SystemSettings.php#L180-L207)**

```php
    public function updateProfile(): void
    {
        $user = $this->account();
        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->getKey())],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
        $oldPhoto = $user->avatar_url;
        $newPhoto = null;
        if ($this->photo) {
            $newPhoto = $this->photo->store('avatars/'.$user->getKey(), 'public');
            if (! $newPhoto) { throw ValidationException::withMessages(['photo' => 'Foto gagal disimpan. Coba kembali.']); }
        }
        try {
            $changes = ['name' => $data['name'], 'email' => $data['email']];
            if ($newPhoto) { $changes['avatar_url'] = $newPhoto; }
            if ($user->email !== $data['email']) { $changes['email_verified_at'] = null; }
            $user->forceFill($changes)->save();
        } catch (\Throwable $exception) {
            if ($newPhoto) { Storage::disk('public')->delete($newPhoto); }
            throw $exception;
        }
        // Delete only files in this account's managed upload directory.
        if ($newPhoto && $oldPhoto && str_starts_with($oldPhoto, 'avatars/'.$user->getKey().'/')) { Storage::disk('public')->delete($oldPhoto); }
        app(ActivityLogService::class)->record(actor: $user, action: 'UPDATE_USER', resource: $user, status: 'completed', description: 'Memperbarui profil akun sendiri melalui System Settings.');
        $this->cancelProfileChanges();
        Notification::make()->title('Profil diperbarui')->success()->send();
```

**Cuplikan source — [SystemSettings.php · 210–219](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Filament/Pages/SystemSettings.php#L210-L219)**

```php
    public function removePhoto(): void
    {
        $user = $this->account();
        $oldPhoto = $user->avatar_url;
        $user->update(['avatar_url' => null]);
        if ($oldPhoto && str_starts_with($oldPhoto, 'avatars/'.$user->getKey().'/')) { Storage::disk('public')->delete($oldPhoto); }
        $this->photo = null;
        $this->photoInputKey++;
        app(ActivityLogService::class)->record(actor: $user, action: 'UPDATE_USER', resource: $user, status: 'completed', description: 'Menghapus foto profil akun sendiri.');
        Notification::make()->title('Foto profil dihapus')->success()->send();
```

### 2.4 Change Password

![Form password lama, baru dan konfirmasi kosong.](../../images/03-admin/10-system-settings/04-change-password.png)

*Bukti: `04-change-password.png` — Form password lama, baru dan konfirmasi kosong.*

**Fungsi dan mekanisme implementasi**

Form wire:submit memanggil changePassword; show/hide hanya mengubah tipe input. Hash::check memeriksa password lama dan menghentikan perubahan bila salah. Password baru minimal 8 karakter, uppercase, angka, simbol dan konfirmasi cocok. Hash::make menyimpan hash, must_change_password diset false, session hash diperbarui dan session diregenerasi. Field direset, aktivitas dicatat dan notifikasi sukses tampil; jangan tampilkan password aktual.

**Cuplikan source — [system-settings.blade.php · 91–96](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/resources/views/filament/pages/system-settings.blade.php#L91-L96)**

```blade
                        <form wire:submit="changePassword" class="im-settings-card-body im-settings-stack">
                            @foreach (['current_password' => 'Password saat ini', 'new_password' => 'Password baru', 'new_password_confirmation' => 'Konfirmasi password baru'] as $field => $label)
                                <div class="im-settings-field"><label for="settings-{{ $field }}">{{ $label }}</label><div x-data="{ visible: false }" style="display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px;align-items:center"><input id="settings-{{ $field }}" type="password" x-bind:type="visible ? 'text' : 'password'" wire:model="{{ $field }}"
 @if ($field === 'new_password') x-on:input="$wire.new_password = $event.target.value" @endif
 autocomplete="{{ $field === 'current_password' ? 'current-password' : 'new-password' }}" required @if ($field !== 'current_password') minlength="8" maxlength="255" @endif class="input im-settings-input">
<button type="button" class="btn im-settings-btn im-settings-btn-secondary" data-feature="im-password-visibility-v2" x-on:click="visible = !visible" x-bind:aria-pressed="visible" x-bind:aria-label="visible ? 'Sembunyikan password' : 'Tampilkan password'" aria-label="Tampilkan password" aria-controls="settings-{{ $field }}" style="padding:10px;min-width:42px">
```

**Cuplikan source — [SystemSettings.php · 241–273](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Filament/Pages/SystemSettings.php#L241-L273)**

```php
        $this->validate([

            'current_password' => ['required', 'string'],

        ], [

            'current_password.required' => 'Masukkan password saat ini terlebih dahulu.',

        ]);



        if (! Hash::check($this->current_password, $user->password)) {

            Notification::make()

                ->title('Password saat ini salah')

                ->body('Password tidak cocok dengan akun Anda. Periksa kembali dan coba lagi.')

                ->danger()

                ->send();



            throw ValidationException::withMessages([

                'current_password' => 'Password saat ini salah. Perubahan belum disimpan.',

            ]);

        }
```

**Cuplikan source — [SystemSettings.php · 277–307](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Filament/Pages/SystemSettings.php#L277-L307)**

```php
        $data = $this->validate([

            'new_password' => [

                'required', 'string', 'min:8', 'max:255', 'confirmed',

                'regex:/\p{Lu}/u',

                'regex:/[0-9]/',

                'regex:/[\p{P}\p{S}]/u',

            ],

            'new_password_confirmation' => ['required', 'string'],

        ], [

            'new_password.required' => 'Masukkan password baru.',

            'new_password.min' => 'Password baru minimal 8 karakter.',

            'new_password.max' => 'Password baru maksimal 255 karakter.',

            'new_password.regex' => 'Password baru harus mengandung huruf besar, angka, dan simbol, misalnya # atau $.',

            'new_password.confirmed' => 'Konfirmasi password baru tidak sama.',

            'new_password_confirmation.required' => 'Masukkan kembali password baru pada kolom konfirmasi.',

        ]);
```

**Cuplikan source — [SystemSettings.php · 311–341](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Filament/Pages/SystemSettings.php#L311-L341)**

```php
        $user->update([

            'password' => Hash::make($data['new_password']),

            'must_change_password' => false,

        ]);



        session()->put('password_hash_'.Filament::getAuthGuard(), $user->getAuthPassword());

        session()->regenerate();

        $this->cancelPasswordChanges();



        app(ActivityLogService::class)->record(

            actor: $user,

            action: 'UPDATE_USER',

            resource: $user,

            status: 'completed',

            description: 'Mengganti password akun sendiri melalui System Settings.',

        );
```

### 2.5 Technologies & Versions

![Technologies & Versions.](../../images/03-admin/10-system-settings/05-software-versions.png)

*Bukti: `05-software-versions.png` — Technologies & Versions.*

**Fungsi dan mekanisme implementasi**

getTechnologyGroups mengelompokkan daftar software berdasarkan group dan memetakan name, purpose, version. Versi kosong ditampilkan Belum dicatat. Defaults mengambil PHP_VERSION, versi Laravel dan paket Composer Filament/Livewire bila tersedia. Blade menghitung jumlah komponen dan merender tabel tiap kelompok; versi software lain merupakan catatan yang bisa diedit, bukan hasil probe semua mesin.

**Cuplikan source — [SystemSettings.php · 93–106](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Filament/Pages/SystemSettings.php#L93-L106)**

```php
    public function getTechnologyGroups(): array
    {
        $groups = [];
        foreach (ProjectOverview::read()['software'] as $item) {
            $groups[$item['group']] ??= ['items' => []];
            $groups[$item['group']]['items'][] = [
                'name' => $item['name'],
                'purpose' => $item['purpose'],
                'version' => trim($item['version'] ?? '') ?: 'Belum dicatat',
            ];
        }

        return $groups;
    }
```

**Cuplikan source — [ProjectOverview.php · 45–53](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Support/ProjectOverview.php#L45-L53)**

```php
            'software' => array_map(fn (array $row): array => [
                'name' => $row[0], 'group' => $row[1], 'purpose' => $row[2], 'version' => match ($row[0]) {
                    'PHP' => PHP_VERSION,
                    'Laravel' => app()->version(),
                    'Filament' => InstalledVersions::isInstalled('filament/filament') ? (InstalledVersions::getPrettyVersion('filament/filament') ?? '') : '',
                    'Livewire' => InstalledVersions::isInstalled('livewire/livewire') ? (InstalledVersions::getPrettyVersion('livewire/livewire') ?? '') : '',
                    default => '',
                },
            ], $software),
```

**Cuplikan source — [system-settings.blade.php · 64–71](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/resources/views/filament/pages/system-settings.blade.php#L64-L71)**

```blade
                <section class="card im-settings-card">
                    <header class="im-settings-card-head"><div><h2>Technologies &amp; Versions</h2><p>Software yang digunakan pada portal dan infrastruktur proyek.</p></div><span class="badge im-settings-badge">{{ collect($technologyGroups)->sum(fn ($group) => count($group['items'])) }} komponen</span></header>
                    @foreach ($technologyGroups as $groupName => $group)
                        @if (count($group['items']))
                            <div class="im-settings-tech-group"><h3>{{ $groupName }}</h3><div class="im-settings-table-scroll"><table class="table im-settings-table"><caption class="im-settings-sr">Software dan versi — {{ $groupName }}</caption><thead><tr><th scope="col">Software</th><th scope="col">Peran</th><th scope="col">Versi</th></tr></thead><tbody>@foreach ($group['items'] as $item)<tr><th scope="row">{{ $item['name'] }}</th><td>{{ $item['purpose'] }}</td><td><code>{{ $item['version'] }}</code></td></tr>@endforeach</tbody></table></div></div>
                        @endif
                    @endforeach
                </section>
```

### 2.6 Infrastructure Architecture & Topology

![Infrastructure Architecture & Topology.](../../images/03-admin/10-system-settings/06-infrastructure-architecture.png)

*Bukti: `06-infrastructure-architecture.png` — Infrastructure Architecture & Topology.*

**Fungsi dan mekanisme implementasi**

Kartu mengambil overview['architecture'] sebagai teks. Defaults menjelaskan physical host, tiga VM, Incus, OpenTofu, Ansible, ACL dan monitoring. Editor membatasi panjang field architecture; perubahan teks tidak menjalankan tofu apply atau mengubah network/VM/firewall. Verifikasi runtime berada pada modul lain.

**Cuplikan source — [system-settings.blade.php · 63–63](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/resources/views/filament/pages/system-settings.blade.php#L63-L63)**

```blade
                <section class="card im-settings-card"><header class="im-settings-card-head"><div><h2>Infrastructure Architecture &amp; Topology</h2><p>Struktur infrastruktur dan peran komponen IMNEHNET.</p></div><span class="im-settings-icon" aria-hidden="true">{!! \App\Support\Lucide::icon('network') !!}</span></header><div class="im-settings-card-body"><p class="im-settings-prose">{{ $overview['architecture'] }}</p></div></section>
```

**Cuplikan source — [ProjectOverview.php · 36–42](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Support/ProjectOverview.php#L36-L42)**

```php
        return [
            'name' => 'IMNEHNET — Lab as a Service',
            'release' => '',
            'summary' => 'IMNEHNET adalah platform Lab as a Service (LaaS) untuk praktikum keamanan siber. Mahasiswa mengelola lingkungan attacker dan defender melalui portal terpusat, dengan isolasi antar-pengguna dan pembatasan akses ke sistem manajemen.',
            'objectives' => 'Menyediakan praktikum yang terisolasi, terpusat, dan dapat diulang. Mengotomatisasi penyediaan environment serta mengevaluasi keamanan, waktu provisioning, penggunaan resource, dan skalabilitas.',
            'architecture' => 'Satu server fisik menjalankan Linux Mint dengan KVM/QEMU dan libvirt. Tiga VM utama adalah IAAS-MGMT (portal, backend, database, dan automation), LAB-ENV (Incus defender), serta LAB-ATK (Incus attacker). OpenTofu menyediakan resource dan Ansible mengonfigurasinya. Incus ACL dan nftables membatasi komunikasi. Wazuh memantau keamanan; Prometheus dan Grafana memantau performa.',
            'features' => 'Create, Start, Stop, Reset, dan Delete environment; pasangan attacker–defender; micro-segmentation; automation; monitoring keamanan dan resource; Guided CTF dengan terminal dan validasi objective.',
```

**Cuplikan source — [SystemSettings.php · 145–148](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Filament/Pages/SystemSettings.php#L145-L148)**

```php
            'overviewDraft.summary' => ['required', 'string', 'max:4000'],
            'overviewDraft.objectives' => ['required', 'string', 'max:4000'],
            'overviewDraft.architecture' => ['required', 'string', 'max:6000'],
            'overviewDraft.features' => ['required', 'string', 'max:4000'],
```

### 2.7 Team Developers

![Tim pengembang.](../../images/03-admin/10-system-settings/07-team-developers.png)

*Bukti: `07-team-developers.png` — Tim pengembang.*

**Fungsi dan mekanisme implementasi**

Blade merender kartu hanya bila overview['team'] berisi nilai. Data berasal dari default atau hasil simpan ProjectOverview; editor menggunakan textarea dan backend menerima string opsional maksimum 3000 karakter. Daftar peran proyek bukan sumber role otorisasi portal; hak akses ditentukan akun dan guard.

**Cuplikan source — [system-settings.blade.php · 72–72](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/resources/views/filament/pages/system-settings.blade.php#L72-L72)**

```blade
                @if (filled($overview['team']))<section class="card im-settings-card"><header class="im-settings-card-head"><div><h2>Tim pengembang</h2><p>IMNEHNET · Project Based Learning</p></div></header><div class="im-settings-card-body"><p class="im-settings-prose">{{ $overview['team'] }}</p></div></section>@endif
```

**Cuplikan source — [system-settings.blade.php · 26–28](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/resources/views/filament/pages/system-settings.blade.php#L26-L28)**

```blade
                            @foreach (['summary' => 'Tentang IMNEHNET', 'objectives' => 'Tujuan proyek', 'architecture' => 'Arsitektur infrastruktur', 'features' => 'Fitur utama', 'team' => 'Tim pengembang'] as $field => $label)
                                <div class="im-settings-field im-settings-wide"><label for="overview-{{ $field }}">{{ $label }}</label><textarea id="overview-{{ $field }}" class="textarea im-settings-input" rows="3" wire:model="overviewDraft.{{ $field }}" @if ($field !== 'team') required @endif></textarea><span class="im-settings-error">@error('overviewDraft.'.$field) {{ $message }} @enderror</span></div>
                            @endforeach
```

**Cuplikan source — [SystemSettings.php · 149–159](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Filament/Pages/SystemSettings.php#L149-L159)**

```php
            'overviewDraft.team' => ['nullable', 'string', 'max:3000'],
            'overviewDraft.institution' => ['required', 'string', 'max:255'],
            'overviewDraft.software' => ['present', 'array', 'max:50'],
            'overviewDraft.software.*' => ['array:name,group,version,purpose'],
            'overviewDraft.software.*.name' => ['required', 'string', 'max:100', 'distinct:ignore_case'],
            'overviewDraft.software.*.group' => ['required', Rule::in(['Portal', 'Automation / Data', 'Virtualisasi / Lab', 'Monitoring', 'Security / Connectivity'])],
            'overviewDraft.software.*.version' => ['nullable', 'string', 'max:100'],
            'overviewDraft.software.*.purpose' => ['required', 'string', 'max:500'],
        ]);
        ProjectOverview::write($validated['overviewDraft']);
        app(ActivityLogService::class)->record(actor: $user, action: 'UPDATE_SETTINGS', resource: null, status: 'completed', description: 'Memperbarui dokumentasi proyek dan inventaris software IMNEHNET.');
```

### 2.8 Project Objectives

![Tujuan proyek.](../../images/03-admin/10-system-settings/08-project-objectives.png)

*Bukti: `08-project-objectives.png` — Tujuan proyek.*

**Fungsi dan mekanisme implementasi**

Kartu Tujuan proyek memakai overview['objectives'], sedangkan fitur utama memakai field features. Defaults mendefinisikan tujuan praktikum terisolasi, otomatisasi dan evaluasi. saveOverview memvalidasi objectives sebagai string wajib maksimum 4000 karakter. Tujuan tertulis bukan hasil pengukuran keamanan atau performa.

**Cuplikan source — [system-settings.blade.php · 59–62](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/resources/views/filament/pages/system-settings.blade.php#L59-L62)**

```blade
                <div class="im-settings-overview-grid">
                    <section class="card im-settings-card"><header class="im-settings-card-head"><div><h2>Tujuan proyek</h2><p>Arah pengembangan IMNEHNET</p></div><span class="im-settings-icon" aria-hidden="true">{!! \App\Support\Lucide::icon('target') !!}</span></header><div class="im-settings-card-body"><p class="im-settings-prose">{{ $overview['objectives'] }}</p></div></section>
                    <section class="card im-settings-card"><header class="im-settings-card-head"><div><h2>Fitur utama</h2><p>Alur praktikum dalam satu portal</p></div><span class="im-settings-icon" aria-hidden="true">{!! \App\Support\Lucide::icon('layers') !!}</span></header><div class="im-settings-card-body"><p class="im-settings-prose">{{ $overview['features'] }}</p></div></section>
                </div>
```

**Cuplikan source — [ProjectOverview.php · 39–42](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Support/ProjectOverview.php#L39-L42)**

```php
            'summary' => 'IMNEHNET adalah platform Lab as a Service (LaaS) untuk praktikum keamanan siber. Mahasiswa mengelola lingkungan attacker dan defender melalui portal terpusat, dengan isolasi antar-pengguna dan pembatasan akses ke sistem manajemen.',
            'objectives' => 'Menyediakan praktikum yang terisolasi, terpusat, dan dapat diulang. Mengotomatisasi penyediaan environment serta mengevaluasi keamanan, waktu provisioning, penggunaan resource, dan skalabilitas.',
            'architecture' => 'Satu server fisik menjalankan Linux Mint dengan KVM/QEMU dan libvirt. Tiga VM utama adalah IAAS-MGMT (portal, backend, database, dan automation), LAB-ENV (Incus defender), serta LAB-ATK (Incus attacker). OpenTofu menyediakan resource dan Ansible mengonfigurasinya. Incus ACL dan nftables membatasi komunikasi. Wazuh memantau keamanan; Prometheus dan Grafana memantau performa.',
            'features' => 'Create, Start, Stop, Reset, dan Delete environment; pasangan attacker–defender; micro-segmentation; automation; monitoring keamanan dan resource; Guided CTF dengan terminal dan validasi objective.',
```

**Cuplikan source — [SystemSettings.php · 145–148](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Filament/Pages/SystemSettings.php#L145-L148)**

```php
            'overviewDraft.summary' => ['required', 'string', 'max:4000'],
            'overviewDraft.objectives' => ['required', 'string', 'max:4000'],
            'overviewDraft.architecture' => ['required', 'string', 'max:6000'],
            'overviewDraft.features' => ['required', 'string', 'max:4000'],
```

## Hasil Pengujian

**Pengujian fungsional bersama tim: PASS.** Halaman pengaturan sistem dapat digunakan.

### Rincian pemeriksaan per fitur

| ID | Skenario | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|
| ADM-SET-01 | Akses System Settings | Route tersedia. | GET terverifikasi. | PASS — implementasi |
| ADM-SET-02 | Overview proyek | Metadata dibaca melalui ProjectOverview. | Source read dan pemetaan UI tersedia. | PASS — implementasi |
| ADM-SET-03 | Edit Overview | Form terhubung ke saveOverview(). | Binding lolos audit. | PASS — implementasi |
| ADM-SET-04 | Profile Admin | Form terhubung ke updateProfile(). | Binding lolos audit. | PASS — implementasi |
| ADM-SET-05 | Change Password | Form terhubung ke changePassword(). | Binding, Hash::check dan Hash::make tersedia. | PASS — implementasi |

PASS — implementasi: pemeriksaan route, binding, handler atau source. PASS — runtime: hasil eksekusi yang tercatat. [Rekap pengujian tim dan bukti teknis](../evidence/2026-12-07-portal-source-audit.md).
